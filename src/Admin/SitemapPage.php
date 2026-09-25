<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\SitemapControls;

final class SitemapPage {
	public function __construct( private SitemapControls $controls ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'XML sitemap', 'wwb-seo-master' ), __( 'XML sitemap', 'wwb-seo-master' ), Capabilities::MANAGE_SETTINGS, 'wwb-seo-sitemap', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$values              = $this->controls->all();
		$excludedPostTypes   = array_map( 'sanitize_key', (array) $values['excluded_post_types'] );
		$excludedTaxonomies  = array_map( 'sanitize_key', (array) $values['excluded_taxonomies'] );
		echo '<div class="wrap wwb-settings"><div class="wwb-hero"><span class="wwb-badge">' . esc_html__( 'Index control', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'XML sitemap', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Choose which public content groups may appear in the WordPress XML sitemap.', 'wwb-seo-master' ) . '</p><a class="button button-secondary" href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open sitemap', 'wwb-seo-master' ) . ' ↗</a></div>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'How rules combine:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'These switches control whole content groups. Individual noindex or non-canonical items remain excluded even when their group is enabled.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'wwb_seo_sitemap_controls' );
		echo '<div class="wwb-grid wwb-sitemap-grid"><section class="wwb-card"><h2>' . esc_html__( 'Content types', 'wwb-seo-master' ) . '</h2><p class="description">' . esc_html__( 'Disable a type only when its public URLs should not be discoverable through the sitemap.', 'wwb-seo-master' ) . '</p>';
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $postType ) {
			if ( ! $postType->show_ui ) {
				continue;
			}
			$included = ! in_array( $postType->name, $excludedPostTypes, true );
			echo '<label class="wwb-switch"><span><strong>' . esc_html( $postType->labels->name ) . '</strong><small>' . esc_html( $postType->name ) . '</small></span><input type="checkbox" name="' . esc_attr( SitemapControls::KEY ) . '[post_types][]" value="' . esc_attr( $postType->name ) . '" ' . checked( $included, true, false ) . '></label>';
		}
		echo '</section><section class="wwb-card"><h2>' . esc_html__( 'Taxonomies', 'wwb-seo-master' ) . '</h2><p class="description">' . esc_html__( 'Taxonomy archives such as categories and product groups can be controlled independently.', 'wwb-seo-master' ) . '</p>';
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->show_ui ) {
				continue;
			}
			$included = ! in_array( $taxonomy->name, $excludedTaxonomies, true );
			echo '<label class="wwb-switch"><span><strong>' . esc_html( $taxonomy->labels->name ) . '</strong><small>' . esc_html( $taxonomy->name ) . '</small></span><input type="checkbox" name="' . esc_attr( SitemapControls::KEY ) . '[taxonomies][]" value="' . esc_attr( $taxonomy->name ) . '" ' . checked( $included, true, false ) . '></label>';
		}
		echo '</section></div>';
		submit_button( __( 'Save sitemap controls', 'wwb-seo-master' ) );
		echo '</form></div>';
	}
}
