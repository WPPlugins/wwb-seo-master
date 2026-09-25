<?php
/**
 * Role and capability management.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class Capabilities {
	public const VERSION          = 1;
	public const ACCESS_MENU      = 'wwb_seo_access_menu';
	public const VIEW_REPORTS     = 'wwb_seo_view_reports';
	public const EDIT_CONTENT     = 'wwb_seo_edit_content';
	public const MANAGE_REDIRECTS = 'wwb_seo_manage_redirects';
	public const USE_AI           = 'wwb_seo_use_ai';
	public const MANAGE_SETTINGS  = 'wwb_seo_manage_settings';

	public static function all(): array {
		return array( self::ACCESS_MENU, self::VIEW_REPORTS, self::EDIT_CONTENT, self::MANAGE_REDIRECTS, self::USE_AI, self::MANAGE_SETTINGS );
	}

	public static function labels(): array {
		return array(
			self::VIEW_REPORTS     => __( 'View SEO reports', 'wwb-seo-master' ),
			self::EDIT_CONTENT     => __( 'Edit content SEO', 'wwb-seo-master' ),
			self::MANAGE_REDIRECTS => __( 'Manage redirects and 404s', 'wwb-seo-master' ),
			self::USE_AI           => __( 'Use AI tools', 'wwb-seo-master' ),
			self::MANAGE_SETTINGS  => __( 'Manage global SEO settings', 'wwb-seo-master' ),
		);
	}

	public static function install(): void {
		self::ensureAdministrator();
		$editor = get_role( 'editor' );
		if ( $editor ) {
			$editor->add_cap( self::ACCESS_MENU );
			$editor->add_cap( self::VIEW_REPORTS );
			$editor->add_cap( self::EDIT_CONTENT );
		}
		update_option( 'wwb_seo_capabilities_version', self::VERSION, false );
	}

	public static function ensureAdministrator(): void {
		$administrator = get_role( 'administrator' );
		if ( $administrator ) {
			foreach ( self::all() as $capability ) {
				$administrator->add_cap( $capability );
			}
		}
	}

	public static function maybeInstall(): void {
		// Roles may be replaced or restored independently of this option. Keep administrators recoverable.
		self::ensureAdministrator();
		if ( (int) get_option( 'wwb_seo_capabilities_version', 0 ) < self::VERSION ) {
			self::install();
		}
	}

	public static function remove(): void {
		foreach ( wp_roles()->roles as $roleName => $details ) {
			$role = get_role( $roleName );
			if ( ! $role ) {
				continue;
			}
			foreach ( self::all() as $capability ) {
				$role->remove_cap( $capability );
			}
		}
		delete_option( 'wwb_seo_capabilities_version' );
	}
}
