<?php
/**
 * Local content portfolio and internal-link index.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Redirects;

final class ContentPortfolio {
	public const OUTGOING_KEY = '_wwb_seo_outgoing_ids';
	public const INCOMING_KEY = '_wwb_seo_incoming_count';
	public const INDEX_OPTION = 'wwb_seo_content_index';
	public const ISSUES_KEY = '_wwb_seo_link_issues';

	public function __construct( private Meta $meta ) {}

	public function updatePost( int $postId, ?\WP_Post $post = null ): void {
		if ( wp_is_post_revision( $postId ) || wp_is_post_autosave( $postId ) ) {
			return;
		}
		$post ??= get_post( $postId );
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$publicTypes = get_post_types( array( 'public' => true ), 'names' );
		$new = $post->post_status === 'publish' && in_array( $post->post_type, $publicTypes, true )
			? $this->destinations( $post->post_content, $postId )
			: array();
		$old = $this->outgoing( $postId );
		update_post_meta( $postId, self::OUTGOING_KEY, wp_json_encode( $new ) );
		foreach ( array_diff( $old, $new ) as $targetId ) {
			$this->changeIncoming( (int) $targetId, -1 );
		}
		foreach ( array_diff( $new, $old ) as $targetId ) {
			$this->changeIncoming( (int) $targetId, 1 );
		}
		$current = $this->indexStatus();
		if ( $current !== array() ) {
			$this->markIndexed( null, null, ! empty( $current['complete'] ) );
		}
	}

	public function removePost( int $postId ): void {
		foreach ( $this->outgoing( $postId ) as $targetId ) {
			$this->changeIncoming( (int) $targetId, -1 );
		}
	}

	public function rebuild(): array {
		$ids = get_posts(
			array(
				'post_type'              => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ),
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$incoming = array_fill_keys( array_map( 'intval', $ids ), 0 );
		$links = 0;
		foreach ( $ids as $postId ) {
			$post = get_post( (int) $postId );
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$outgoing = $this->destinations( $post->post_content, (int) $postId );
			update_post_meta( (int) $postId, self::OUTGOING_KEY, wp_json_encode( $outgoing ) );
			update_post_meta( (int) $postId, self::ISSUES_KEY, wp_json_encode( $this->linkIssues( $post->post_content ) ) );
			$links += count( $outgoing );
			foreach ( $outgoing as $targetId ) {
				$incoming[ $targetId ] = ( $incoming[ $targetId ] ?? 0 ) + 1;
			}
		}
		foreach ( $incoming as $postId => $count ) {
			update_post_meta( (int) $postId, self::INCOMING_KEY, (int) $count );
		}
		$this->markIndexed( count( $ids ), $links, true );
		return array( 'posts' => count( $ids ), 'links' => $links );
	}

	public function outgoing( int $postId ): array {
		$value = json_decode( (string) get_post_meta( $postId, self::OUTGOING_KEY, true ), true );
		return is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) ) : array();
	}

	public function incoming( int $postId ): int {
		return max( 0, (int) get_post_meta( $postId, self::INCOMING_KEY, true ) );
	}

	public function issues( int $postId ): array {
		$value = json_decode( (string) get_post_meta( $postId, self::ISSUES_KEY, true ), true );
		return is_array( $value ) ? $value : array();
	}

	public function isStale( \WP_Post $post, int $months = 6 ): bool {
		$modified = strtotime( $post->post_modified_gmt . ' UTC' );
		return $modified > 0 && $modified < strtotime( '-' . max( 1, $months ) . ' months' );
	}

	public function indexStatus(): array {
		$value = get_option( self::INDEX_OPTION, array() );
		return is_array( $value ) ? $value : array();
	}

	private function destinations( string $html, int $sourceId ): array {
		preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $html, $matches );
		$homeHost = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$ids = array();
		foreach ( $matches[1] ?? array() as $url ) {
			$url = html_entity_decode( trim( (string) $url ) );
			if ( $url === '' || str_starts_with( $url, '#' ) || str_starts_with( $url, 'mailto:' ) || str_starts_with( $url, 'tel:' ) ) {
				continue;
			}
			$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			if ( $host !== '' && $host !== $homeHost ) {
				continue;
			}
			$absolute = $host === '' ? home_url( '/' . ltrim( $url, '/' ) ) : $url;
			// Preserve query parameters for WordPress plain permalinks such as ?page_id=123; remove only the fragment.
			$lookupUrl = preg_replace( '/#.*$/', '', $absolute ) ?? $absolute;
			$targetId  = url_to_postid( $lookupUrl );
			if ( $targetId > 0 && $targetId !== $sourceId && get_post_status( $targetId ) === 'publish' ) {
				$ids[] = $targetId;
			}
		}
		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	private function linkIssues( string $html ): array {
		preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $html, $matches );
		$homeHost = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$redirects = get_option( Redirects::KEY, array() );
		$issues = array();
		foreach ( array_unique( $matches[1] ?? array() ) as $url ) {
			$url = html_entity_decode( trim( (string) $url ) );
			$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			if ( $url === '' || str_starts_with( $url, '#' ) || ( $host !== '' && $host !== $homeHost ) ) { continue; }
			$absolute = $host === '' ? home_url( '/' . ltrim( $url, '/' ) ) : $url;
			$path = '/' . ltrim( (string) wp_parse_url( $absolute, PHP_URL_PATH ), '/' );
			$path = $path === '/' ? '/' : untrailingslashit( $path );
			if ( isset( $redirects[ $path ] ) ) {
				$issues[] = array( 'type' => 'redirect', 'url' => esc_url_raw( $absolute ), 'target' => esc_url_raw( (string) ( $redirects[ $path ]['to'] ?? '' ) ) );
				continue;
			}
			if ( url_to_postid( $absolute ) > 0 || $path === '/' ) { continue; }
			// The URL is restricted above to the exact configured home host.
			$response = wp_remote_head( $absolute, array( 'timeout' => 4, 'redirection' => 0, 'user-agent' => 'WWB SEO Link Health/' . WWBSEOMA_VERSION ) );
			if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 404 ) {
				$issues[] = array( 'type' => 'broken', 'url' => esc_url_raw( $absolute ), 'target' => '' );
			}
		}
		return array_slice( $issues, 0, 100 );
	}

	private function changeIncoming( int $postId, int $change ): void {
		if ( $postId < 1 ) {
			return;
		}
		update_post_meta( $postId, self::INCOMING_KEY, max( 0, $this->incoming( $postId ) + $change ) );
	}

	private function markIndexed( ?int $posts = null, ?int $links = null, bool $complete = false ): void {
		$current = $this->indexStatus();
		update_option(
			self::INDEX_OPTION,
			array(
				'updated' => current_time( 'mysql', true ),
				'posts'   => $posts ?? (int) ( $current['posts'] ?? 0 ),
				'links'   => $links ?? (int) ( $current['links'] ?? 0 ),
				'complete' => $complete,
			),
			false
		);
	}
}
