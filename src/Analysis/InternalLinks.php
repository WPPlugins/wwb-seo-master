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
use WildWebBuilder\SEOMaster\Core\Redirects;

final class InternalLinks {
	public function __construct( private Meta $meta ) {}

	public function suggestions( \WP_Post $post, int $limit = 5 ): array {
		if ( $post->post_status === 'auto-draft' ) {
			return array();}
		$cacheKey = 'wwb_seo_links_' . md5( WWBSEOMA_VERSION . '|out|' . $post->ID . '|' . $post->post_modified_gmt );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) {
			return array_slice( $cached, 0, $limit );}
		$sourceTokens = $this->postTokens( $post );
		$existing     = $this->existingDestinations( $post->post_content );
		$sourceTerms  = wp_get_object_terms( $post->ID, get_object_taxonomies( $post->post_type ), array( 'fields' => 'ids' ) );
		$sourceTerms  = is_wp_error( $sourceTerms ) ? array() : array_map( 'intval', $sourceTerms );
		$suggestions  = array();
		foreach ( $this->candidateIds() as $candidateId ) {
			if ( (int) $candidateId === $post->ID ) {
				continue;}
			$candidate = get_post( (int) $candidateId );
			if ( ! $candidate instanceof \WP_Post || ! $this->eligible( $candidate ) ) {
				continue;}
			$url = get_permalink( $candidate );
			if ( isset( $existing[ $this->normalizeUrl( $url ) ] ) ) {
				continue;}
			$candidateTokens = $this->postTokens( $candidate );
			$shared          = array_values( array_intersect( $sourceTokens, $candidateTokens ) );
			$score           = count( $shared ) * 3 + ( $candidate->post_type === $post->post_type ? 1 : 0 );
			$candidateTerms  = wp_get_object_terms( $candidate->ID, get_object_taxonomies( $candidate->post_type ), array( 'fields' => 'ids' ) );
			$sharedTerms     = 0;
			if ( ! is_wp_error( $candidateTerms ) ) {
				$sharedTerms = count( array_intersect( $sourceTerms, array_map( 'intval', $candidateTerms ) ) );
				$score      += $sharedTerms * 2;}
			$important = $this->meta->get( $candidate->ID, 'cornerstone' ) === '1';
			$orphaned  = (int) get_post_meta( $candidate->ID, ContentPortfolio::INCOMING_KEY, true ) === 0;
			$score    += $important ? 4 : 0;
			$score    += $orphaned ? 2 : 0;
			if ( $score < 2 ) {
				continue;}
			$signals = array();
			/* translators: %s: Comma-separated terms shared by two content items. */
			if ( $shared !== array() ) { $signals[] = sprintf( __( 'Related terms: %s', 'wwb-seo-master' ), implode( ', ', array_slice( $shared, 0, 4 ) ) ); }
			if ( $sharedTerms > 0 ) { $signals[] = __( 'Shared category or taxonomy', 'wwb-seo-master' ); }
			if ( $important ) { $signals[] = __( 'Important content', 'wwb-seo-master' ); }
			if ( $orphaned ) { $signals[] = __( 'Needs more internal links', 'wwb-seo-master' ); }
			$suggestions[] = array(
				'post_id' => $candidate->ID,
				'title'   => get_the_title( $candidate ),
				'url'     => $url,
				'score'   => $score,
				'anchor'  => $this->anchor( $candidate ),
				'reason'  => implode( ' · ', $signals ),
				'important' => $important,
				'orphaned'  => $orphaned,
			);
		}
		usort( $suggestions, static fn( $a, $b )=>$b['score'] <=> $a['score'] );
		$suggestions = array_slice( $suggestions, 0, 10 );
		set_transient( $cacheKey, $suggestions, 6 * HOUR_IN_SECONDS );
		return array_slice( $suggestions, 0, $limit );
	}

	public function inboundSuggestions( \WP_Post $post, int $limit = 5 ): array {
		if ( $post->post_status !== 'publish' || ! $this->eligible( $post ) ) {
			return array();
		}
		$cacheKey = 'wwb_seo_links_' . md5( WWBSEOMA_VERSION . '|in|' . $post->ID . '|' . $post->post_modified_gmt );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) { return array_slice( $cached, 0, $limit ); }
		$targetUrl    = $this->normalizeUrl( get_permalink( $post ) );
		$targetTokens = $this->postTokens( $post );
		$suggestions  = array();
		foreach ( $this->candidateIds() as $sourceId ) {
			if ( (int) $sourceId === $post->ID ) { continue; }
			$source = get_post( (int) $sourceId );
			if ( ! $source instanceof \WP_Post || ! $this->eligible( $source ) || isset( $this->existingDestinations( $source->post_content )[ $targetUrl ] ) ) { continue; }
			$shared = array_values( array_intersect( $targetTokens, $this->postTokens( $source ) ) );
			$score  = count( $shared ) * 3 + ( $source->post_type === $post->post_type ? 1 : 0 );
			if ( $score < 3 ) { continue; }
			$suggestions[] = array(
				'post_id' => $source->ID,
				'title'   => get_the_title( $source ),
				'edit_url'=> (string) get_edit_post_link( $source->ID, 'raw' ),
				'url'     => get_permalink( $post ),
				'anchor'  => $this->anchor( $post ),
				'score'   => $score,
				/* translators: %s: Comma-separated terms shared by two content items. */
				'reason'  => sprintf( __( 'Possible source page · Related terms: %s', 'wwb-seo-master' ), implode( ', ', array_slice( $shared, 0, 4 ) ) ),
			);
		}
		usort( $suggestions, static fn( $a, $b ) => $b['score'] <=> $a['score'] );
		$suggestions = array_slice( $suggestions, 0, 10 );
		set_transient( $cacheKey, $suggestions, 6 * HOUR_IN_SECONDS );
		return array_slice( $suggestions, 0, $limit );
	}

	private function candidateIds(): array {
		return get_posts( array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ), 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 200, 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true, 'update_post_meta_cache' => true, 'update_post_term_cache' => true ) );
	}

	private function eligible( \WP_Post $post ): bool {
		if ( post_password_required( $post ) || str_contains( $this->meta->get( $post->ID, 'robots' ), 'noindex' ) ) { return false; }
		$canonical = $this->meta->get( $post->ID, 'canonical' );
		if ( $canonical !== '' && strcasecmp( (string) wp_parse_url( $canonical, PHP_URL_HOST ), (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) !== 0 ) { return false; }
		$path      = '/' . ltrim( (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ), '/' );
		$path      = $path === '/' ? '/' : untrailingslashit( $path );
		$redirects = get_option( Redirects::KEY, array() );
		return ! is_array( $redirects ) || ! isset( $redirects[ $path ] );
	}

	private function postTokens( \WP_Post $post ): array {
		$content = wp_strip_all_tags( $post->post_content );
		$content = function_exists( 'mb_substr' ) ? mb_substr( $content, 0, 12000 ) : substr( $content, 0, 12000 );
		return $this->tokens( $post->post_title . ' ' . $this->meta->get( $post->ID, 'focus_keyword' ) . ' ' . $post->post_excerpt . ' ' . $content );
	}

	private function anchor( \WP_Post $post ): string {
		$focus = trim( $this->meta->get( $post->ID, 'focus_keyword' ) );
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $focus ) : strlen( $focus );
		return $length >= 3 && $length <= 80 ? $focus : get_the_title( $post );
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
