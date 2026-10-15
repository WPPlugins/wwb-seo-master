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
		echo '<div class="wrap wwb-settings"><div class="wwb-hero"><span class="wwb-badge">' . esc_html__( 'Structured data', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'Schema defaults', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Set reusable business details once, then choose the most appropriate starting schema type for each public content type.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Safe priority:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'A schema type selected on an individual page always wins. Required fields are still validated before rich-result markup is emitted.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'wwb_seo_schema_defaults' );
		echo '<section class="wwb-card wwb-schema-site-defaults"><div class="wwb-section-heading"><div><span class="wwb-kicker">' . esc_html__( 'Enter once', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Reusable business information', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Pages inherit these values automatically. In the page editor, leave a field empty to keep using the site default or enter a different value for that page only.', 'wwb-seo-master' ) . '</p></div></div>';
		foreach ( array( 'LocalBusiness', 'Organization', 'Service' ) as $type ) {
			$this->renderReusableType( $type, $types[ $type ], $this->defaults->dataForType( $type ) );
		}
		echo '</section>';
		echo '<section class="wwb-card"><div class="wwb-section-heading"><div><span class="wwb-kicker">' . esc_html__( 'Content rules', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Default schema by content type', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'These choices provide a safe starting point. A schema type selected on an individual page always wins.', 'wwb-seo-master' ) . '</p></div></div></section>';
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

	private function renderReusableType( string $type, array $definition, array $values ): void {
		echo '<details class="wwb-schema-default-group"' . ( $type === 'LocalBusiness' ? ' open' : '' ) . '><summary><strong>' . esc_html( (string) $definition['label'] ) . '</strong><span>' . esc_html( (string) $definition['description'] ) . '</span></summary><div class="wwb-schema-default-grid">';
		foreach ( $this->defaults->reusableFields( $type ) as $key ) {
			$field = $definition['fields'][ $key ] ?? null;
			if ( ! is_array( $field ) ) {
				continue;
			}
			$value = $values[ $key ] ?? ( $field['type'] === 'lines' ? array() : '' );
			$value = is_array( $value ) ? implode( "\n", $value ) : (string) $value;
			$name  = SchemaDefaults::KEY . '[' . SchemaDefaults::DATA_KEY . '][' . $type . '][' . $key . ']';
			echo '<label class="wwb-schema-default-field"><strong>' . esc_html( (string) $field['label'] ) . '</strong>';
			if ( in_array( $field['type'], array( 'textarea', 'lines' ), true ) ) {
				echo '<textarea class="widefat" rows="3" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
			} else {
				$isCoordinate = in_array( $key, array( 'latitude', 'longitude' ), true );
				$inputType    = $isCoordinate ? 'text' : ( in_array( $field['type'], array( 'url', 'email', 'number' ), true ) ? $field['type'] : 'text' );
				$numberAttrs  = $field['type'] === 'number' ? ( $isCoordinate ? ' inputmode="decimal" autocomplete="off"' : ' step="any"' ) : '';
				echo '<input class="widefat" type="' . esc_attr( $inputType ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $numberAttrs . ( isset( $field['maxlength'] ) ? ' maxlength="' . esc_attr( (string) $field['maxlength'] ) . '"' : '' ) . '>';
			}
			echo '<span class="description">' . esc_html( (string) $field['description'] ) . '</span></label>';
		}
		echo '</div></details>';
	}
}
