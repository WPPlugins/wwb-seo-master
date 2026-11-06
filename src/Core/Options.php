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

final class Options {
	public const KEY      = 'wwb_seo_v4_options';
	private ?array $cache = null;

	public function defaults(): array {
		return array(
			'enabled'                  => 1,
			'metadata'                 => 1,
			'schema'                   => 1,
			'social'                   => 1,
			'sitemap'                  => 1,
			'llms_txt'                 => 1,
			'llms_limit'               => 20,
			'llms_custom'              => '',
			'crawler_controls'         => 1,
			'ai_search'                => 'allow',
			'ai_user'                  => 'allow',
			'ai_training'              => 'allow',
			'redirects'                => 1,
			'auto_redirects'           => 1,
			'breadcrumbs'              => 1,
			'monitor_404'              => 0,
			'search_console'           => 0,
			'indexnow'                 => 0,
			'google_verification'      => '',
			'bing_verification'        => '',
			'pinterest_verification'   => '',
			'site_kit_mode'            => 0,
			'conflict_protection'      => 1,
			'woocommerce'             => 0,
			'author_archives'          => 'index',
			'date_archives'            => 'index',
			'attachment_pages'         => 'keep',
			'setup_complete'           => 0,
			'site_type'                => 'organization',
			'organization_name'        => '',
			'organization_logo'        => '',
			'organization_same_as'     => array(),
			'organization_email'       => '',
			'organization_telephone'   => '',
			'delete_data_on_uninstall' => 1,
		);
	}

	public function all(): array {
		if ( $this->cache === null ) {
			$this->cache = wp_parse_args( get_option( self::KEY, array() ), $this->defaults() );}
		return $this->cache;
	}

	public function enabled( string $module ): bool {
		$options = $this->all();
		return ! empty( $options['enabled'] ) && ! empty( $options[ $module ] );
	}

	public function get( string $key, mixed $fallback = '' ): mixed {
		$options = $this->all();
		return $options[ $key ] ?? $fallback;
	}

	public function register(): void {
		register_setting( 'wwb_seo_v4', self::KEY, array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
	}

	public function sanitize( mixed $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$output = $this->defaults();
		foreach ( array( 'enabled', 'metadata', 'schema', 'social', 'sitemap', 'llms_txt', 'crawler_controls', 'redirects', 'auto_redirects', 'breadcrumbs', 'monitor_404', 'search_console', 'indexnow', 'site_kit_mode', 'conflict_protection', 'woocommerce', 'setup_complete', 'delete_data_on_uninstall' ) as $key ) {
			$output[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}
		$output['organization_name']      = sanitize_text_field( (string) ( $input['organization_name'] ?? '' ) );
		$output['organization_logo']      = esc_url_raw( (string) ( $input['organization_logo'] ?? '' ) );
		$output['organization_email']     = sanitize_email( (string) ( $input['organization_email'] ?? '' ) );
		$output['organization_telephone'] = sanitize_text_field( (string) ( $input['organization_telephone'] ?? '' ) );
		foreach ( array( 'google_verification', 'bing_verification', 'pinterest_verification' ) as $verification ) {
			$value = sanitize_text_field( (string) ( $input[ $verification ] ?? '' ) );
			$output[ $verification ] = preg_match( '/^[A-Za-z0-9._-]{0,200}$/', $value ) ? $value : '';
		}
		$sameAs                           = is_array( $input['organization_same_as'] ?? null ) ? $input['organization_same_as'] : preg_split( '/\R/u', (string) ( $input['organization_same_as'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY );
		$output['organization_same_as']   = array_values( array_filter( array_map( 'esc_url_raw', is_array( $sameAs ) ? $sameAs : array() ) ) );
		$output['llms_limit']             = max( 5, min( 50, absint( $input['llms_limit'] ?? 20 ) ) );
		$output['llms_custom']            = sanitize_textarea_field( (string) ( $input['llms_custom'] ?? '' ) );
		foreach ( array( 'ai_search', 'ai_user', 'ai_training' ) as $policy ) {
			$value             = (string) ( $input[ $policy ] ?? 'allow' );
			$output[ $policy ] = in_array( $value, array( 'allow', 'block' ), true ) ? $value : 'allow';
		}
		$authorArchives            = (string) ( $input['author_archives'] ?? 'index' );
		$output['author_archives'] = in_array( $authorArchives, array( 'index', 'noindex', 'disable' ), true ) ? $authorArchives : 'index';
		$dateArchives            = (string) ( $input['date_archives'] ?? 'index' );
		$output['date_archives'] = in_array( $dateArchives, array( 'index', 'noindex', 'disable' ), true ) ? $dateArchives : 'index';
		$attachmentPages            = (string) ( $input['attachment_pages'] ?? 'keep' );
		$output['attachment_pages'] = in_array( $attachmentPages, array( 'keep', 'noindex', 'redirect' ), true ) ? $attachmentPages : 'keep';
		$siteType            = (string) ( $input['site_type'] ?? 'organization' );
		$output['site_type'] = in_array( $siteType, array( 'organization', 'person' ), true ) ? $siteType : 'organization';
		$this->cache         = $output;
		return $output;
	}

	public function migrateV3(): void {
		if ( get_option( self::KEY, null ) !== null ) {
			return; }
		$legacy = get_option( 'wwb_seo_master_options', array() );
		if ( ! is_array( $legacy ) || $legacy === array() ) {
			add_option( self::KEY, $this->defaults(), '', false );
			return; }
		$options = $this->defaults();
		foreach ( array( 'enabled', 'enable_schema', 'enable_og', 'enable_sitemap', 'enable_redirects', 'enable_404_monitor' ) as $legacyKey ) {
			$newKey = match ( $legacyKey ) {
				'enable_schema'=>'schema',
				'enable_og'=>'social',
				'enable_sitemap'=>'sitemap',
				'enable_redirects'=>'redirects',
				'enable_404_monitor'=>'monitor_404',
				default=>'enabled',
			};
			$options[ $newKey ] = empty( $legacy[ $legacyKey ] ) ? 0 : 1;
		}
		$options['organization_name'] = sanitize_text_field( (string) ( $legacy['organization_name'] ?? '' ) );
		$options['organization_logo'] = esc_url_raw( (string) ( $legacy['organization_logo'] ?? '' ) );
		add_option( self::KEY, $options, '', false );
	}
}
