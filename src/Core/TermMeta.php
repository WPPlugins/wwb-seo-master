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

// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Unslashed term array values are allow-listed and sanitized per field before storage.

final class TermMeta {
	public const PREFIX = '_wwb_seo_';
	public const FIELDS = array( 'title', 'description', 'canonical', 'robots' );

	public function register(): void {
		foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $taxonomy ) {
			foreach ( self::FIELDS as $field ) {
				register_term_meta(
					$taxonomy,
					self::PREFIX . $field,
					array(
						'type'              => 'string',
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => $field === 'canonical' ? 'esc_url_raw' : 'sanitize_text_field',
						'auth_callback'     => static fn( $allowed, $key, $objectId )=>current_user_can( Capabilities::EDIT_CONTENT ) && current_user_can( 'edit_term', $objectId ),
					)
				);
			}
			add_action( $taxonomy . '_add_form_fields', array( $this, 'addFields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'editFields' ) );
			add_action( 'created_' . $taxonomy, array( $this, 'save' ) );
			add_action( 'edited_' . $taxonomy, array( $this, 'save' ) );
		}
	}

	public function get( int $termId, string $field, string $fallback = '' ): string {
		$value = get_term_meta( $termId, self::PREFIX . $field, true );
		return is_string( $value ) && $value !== '' ? $value : $fallback;
	}

	public function addFields(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			return;
		}
		wp_nonce_field( 'wwb_seo_term', 'wwb_seo_term_nonce' );
		foreach ( self::FIELDS as $field ) {
			echo '<div class="form-field"><label for="wwb-seo-' . esc_attr( $field ) . '">' . esc_html( $this->label( $field ) ) . '</label>';
			echo '<input id="wwb-seo-' . esc_attr( $field ) . '" name="wwb_seo_term[' . esc_attr( $field ) . ']"></div>';
		}
	}

	public function editFields( \WP_Term $term ): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			return;
		}
		wp_nonce_field( 'wwb_seo_term', 'wwb_seo_term_nonce' );
		foreach ( self::FIELDS as $field ) {
			echo '<tr class="form-field"><th><label for="wwb-seo-' . esc_attr( $field ) . '">' . esc_html( $this->label( $field ) ) . '</label></th><td>';
			echo '<input class="regular-text" id="wwb-seo-' . esc_attr( $field ) . '" name="wwb_seo_term[' . esc_attr( $field ) . ']" value="' . esc_attr( $this->get( $term->term_id, $field ) ) . '"></td></tr>';
		}
	}

	public function save( int $termId ): void {
		if ( ! isset( $_POST['wwb_seo_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwb_seo_term_nonce'] ) ), 'wwb_seo_term' ) ) {
			return; }
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) || ! current_user_can( 'edit_term', $termId ) ) {
			return; }
		$data = isset( $_POST['wwb_seo_term'] ) && is_array( $_POST['wwb_seo_term'] ) ? wp_unslash( $_POST['wwb_seo_term'] ) : array();
		foreach ( self::FIELDS as $field ) {
			$value = (string) ( $data[ $field ] ?? '' );
			$value = $field === 'canonical' ? esc_url_raw( $value ) : sanitize_text_field( $value );
			$value === '' ? delete_term_meta( $termId, self::PREFIX . $field ) : update_term_meta( $termId, self::PREFIX . $field, $value );
		}
	}

	private function label( string $field ): string {
		$labels = array(
			'title'       => __( 'SEO title', 'wwb-seo-master' ),
			'description' => __( 'Meta description', 'wwb-seo-master' ),
			'canonical'   => __( 'Canonical URL', 'wwb-seo-master' ),
			'robots'      => __( 'Robots', 'wwb-seo-master' ),
		);
		return $labels[ $field ] ?? $field;
	}
}
