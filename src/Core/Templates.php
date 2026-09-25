<?php
/**
 * SEO title and description templates.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class Templates {
	public const KEY = 'wwb_seo_templates';

	public function register(): void {
		register_setting( 'wwb_seo_templates', self::KEY, array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
	}

	public function all(): array {
		$value = get_option( self::KEY, array() );
		return is_array( $value ) ? $value : array();
	}

	public function sanitize( mixed $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$output = array();
		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $postType ) {
			if ( ! isset( $input[ $postType ] ) || ! is_array( $input[ $postType ] ) ) {
				continue;
			}
			$title       = sanitize_text_field( (string) ( $input[ $postType ]['title'] ?? '' ) );
			$description = sanitize_text_field( (string) ( $input[ $postType ]['description'] ?? '' ) );
			if ( $title !== '' || $description !== '' ) {
				$output[ $postType ] = array(
					'title'       => $this->limit( $title, 240 ),
					'description' => $this->limit( $description, 500 ),
				);
			}
		}
		return $output;
	}

	public function title( \WP_Post $post, string $fallback ): string {
		return $this->resolveField( $post, 'title', $fallback );
	}

	public function description( \WP_Post $post, string $fallback ): string {
		return $this->resolveField( $post, 'description', $fallback );
	}

	private function resolveField( \WP_Post $post, string $field, string $fallback ): string {
		$templates = $this->all();
		$template  = (string) ( $templates[ $post->post_type ][ $field ] ?? '' );
		if ( $template === '' ) {
			return $fallback;
		}
		$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28 );
		$author  = get_the_author_meta( 'display_name', (int) $post->post_author );
		$values  = array(
			'%%title%%'     => get_the_title( $post ),
			'%%sitename%%'  => get_bloginfo( 'name' ),
			'%%excerpt%%'   => $excerpt,
			'%%date%%'      => get_the_date( get_option( 'date_format' ), $post ),
			'%%modified%%'  => get_the_modified_date( get_option( 'date_format' ), $post ),
			'%%author%%'    => is_string( $author ) ? $author : '',
			'%%separator%%' => '–',
		);
		$value = trim( preg_replace( '/\s+/u', ' ', strtr( $template, $values ) ) ?? '' );
		return $value !== '' ? $value : $fallback;
	}

	private function limit( string $value, int $max ): string {
		return ( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max ) );
	}
}
