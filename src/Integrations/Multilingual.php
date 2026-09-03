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

namespace WildWebBuilder\SEOMaster\Integrations;

final class Multilingual {
	public function register(): void {
		add_filter( 'wwb_seo_post_locale', array( $this, 'locale' ), 10, 2 ); }

	public function locale( string $locale, int $postId ): string {
		if ( function_exists( 'pll_get_post_language' ) ) {
			$language = pll_get_post_language( $postId, 'locale' );
			if ( is_string( $language ) && $language !== '' ) {
				return $language;}
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public filter supplied by the WPML plugin.
		$details = apply_filters( 'wpml_post_language_details', null, $postId );
		if ( is_array( $details ) && ! empty( $details['locale'] ) ) {
			return (string) $details['locale'];}
		if ( defined( 'TRP_LANGUAGE' ) && is_string( TRP_LANGUAGE ) && TRP_LANGUAGE !== '' ) {
			return TRP_LANGUAGE;}
		return $locale;
	}
}
