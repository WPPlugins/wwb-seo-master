<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Core;

final class SchemaDefaults {
	public const KEY = 'wwb_seo_schema_defaults';
	public const DATA_KEY = '_data';
	private const REUSABLE_TYPES = array( 'LocalBusiness', 'Organization', 'Service' );
	private const REUSABLE_FIELDS = array(
		'LocalBusiness' => array( 'name', 'image', 'telephone', 'price_range', 'street_address', 'locality', 'postal_code', 'country', 'latitude', 'longitude', 'opening_hours', 'same_as' ),
		'Organization'  => array( 'name', 'logo', 'telephone', 'email', 'same_as' ),
		'Service'       => array( 'provider', 'area_served' ),
	);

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
		$shared = isset( $input[ self::DATA_KEY ] ) && is_array( $input[ self::DATA_KEY ] ) ? $input[ self::DATA_KEY ] : array();
		foreach ( self::REUSABLE_TYPES as $type ) {
			$clean = $this->builder->sanitize( $type, $shared[ $type ] ?? array() );
			$clean = array_intersect_key( $clean, array_flip( self::REUSABLE_FIELDS[ $type ] ) );
			$clean = array_filter( $clean, static fn( mixed $value ): bool => $value !== '' && $value !== array() );
			if ( $clean !== array() ) {
				$output[ self::DATA_KEY ][ $type ] = $clean;
			}
		}
		return $output;
	}

	public function dataForType( string $type ): array {
		if ( ! in_array( $type, self::REUSABLE_TYPES, true ) ) {
			return array();
		}
		$all  = $this->all();
		$data = isset( $all[ self::DATA_KEY ][ $type ] ) && is_array( $all[ self::DATA_KEY ][ $type ] ) ? $all[ self::DATA_KEY ][ $type ] : array();
		$data = array_intersect_key( $this->builder->sanitize( $type, $data ), array_flip( self::REUSABLE_FIELDS[ $type ] ) );
		return array_filter( $data, static fn( mixed $value ): bool => $value !== '' && $value !== array() );
	}

	public function reusableFields( string $type ): array {
		return self::REUSABLE_FIELDS[ $type ] ?? array();
	}

	public function typeForPost( int|\WP_Post $post ): string {
		$postType = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post );
		$smart    = $postType === 'post' ? 'Article' : 'WebPage';
		$type     = (string) ( $this->all()[ $postType ] ?? $smart );
		return isset( $this->builder->types()[ $type ] ) ? $type : $smart;
	}
}
