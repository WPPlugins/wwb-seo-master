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

final class NotFoundMonitor {
	public const KEY = 'wwb_seo_v4_404s';
	private ?array $candidates = null;

	public function __construct( private Options $options ) {}

	public function log(): void {
		if ( ! $this->options->enabled( 'monitor_404' ) || ! is_404() || is_admin() ) {
			return; }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Query data is discarded; the parsed path is normalized and sanitized below.
		$request  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path     = (string) wp_parse_url( $request, PHP_URL_PATH );
		$url      = esc_url_raw( home_url( $path ? $path : '/' ) );
		$throttle = 'wwb_seo_404_write_' . md5( $url );
		if ( get_transient( $throttle ) !== false ) {
			return;}
		set_transient( $throttle, 1, MINUTE_IN_SECONDS );
		$items         = $this->all();
		$key           = md5( $url );
		$items[ $key ] = array(
			'url'       => $url,
			'hits'      => absint( $items[ $key ]['hits'] ?? 0 ) + 1,
			'last_seen' => current_time( 'mysql' ),
		);
		if ( count( $items ) > 300 ) {
			$items = array_slice( $items, -300, null, true ); }
		update_option( self::KEY, $items, false );
	}

	public function all(): array {
		$items = get_option( self::KEY, array() );
		return is_array( $items ) ? $items : array();
	}

	public function clear(): void {
		delete_option( self::KEY ); }

	public function remove( string $url ): void {
		$items = $this->all();
		unset( $items[ md5( $url ) ] );
		update_option( self::KEY, $items, false );
	}

	public function suggestions( string $url, int $limit = 3 ): array {
		$sourcePath = (string) wp_parse_url( $url, PHP_URL_PATH );
		$source     = $this->normalize( basename( untrailingslashit( $sourcePath ) ) );
		if ( $source === '' ) {
			return array();
		}
		if ( $this->candidates === null ) {
			$posts = get_posts(
				array(
					'post_type'              => get_post_types( array( 'public' => true ), 'names' ),
					'post_status'            => 'publish',
					'posts_per_page'         => 300,
					'orderby'                => 'modified',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			$this->candidates = array();
			foreach ( $posts as $post ) {
				$permalink = get_permalink( $post );
				if ( is_string( $permalink ) ) {
					$this->candidates[] = array(
						'post_id'    => $post->ID,
						'title'      => get_the_title( $post ) ?: __( 'Untitled', 'wwb-seo-master' ),
						'url'        => $permalink,
						'normalized' => $this->normalize( $post->post_name . ' ' . get_the_title( $post ) ),
					);
				}
			}
		}
		$ranked       = array();
		$sourceTokens = array_values( array_filter( explode( ' ', $source ) ) );
		foreach ( $this->candidates as $candidateData ) {
			if ( untrailingslashit( $candidateData['url'] ) === untrailingslashit( $url ) ) {
				continue;
			}
			$candidate = $candidateData['normalized'];
			similar_text( $source, $candidate, $similarity );
			$candidateTokens = array_values( array_filter( explode( ' ', $candidate ) ) );
			$overlap         = count( array_intersect( $sourceTokens, $candidateTokens ) ) / max( 1, count( array_unique( $sourceTokens ) ) );
			$score           = (int) round( ( $similarity * 0.65 ) + ( $overlap * 35 ) );
			if ( $score < 35 ) {
				continue;
			}
			$ranked[] = array(
				'post_id' => $candidateData['post_id'],
				'title'   => $candidateData['title'],
				'url'     => $candidateData['url'],
				'score'   => min( 100, $score ),
			);
		}
		usort( $ranked, static fn( $a, $b ) => $b['score'] <=> $a['score'] );
		return array_slice( $ranked, 0, max( 1, min( 5, $limit ) ) );
	}

	private function normalize( string $value ): string {
		$value = str_replace( '-', ' ', sanitize_title( remove_accents( rawurldecode( $value ) ) ) );
		return trim( preg_replace( '/\s+/u', ' ', $value ) ?? '' );
	}
}
