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

final class PageBuilders {
	public function register(): void {
		add_filter( 'wwb_seo_analysis_html', array( $this, 'render' ), 20, 2 ); }

	public function render( string $html, \WP_Post $post ): string {
		if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->frontend ) && get_post_meta( $post->ID, '_elementor_edit_mode', true ) === 'builder' ) {
			$rendered = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $post->ID, true );
			if ( is_string( $rendered ) && $rendered !== '' ) {
				return $rendered;}
		}
		return $html;
	}
}
