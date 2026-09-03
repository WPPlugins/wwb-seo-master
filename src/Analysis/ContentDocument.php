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

final class ContentDocument {
	public function fromPost( \WP_Post $post ): array {
		$html = $post->post_content;
		if ( function_exists( 'do_blocks' ) ) {
			$html = do_blocks( $html ); }
		$html = (string) apply_filters( 'wwb_seo_analysis_html', $html, $post );
		preg_match_all( '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/isu', $html, $headings, PREG_SET_ORDER );
		preg_match_all( '/<img\b[^>]*>/isu', $html, $images );
		preg_match_all( '/<a\b[^>]*href\s*=\s*(["\'])(.*?)\1[^>]*>/isu', $html, $links, PREG_SET_ORDER );
		$plain = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
		preg_match_all( '/[\p{L}\p{N}]+(?:[’\'-][\p{L}\p{N}]+)*/u', $plain, $words );
		$headingItems = array_map(
			static fn( $item ) => array(
				'level' => (int) $item[1],
				'text'  => trim( wp_strip_all_tags( $item[2] ) ),
			),
			$headings
		);
		$missingAlt   = count(
			array_filter(
				$images[0],
				static fn( $image ) =>
				! preg_match( '/\balt\s*=\s*(["\'])\s*[^"\']+\1/iu', $image )
			)
		);
		$internal     = 0;
		$external     = 0;
		$host         = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		foreach ( $links as $link ) {
			$targetHost = (string) wp_parse_url( html_entity_decode( $link[2] ), PHP_URL_HOST );
			$targetHost === '' || strcasecmp( $targetHost, $host ) === 0 ? $internal++ : $external++;
		}
		return array(
			'html'     => $html,
			'plain'    => $plain,
			'words'    => $words[0],
			'headings' => $headingItems,
			'h1'       => array_values( array_filter( $headingItems, static fn( $item ) => $item['level'] === 1 ) ),
			'images'   => array(
				'total'       => count( $images[0] ),
				'missing_alt' => $missingAlt,
			),
			'links'    => array(
				'internal' => $internal,
				'external' => $external,
			),
		);
	}
}
