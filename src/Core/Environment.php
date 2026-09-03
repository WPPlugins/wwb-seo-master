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

final class Environment {
	public function checks(): array {
		global $wp_version;
		return array(
			array(
				'label' => __( 'PHP version', 'wwb-seo-master' ),
				'ok'    => version_compare( PHP_VERSION, '8.0', '>=' ),
				'value' => PHP_VERSION,
				'help'  => __( 'WWB SEO requires PHP 8.0 or newer. Ask your host to use a currently supported PHP release.', 'wwb-seo-master' ),
			),
			array(
				'label' => __( 'WordPress version', 'wwb-seo-master' ),
				'ok'    => version_compare( (string) $wp_version, '6.0', '>=' ),
				'value' => (string) $wp_version,
				'help'  => __( 'WWB SEO requires WordPress 6.0 or newer.', 'wwb-seo-master' ),
			),
			array(
				'label' => __( 'DOM document support', 'wwb-seo-master' ),
				'ok'    => class_exists( '\DOMDocument' ),
				'value' => class_exists( '\DOMDocument' ) ? __( 'Available', 'wwb-seo-master' ) : __( 'Unavailable', 'wwb-seo-master' ),
				'help'  => __( 'DOM improves image and internal-link scanning. The plugin remains active when it is unavailable.', 'wwb-seo-master' ),
			),
			array(
				'label' => __( 'Secure encryption', 'wwb-seo-master' ),
				'ok'    => function_exists( 'openssl_encrypt' ) && function_exists( 'openssl_decrypt' ),
				'value' => function_exists( 'openssl_encrypt' ) ? __( 'Available', 'wwb-seo-master' ) : __( 'Unavailable', 'wwb-seo-master' ),
				'help'  => __( 'OpenSSL protects optional Search Console credentials and the OpenAI API key.', 'wwb-seo-master' ),
			),
			array(
				'label' => __( 'Pretty permalinks', 'wwb-seo-master' ),
				'ok'    => (string) get_option( 'permalink_structure', '' ) !== '',
				'value' => (string) get_option( 'permalink_structure', '' ) !== '' ? __( 'Enabled', 'wwb-seo-master' ) : __( 'Disabled', 'wwb-seo-master' ),
				'help'  => __( 'Readable permalinks are recommended for visitors and make redirect management easier.', 'wwb-seo-master' ),
			),
		);
	}

	public function siteKit(): array {
		$active        = defined( 'GOOGLESITEKIT_VERSION' ) || class_exists( 'Google\Site_Kit\Plugin' );
		$searchConsole = false;
		if ( $active ) {
			$settings      = get_option( 'googlesitekit_search-console_settings', array() );
			$searchConsole = is_array( $settings ) && ! empty( $settings['propertyID'] );
		}
		return array(
			'active'         => $active,
			'search_console' => $searchConsole,
		);
	}

	public function conflicts(): array {
		$items = array();
		foreach ( array(
			'Yoast SEO'         => defined( 'WPSEO_VERSION' ),
			'Rank Math'         => defined( 'RANK_MATH_VERSION' ),
			'All in One SEO'    => defined( 'AIOSEO_VERSION' ),
			'SEOPress'          => defined( 'SEOPRESS_VERSION' ),
			'The SEO Framework' => defined( 'THE_SEO_FRAMEWORK_VERSION' ),
		) as $name => $active ) {
			if ( $active ) {
				$items[] = $name;}
		}
		return $items;
	}
}
