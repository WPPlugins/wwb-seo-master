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

final class Sitemap {
	public function __construct( private Options $options ) {}

	public function rewrite(): void {
		add_rewrite_rule( '^wwb-seo-sitemap\.xml$', 'index.php?wwb_seo_legacy_sitemap=1', 'top' );
		add_rewrite_tag( '%wwb_seo_legacy_sitemap%', '1' );
	}

	public function enabled( bool $enabled ): bool {
		return $enabled && $this->options->enabled( 'sitemap' );
	}

	public function legacyRedirect(): void {
		if ( get_query_var( 'wwb_seo_legacy_sitemap' ) && $this->options->enabled( 'sitemap' ) ) {
			wp_safe_redirect( home_url( '/wp-sitemap.xml' ), 301, 'WWB SEO' );
			exit;
		}
	}

	public function robots( string $output, bool $public ): string {
		if ( $public && $this->options->enabled( 'sitemap' ) && ! str_contains( $output, 'wp-sitemap.xml' ) ) {
			$output .= "\nSitemap: " . home_url( '/wp-sitemap.xml' ) . "\n";
		}
		return $output;
	}
}
