<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Core;

final class SchemaDefaults {
	public const KEY = 'wwb_seo_schema_defaults';

	public function __construct( private ?SchemaBuilder $builder = null ) {
		$this->builder ??= new SchemaBuilder();
	}

	public function register(): void {
		register_setting( 'wwb_seo_schema_defaults', self::KEY, array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
	}

	public function all(): array {
		$value = get_option( self::KEY, array() );
		return is_array( $value ) ? $value : array();
	}

	public function sanitize( mixed $input ): array {
		$input   = is_array( $input ) ? $input : array();
		$allowed = array_keys( $this->builder->types() );
		$output  = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $postType ) {
			if ( ! $postType->show_ui ) {
				continue;
			}
			$type = sanitize_text_field( (string) ( $input[ $postType->name ] ?? '' ) );
			if ( in_array( $type, $allowed, true ) ) {
				$output[ $postType->name ] = $type;
			}
		}
		return $output;
	}

	public function typeForPost( int|\WP_Post $post ): string {
		$postType = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post );
		$smart    = $postType === 'post' ? 'Article' : 'WebPage';
		$type     = (string) ( $this->all()[ $postType ] ?? $smart );
		return isset( $this->builder->types()[ $type ] ) ? $type : $smart;
	}
}
