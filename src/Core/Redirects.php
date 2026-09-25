<?php
/**
 * WWB SEO Master
 *
 * Copyright (c) 2026 Wild Web Builder
 * https://wildwebbuilder.com
 *
 * Licensed under the GNU General Public License v2.0 or later.
 * You may redistribute and modify this software under the GPL.
 *
 * @package WWBSEOMA
 * @copyright 2026 Wild Web Builder
 * @license GPL-2.0-or-later
 */

namespace WildWebBuilder\SEOMaster\Core;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- REQUEST_URI is read-only routing input; redirect writes use protected admin handlers.

final class Redirects {
	public const KEY       = 'wwb_seo_v4_redirects';
	public const STATS_KEY = 'wwb_seo_v4_redirect_stats';

	public function __construct( private Options $options ) {}

	public function all(): array {
		$items = get_option( self::KEY, array() );
		return is_array( $items ) ? $items : array();
	}

	public function handle(): void {
		if ( is_admin() || ! $this->options->enabled( 'redirects' ) ) {
			return; }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only the parsed path is normalized and used as an exact internal lookup key.
		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path    = $this->path( (string) wp_parse_url( $request, PHP_URL_PATH ) );
		$items   = $this->all();
		if ( ! isset( $items[ $path ] ) ) {
			return; }
		$target = $this->target( (string) ( $items[ $path ]['to'] ?? '' ) );
		if ( $target === '' ) {
			return; }
		$code = (int) ( $items[ $path ]['code'] ?? 301 );
		$code = in_array( $code, array( 301, 302, 307, 308 ), true ) ? $code : 301;
		$this->recordHit( $path );
		wp_safe_redirect( $target, $code, 'WWB SEO' );
		exit;
	}

	public function add( string $from, string $to, int $code, array $context = array() ): array|\WP_Error {
		$from = $this->path( (string) wp_parse_url( $from, PHP_URL_PATH ) );
		$to   = $this->target( esc_url_raw( $to ) );
		if ( $from === '' || $to === '' ) {
			return new \WP_Error( 'invalid_redirect', 'Use a valid internal source and target.' ); }
		if ( $from === $this->path( (string) wp_parse_url( $to, PHP_URL_PATH ) ) ) {
			return new \WP_Error( 'redirect_loop', 'Source and target cannot be the same.' ); }
		$items = $this->all();
		if ( $this->wouldLoop( $from, $to, $items ) ) {
			return new \WP_Error( 'redirect_chain_loop', 'The redirect would create a loop.' );}
		foreach ( $items as $path => $item ) {
			if ( $path !== $from && $this->path( (string) wp_parse_url( (string) ( $item['to'] ?? '' ), PHP_URL_PATH ) ) === $from ) {
				$items[ $path ]['to'] = $to;}
		}
		$items[ $from ] = array(
			'from'    => $from,
			'to'      => $to,
			'code'    => in_array( $code, array( 301, 302, 307, 308 ), true ) ? $code : 301,
			'created' => current_time( 'mysql' ),
			'source'  => sanitize_key( (string) ( $context['source'] ?? 'manual' ) ),
			'post_id' => absint( $context['post_id'] ?? 0 ),
		);
		update_option( self::KEY, $items, false );
		return $items[ $from ];
	}

	public function delete( string $from ): void {
		$items = $this->all();
		$path  = $this->path( $from );
		unset( $items[ $path ] );
		update_option( self::KEY, $items, false );
		$stats = $this->stats();
		unset( $stats[ md5( $path ) ] );
		update_option( self::STATS_KEY, $stats, false );
	}

	public function trackPostUpdate( int $postId, \WP_Post $after, \WP_Post $before ): void {
		if ( ! $this->options->enabled( 'redirects' ) || ! $this->options->get( 'auto_redirects', true ) ) {
			return;}
		if ( $before->post_status !== 'publish' || $after->post_status !== 'publish' || wp_is_post_revision( $postId ) ) {
			return;}
		if ( ! is_post_type_viewable( $after->post_type ) ) {
			return;}
		$old = get_permalink( $before );
		$new = get_permalink( $after );
		if ( ! is_string( $old ) || ! is_string( $new ) || $old === $new ) {
			return;}
		$result = $this->add(
			$old,
			$new,
			301,
			array(
				'source'  => 'automatic',
				'post_id' => $postId,
			)
		);
		if ( ! is_wp_error( $result ) ) {
			set_transient(
				'wwb_seo_redirect_notice_' . $postId,
				array(
					'from' => $result['from'],
					'to'   => $result['to'],
				),
				10 * MINUTE_IN_SECONDS
			);
		}
	}

	public function noticeForPost( int $postId ): array {
		$notice = get_transient( 'wwb_seo_redirect_notice_' . $postId );
		if ( ! is_array( $notice ) ) {
			return array();}
		delete_transient( 'wwb_seo_redirect_notice_' . $postId );
		return $notice;
	}

	public function adminNotice( \WP_Post $post ): void {
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$notice = $this->noticeForPost( $post->ID );
		if ( $notice === array() ) {
			return;}
		/* translators: 1: Previous URL, 2: New URL. */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'WWB SEO created a 301 redirect from %1$s to %2$s because the permalink changed.', 'wwb-seo-master' ), $notice['from'], $notice['to'] ) ) . '</p></div>';
	}

	public function stats(): array {
		$stats = get_option( self::STATS_KEY, array() );
		return is_array( $stats ) ? $stats : array();
	}

	public function health(): array {
		$items  = $this->all();
		$health = array();
		foreach ( $items as $path => $item ) {
			$targetPath = $this->path( (string) wp_parse_url( (string) ( $item['to'] ?? '' ), PHP_URL_PATH ) );
			$status     = 'healthy';
			$detail     = '';
			if ( isset( $items[ $targetPath ] ) ) {
				$status = 'chain';
				$detail = __( 'Target redirects again', 'wwb-seo-master' );
			} elseif ( ! empty( $item['post_id'] ) && get_post_status( (int) $item['post_id'] ) !== 'publish' ) {
				$status = 'missing';
				$detail = __( 'Original target is no longer published', 'wwb-seo-master' );
			}
			$health[ $path ] = compact( 'status', 'detail' );
		}
		return $health;
	}

	public function migrateV3(): void {
		if ( get_option( self::KEY, null ) !== null ) {
			return; }
		$legacy = get_option( 'wwb_seo_master_redirects', array() );
		$items  = array();
		if ( is_array( $legacy ) ) {
			foreach ( $legacy as $item ) {
				if ( ! empty( $item['from'] ) && ! empty( $item['to'] ) ) {
					$from   = $this->path( (string) $item['from'] );
					$target = $this->target( (string) $item['to'] );
					if ( $target !== '' ) {
						$items[ $from ] = array(
							'from'    => $from,
							'to'      => $target,
							'code'    => (int) ( $item['code'] ?? 301 ),
							'created' => $item['created'] ?? '',
							'source'  => 'migration',
							'post_id' => 0,
						); }
				}
			}
		}
		add_option( self::KEY, $items, '', false );
	}

	private function path( string $path ): string {
		$path = '/' . ltrim( $path, '/' );
		return $path === '/' ? '/' : untrailingslashit( $path );
	}

	private function target( string $target ): string {
		$target = wp_validate_redirect( $target, '' );
		if ( $target === '' ) {
			return '';}
		$host = (string) wp_parse_url( $target, PHP_URL_HOST );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return $host === '' || strcasecmp( $host, $home ) === 0 ? $target : '';
	}

	private function wouldLoop( string $from, string $to, array $items ): bool {
		$next    = $this->path( (string) wp_parse_url( $to, PHP_URL_PATH ) );
		$visited = array();
		$maximum = count( $items );
		for ( $i = 0;$i <= $maximum;$i++ ) {
			if ( $next === $from ) {
				return true;}
			if ( isset( $visited[ $next ] ) || ! isset( $items[ $next ] ) ) {
				return false;}
			$visited[ $next ] = true;
			$next             = $this->path( (string) wp_parse_url( (string) ( $items[ $next ]['to'] ?? '' ), PHP_URL_PATH ) );
		}
		return true;
	}

	private function recordHit( string $path ): void {
		$throttle = 'wwb_seo_redirect_write_' . md5( $path );
		if ( get_transient( $throttle ) !== false ) {
			return;}
		set_transient( $throttle, 1, MINUTE_IN_SECONDS );
		$stats         = $this->stats();
		$key           = md5( $path );
		$stats[ $key ] = array(
			'hits'      => absint( $stats[ $key ]['hits'] ?? 0 ) + 1,
			'last_seen' => current_time( 'mysql' ),
		);
		if ( count( $stats ) > 1000 ) {
			$stats = array_slice( $stats, -1000, null, true );}
		update_option( self::STATS_KEY, $stats, false );
	}
}
