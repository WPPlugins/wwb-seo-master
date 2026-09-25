<?php
/**
 * Privacy-conscious IndexNow queue.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class IndexNow {
	public const QUEUE = 'wwb_seo_indexnow_queue';
	public const STATUS = 'wwb_seo_indexnow_status';
	public const KEY = 'wwb_seo_indexnow_key';

	public function __construct( private Options $options, private Meta $meta ) {}

	public function rewrite(): void {
		add_rewrite_rule( '^([a-f0-9]{32})\.txt$', 'index.php?wwb_seo_indexnow_key=$matches[1]', 'top' );
	}

	public function queryVars( array $vars ): array { $vars[] = 'wwb_seo_indexnow_key'; return $vars; }

	public function keyFile(): void {
		$request = sanitize_key( (string) get_query_var( 'wwb_seo_indexnow_key' ) );
		if ( $request === '' && isset( $_SERVER['REQUEST_URI'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only an exact hexadecimal filename at the site root is accepted.
			$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
			if ( preg_match( '#^/([a-f0-9]{32})\.txt/?$#', $path, $matches ) ) { $request = $matches[1]; }
		}
		if ( $request === '' || ! hash_equals( $this->key(), $request ) ) { return; }
		status_header( 200 ); nocache_headers(); header( 'Content-Type: text/plain; charset=utf-8' ); echo esc_html( $request ); exit;
	}

	public function saved( int $postId, \WP_Post $post ): void {
		if ( $post->post_status !== 'publish' || ! is_post_type_viewable( $post->post_type ) || wp_is_post_revision( $postId ) ) { return; }
		$robots = strtolower( $this->meta->get( $postId, 'robots' ) );
		if ( str_contains( $robots, 'noindex' ) ) { return; }
		$canonical = $this->meta->get( $postId, 'canonical' );
		if ( $canonical !== '' && strcasecmp( (string) wp_parse_url( $canonical, PHP_URL_HOST ), (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) !== 0 ) { return; }
		$this->enqueue( (string) get_permalink( $postId ) );
	}

	public function deleting( int $postId ): void {
		$post = get_post( $postId );
		if ( $post instanceof \WP_Post && $post->post_status === 'publish' && is_post_type_viewable( $post->post_type ) ) { $this->enqueue( (string) get_permalink( $postId ) ); }
	}

	public function enqueue( string $url ): void {
		if ( ! $this->options->enabled( 'indexnow' ) || ! get_option( 'blog_public' ) ) { return; }
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( $url === '' || strcasecmp( (string) wp_parse_url( $url, PHP_URL_HOST ), (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) !== 0 ) { return; }
		$queue = get_option( self::QUEUE, array() ); $queue = is_array( $queue ) ? $queue : array();
		$queue[ $url ] = time();
		if ( count( $queue ) > 500 ) { $queue = array_slice( $queue, -500, null, true ); }
		update_option( self::QUEUE, $queue, false );
		if ( ! wp_next_scheduled( 'wwb_seo_indexnow_process' ) ) { wp_schedule_single_event( time() + 120, 'wwb_seo_indexnow_process' ); }
	}

	public function process(): void {
		if ( ! $this->options->enabled( 'indexnow' ) ) { return; }
		$queue = get_option( self::QUEUE, array() );
		if ( ! is_array( $queue ) || $queue === array() ) { return; }
		$urls = array_slice( array_keys( $queue ), 0, 100 ); $key = $this->key();
		$response = wp_safe_remote_post( 'https://api.indexnow.org/indexnow', array( 'timeout' => 15, 'redirection' => 0, 'reject_unsafe_urls' => true, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( array( 'host' => (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ), 'key' => $key, 'keyLocation' => home_url( '/' . $key . '.txt' ), 'urlList' => $urls ) ) ) );
		$code = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
		$success = in_array( $code, array( 200, 202 ), true );
		update_option( self::STATUS, array( 'time' => current_time( 'mysql', true ), 'code' => $code, 'count' => count( $urls ), 'success' => $success, 'error' => is_wp_error( $response ) ? sanitize_text_field( $response->get_error_message() ) : '' ), false );
		if ( $success ) { foreach ( $urls as $url ) { unset( $queue[ $url ] ); } update_option( self::QUEUE, $queue, false ); }
		if ( $queue !== array() ) { wp_schedule_single_event( time() + ( $success ? 120 : HOUR_IN_SECONDS ), 'wwb_seo_indexnow_process' ); }
	}

	public function status(): array { $value = get_option( self::STATUS, array() ); return is_array( $value ) ? $value : array(); }

	private function key(): string {
		$key = (string) get_option( self::KEY, '' );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) ) { $key = strtolower( wp_generate_password( 32, false, false ) ); $key = substr( hash( 'sha256', $key ), 0, 32 ); update_option( self::KEY, $key, false ); }
		return $key;
	}
}
