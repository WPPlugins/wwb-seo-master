<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\SchemaBuilder;
use WildWebBuilder\SEOMaster\Core\SchemaDefaults;

final class SchemaDefaultsPage {
	public function __construct( private SchemaDefaults $defaults, private SchemaBuilder $builder ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Schema defaults', 'wwb-seo-master' ), __( 'Schema defaults', 'wwb-seo-master' ), Capabilities::MANAGE_SETTINGS, 'wwb-seo-schema-defaults', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$values = $this->defaults->all();
		$types  = $this->builder->types();
		echo '<div class="wrap wwb-settings"><div class="wwb-hero"><span class="wwb-badge">' . esc_html__( 'Structured data', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'Schema defaults', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Choose the most appropriate starting schema type for each public content type.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Safe priority:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'A schema type selected on an individual page always wins. Required fields are still validated before rich-result markup is emitted.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'wwb_seo_schema_defaults' );
		echo '<section class="wwb-card wwb-schema-defaults"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Content type', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Default schema', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Guidance', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $postType ) {
			if ( ! $postType->show_ui ) {
				continue;
			}
			$smart   = $postType->name === 'post' ? 'Article' : 'WebPage';
			$current = (string) ( $values[ $postType->name ] ?? $smart );
			echo '<tr><th scope="row">' . esc_html( $postType->labels->name ) . '<br><small>' . esc_html( $postType->name ) . '</small></th><td><select name="' . esc_attr( SchemaDefaults::KEY ) . '[' . esc_attr( $postType->name ) . ']">';
			foreach ( $types as $type => $definition ) {
				echo '<option value="' . esc_attr( $type ) . '" ' . selected( $current, $type, false ) . '>' . esc_html( $definition['label'] ) . ( ! empty( $definition['google'] ) ? ' ★' : '' ) . '</option>';
			}
			echo '</select></td><td>' . esc_html( (string) ( $types[ $current ]['description'] ?? '' ) ) . '</td></tr>';
		}
		echo '</tbody></table><p class="description">★ ' . esc_html__( 'Type can be eligible for a Google rich result when all required visible information is present.', 'wwb-seo-master' ) . '</p></section>';
		submit_button( __( 'Save schema defaults', 'wwb-seo-master' ) );
		echo '</form></div>';
	}
}
