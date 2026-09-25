<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\Templates;

final class TemplatesPage {
	public function __construct( private Templates $templates ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO templates', 'wwb-seo-master' ), __( 'SEO templates', 'wwb-seo-master' ), Capabilities::MANAGE_SETTINGS, 'wwb-seo-templates', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( ! str_contains( $hook, 'wwb-seo-templates' ) ) {
			return;
		}
		wp_enqueue_script( 'wwb-seo-templates', plugins_url( 'assets/admin-templates.js', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION, true );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$values = $this->templates->all();
		echo '<div class="wrap wwb-settings"><div class="wwb-hero"><span class="wwb-badge">' . esc_html__( 'Smart defaults', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'SEO templates', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Create consistent fallback metadata without overwriting SEO fields already saved on individual pages.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Safe priority:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'Individual SEO fields win. A template is used only when that field is empty; leaving a template empty keeps the existing WordPress fallback.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="options.php">';
		settings_fields( 'wwb_seo_templates' );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $postType ) {
			if ( ! $postType->show_ui ) {
				continue;
			}
			$sample = get_posts( array( 'post_type' => $postType->name, 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'modified', 'order' => 'DESC' ) );
			$post   = $sample[0] ?? null;
			$title  = $post ? get_the_title( $post ) : $postType->labels->singular_name;
			$desc   = $post ? ( has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 28 ) ) : __( 'A short description of this content.', 'wwb-seo-master' );
			$data   = array(
				'title'     => $title,
				'sitename'  => get_bloginfo( 'name' ),
				'excerpt'   => $desc,
				'date'      => $post ? get_the_date( get_option( 'date_format' ), $post ) : wp_date( get_option( 'date_format' ) ),
				'modified'  => $post ? get_the_modified_date( get_option( 'date_format' ), $post ) : wp_date( get_option( 'date_format' ) ),
				'author'    => $post ? (string) get_the_author_meta( 'display_name', (int) $post->post_author ) : wp_get_current_user()->display_name,
				'separator' => '–',
			);
			echo '<section class="wwb-card wwb-template-card" data-sample="' . esc_attr( (string) wp_json_encode( $data ) ) . '"><h2>' . esc_html( $postType->labels->name ) . '</h2>';
			$this->field( $postType->name, 'title', __( 'SEO title template', 'wwb-seo-master' ), (string) ( $values[ $postType->name ]['title'] ?? '' ), '%%title%% %%separator%% %%sitename%%' );
			$this->field( $postType->name, 'description', __( 'Meta description template', 'wwb-seo-master' ), (string) ( $values[ $postType->name ]['description'] ?? '' ), '%%excerpt%%' );
			echo '<div class="wwb-template-preview" aria-live="polite"><small>' . esc_html( wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ?: home_url( '/' ) ) . '</small><strong data-preview-title></strong><p data-preview-description></p></div></section>';
		}
		echo '<section class="wwb-card"><h2>' . esc_html__( 'Available variables', 'wwb-seo-master' ) . '</h2><p><code>%%title%%</code> <code>%%sitename%%</code> <code>%%excerpt%%</code> <code>%%date%%</code> <code>%%modified%%</code> <code>%%author%%</code> <code>%%separator%%</code></p><p class="description">' . esc_html__( 'Unknown variables remain visible, making typing mistakes easy to spot before saving.', 'wwb-seo-master' ) . '</p></section>';
		submit_button( __( 'Save SEO templates', 'wwb-seo-master' ) );
		echo '</form></div>';
	}

	private function field( string $postType, string $field, string $label, string $value, string $placeholder ): void {
		echo '<div class="wwb-field"><label for="wwb-template-' . esc_attr( $postType . '-' . $field ) . '">' . esc_html( $label ) . '</label><input class="widefat" id="wwb-template-' . esc_attr( $postType . '-' . $field ) . '" data-template-field="' . esc_attr( $field ) . '" name="' . esc_attr( Templates::KEY ) . '[' . esc_attr( $postType ) . '][' . esc_attr( $field ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '"></div>';
	}
}
