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

final class Meta {
	public const PREFIX = '_wwb_seo_';
	public const FIELDS = array( 'title', 'description', 'focus_keyword', 'canonical', 'robots', 'og_title', 'og_description', 'og_image', 'schema_type', 'schema_data', 'schema_json', 'cornerstone', 'business_value', 'primary_topic', 'search_intent', 'content_role', 'content_cluster' );

	public function register(): void {
		foreach ( self::FIELDS as $field ) {
			$sanitize = in_array( $field, array( 'canonical', 'og_image' ), true ) ? 'esc_url_raw' : 'sanitize_text_field';
			if ( $field === 'business_value' ) {
				$sanitize = array( $this, 'sanitizeBusinessValue' ); }
			if ( in_array( $field, array( 'schema_data', 'schema_json' ), true ) ) {
				$sanitize = array( $this, 'sanitizeJson' ); }
			register_post_meta(
				'',
				self::PREFIX . $field,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'revisions_enabled' => true,
					'sanitize_callback' => $sanitize,
					'auth_callback'     => static fn( $allowed, $key, $objectId ) => current_user_can( Capabilities::EDIT_CONTENT ) && current_user_can( 'edit_post', $objectId ),
				)
			);
		}
	}

	public function get( int $postId, string $field, string $fallback = '' ): string {
		$value = get_post_meta( $postId, self::PREFIX . $field, true );
		return is_string( $value ) && $value !== '' ? $value : $fallback;
	}

	public function set( int $postId, string $field, mixed $value ): void {
		if ( ! in_array( $field, self::FIELDS, true ) ) {
			return; }
		if ( $field === 'business_value' ) {
			$value = (string) max( 1, min( 5, absint( $value ) ) );
		} elseif ( in_array( $field, array( 'canonical', 'og_image' ), true ) ) {
			$value = esc_url_raw( (string) $value ); } elseif ( in_array( $field, array( 'schema_data', 'schema_json' ), true ) ) {
			$value = $this->sanitizeJson( $value ); } else {
				$value = sanitize_text_field( (string) $value ); }
			$limits = array(
				'title'          => 120,
				'description'    => 320,
				'focus_keyword'  => 80,
				'og_title'       => 120,
				'og_description' => 320,
				'primary_topic'   => 120,
				'content_cluster' => 120,
			);
			if ( isset( $limits[ $field ] ) ) {
				$value = $this->limit( (string) $value, $limits[ $field ] );}
			if ( $value === '' ) {
				delete_post_meta( $postId, self::PREFIX . $field );
				return; }
			update_post_meta( $postId, self::PREFIX . $field, in_array( $field, array( 'schema_data', 'schema_json' ), true ) ? wp_slash( $value ) : $value );
	}

	private function limit( string $value, int $max ): string {
		if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value ) ) <= $max ) {
			return $value;}
		return rtrim( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max ) );
	}

	public function sanitizeJson( mixed $value ): string {
		if ( ! is_string( $value ) || trim( $value ) === '' ) {
			return ''; }
		$decoded = json_decode( $value, true );
		if ( ! is_array( $decoded ) || json_last_error() !== JSON_ERROR_NONE ) {
			return ''; }
		return (string) wp_json_encode( $decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	}

	public function sanitizeBusinessValue( mixed $value ): string {
		return (string) max( 1, min( 5, absint( $value ) ) );
	}
}
