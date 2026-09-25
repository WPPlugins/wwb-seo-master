<?php
/**
 * Global XML sitemap inclusion controls.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class SitemapControls {
	public const KEY = 'wwb_seo_sitemap_controls';

	public function register(): void {
		register_setting( 'wwb_seo_sitemap_controls', self::KEY, array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
	}

	public function all(): array {
		$value = get_option( self::KEY, array() );
		return wp_parse_args( is_array( $value ) ? $value : array(), array( 'excluded_post_types' => array(), 'excluded_taxonomies' => array() ) );
	}

	public function sanitize( mixed $input ): array {
		$input              = is_array( $input ) ? $input : array();
		$includedPostTypes  = array_map( 'sanitize_key', is_array( $input['post_types'] ?? null ) ? $input['post_types'] : array() );
		$includedTaxonomies = array_map( 'sanitize_key', is_array( $input['taxonomies'] ?? null ) ? $input['taxonomies'] : array() );
		$postTypes = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $postType ) {
			if ( $postType->show_ui ) {
				$postTypes[] = $postType->name;
			}
		}
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			if ( $taxonomy->show_ui ) {
				$taxonomies[] = $taxonomy->name;
			}
		}
		return array(
			'excluded_post_types' => array_values( array_diff( $postTypes, $includedPostTypes ) ),
			'excluded_taxonomies' => array_values( array_diff( $taxonomies, $includedTaxonomies ) ),
		);
	}

	public function postTypes( array $postTypes ): array {
		foreach ( $this->all()['excluded_post_types'] as $postType ) {
			unset( $postTypes[ $postType ] );
		}
		return $postTypes;
	}

	public function taxonomies( array $taxonomies ): array {
		foreach ( $this->all()['excluded_taxonomies'] as $taxonomy ) {
			unset( $taxonomies[ $taxonomy ] );
		}
		return $taxonomies;
	}
}
