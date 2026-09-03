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

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;

final class InternalLinks {
	public function __construct( private Meta $meta ) {}

	public function suggestions( \WP_Post $post, int $limit = 5 ): array {
		if ( $post->post_status === 'auto-draft' ) {
			return array();}
		$cacheKey = 'wwb_seo_links_' . md5( WWBSEOMA_VERSION . '|' . $post->ID . '|' . $post->post_modified_gmt );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) {
			return array_slice( $cached, 0, $limit );}
		$focus        = $this->meta->get( $post->ID, 'focus_keyword' );
		$plain        = wp_strip_all_tags( $post->post_content );
		$plain        = function_exists( 'mb_substr' ) ? mb_substr( $plain, 0, 12000 ) : substr( $plain, 0, 12000 );
		$source       = $post->post_title . ' ' . $focus . ' ' . $plain;
		$sourceTokens = $this->tokens( $source );
		$existing     = $this->existingDestinations( $post->post_content );
		$candidateIds = get_posts(
			array(
				'post_type'              => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ),
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'posts_per_page'         => 26,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => true,
			)
		);
		$sourceTerms  = wp_get_object_terms( $post->ID, get_object_taxonomies( $post->post_type ), array( 'fields' => 'ids' ) );
		$sourceTerms  = is_wp_error( $sourceTerms ) ? array() : array_map( 'intval', $sourceTerms );
		$suggestions  = array();
		foreach ( $candidateIds as $candidateId ) {
			if ( (int) $candidateId === $post->ID ) {
				continue;}
			$candidate = get_post( (int) $candidateId );
			if ( ! $candidate instanceof \WP_Post ) {
				continue;}
			$url = get_permalink( $candidate );
			if ( isset( $existing[ $this->normalizeUrl( $url ) ] ) ) {
				continue;}
			$candidateTokens = $this->tokens( $candidate->post_title . ' ' . $candidate->post_excerpt );
			$shared          = array_values( array_intersect( $sourceTokens, $candidateTokens ) );
			$score           = count( $shared ) * 3 + ( $candidate->post_type === $post->post_type ? 1 : 0 );
			$candidateTerms  = wp_get_object_terms( $candidate->ID, get_object_taxonomies( $candidate->post_type ), array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $candidateTerms ) ) {
				$score += count( array_intersect( $sourceTerms, array_map( 'intval', $candidateTerms ) ) ) * 2;}
			if ( $score < 2 ) {
				continue;}
			$suggestions[] = array(
				'post_id' => $candidate->ID,
				'title'   => get_the_title( $candidate ),
				'url'     => $url,
				'score'   => $score,
				'anchor'  => get_the_title( $candidate ),
				/* translators: %s: Comma-separated list of related terms. */
				'reason'  => $shared !== array() ? sprintf( __( 'Related terms: %s', 'wwb-seo-master' ), implode( ', ', array_slice( $shared, 0, 4 ) ) ) : __( 'Related content type or category', 'wwb-seo-master' ),
			);
		}
		usort( $suggestions, static fn( $a, $b )=>$b['score'] <=> $a['score'] );
		$suggestions = array_slice( $suggestions, 0, 10 );
		set_transient( $cacheKey, $suggestions, 6 * HOUR_IN_SECONDS );
		return array_slice( $suggestions, 0, $limit );
	}

	private function tokens( string $value ): array {
		$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( wp_strip_all_tags( $value ) ) : strtolower( wp_strip_all_tags( $value ) );
		$parts = preg_split( '/[^\p{L}\p{N}]+/u', $value );
		$parts = is_array( $parts ) ? $parts : array();
		$stop  = array( 'the', 'and', 'for', 'with', 'this', 'that', 'from', 'your', 'you', 'are', 'was', 'som', 'med', 'for', 'det', 'den', 'til', 'fra', 'og', 'eller', 'ein', 'eit', 'en', 'et' );
		return array_values( array_unique( array_filter( $parts, static fn( $token )=>strlen( $token ) >= 4 && ! in_array( $token, $stop, true ) ) ) );
	}

	private function existingDestinations( string $html ): array {
		preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $html, $matches );
		$urls = array();
		foreach ( $matches[1] ?? array() as $url ) {
			$urls[ $this->normalizeUrl( (string) $url ) ] = true;}
		return $urls;
	}

	private function normalizeUrl( string $url ): string {
		$url = html_entity_decode( trim( $url ) );
		if ( $url === '' || str_starts_with( $url, '#' ) ) {
			return '';}
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( $host === '' ) {
			$url = home_url( '/' . ltrim( $url, '/' ) );}
		return untrailingslashit( esc_url_raw( $url ) );
	}
}
