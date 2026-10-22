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
		$checks = array(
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

		$phpSecurity = $this->phpSecurityStatus();
		if ( ! $phpSecurity['secure'] ) {
			$checks[] = array(
				'label'    => __( 'PHP security support', 'wwb-seo-master' ),
				'ok'       => true,
				'advisory' => true,
				'value'    => PHP_VERSION,
				'help'     => $phpSecurity['help'],
			);
		}

		return $checks;
	}

	/**
	 * Report whether the current PHP runtime includes the October 2026 fixes.
	 *
	 * This is advisory rather than a plugin requirement, so it must not reduce
	 * the SEO health score or prevent WWB SEO Master from loading.
	 *
	 * @return array{secure:bool,help:string}
	 */
	private function phpSecurityStatus(): array {
		$branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
		$fixed  = array(
			'8.2' => '8.2.35',
			'8.3' => '8.3.36',
			'8.4' => '8.4.27',
			'8.5' => '8.5.12',
		);

		if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
			return array(
				'secure' => false,
				'help'   => __( 'This PHP branch no longer receives upstream security fixes. Ask your hosting provider to upgrade PHP to a currently supported, fully patched release.', 'wwb-seo-master' ),
			);
		}

		if ( isset( $fixed[ $branch ] ) && version_compare( PHP_VERSION, $fixed[ $branch ], '<' ) ) {
			/* translators: %s: First PHP patch release in this branch containing the October 2026 security fixes. */
			$help = sprintf( __( 'A critical PHP security update is available. Ask your hosting provider to update PHP to version %s or newer in this branch.', 'wwb-seo-master' ), $fixed[ $branch ] );
			return array( 'secure' => false, 'help' => $help );
		}

		return array( 'secure' => true, 'help' => '' );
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
