<?php
/**
 * SEO access controls.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The updated query flag only controls a success notice; save() verifies its action nonce.

use WildWebBuilder\SEOMaster\Core\Capabilities;

final class AccessPage {
	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO access', 'wwb-seo-master' ), __( 'Access', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-access', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage SEO access.', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$roles  = wp_roles()->roles;
		$labels = Capabilities::labels();
		echo '<div class="wrap"><h1>' . esc_html__( 'SEO roles and access', 'wwb-seo-master' ) . '</h1>';
		echo '<p>' . esc_html__( 'Give each WordPress role only the SEO tools it needs. Normal WordPress permissions still apply: a user can edit SEO only for content they are otherwise allowed to edit.', 'wwb-seo-master' ) . '</p>';
		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'SEO access was updated.', 'wwb-seo-master' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_save_access">';
		wp_nonce_field( 'wwb_seo_save_access' );
		echo '<div class="wwb-access-table"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'WordPress role', 'wwb-seo-master' ) . '</th>';
		foreach ( $labels as $label ) {
			echo '<th>' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $roles as $roleName => $details ) {
			$role  = get_role( $roleName );
			$fixed = 'administrator' === $roleName;
			echo '<tr><th scope="row">' . esc_html( translate_user_role( $details['name'] ) ) . ( $fixed ? '<br><small>' . esc_html__( 'Always has full access', 'wwb-seo-master' ) . '</small>' : '' ) . '</th>';
			foreach ( $labels as $capability => $label ) {
				$checked = $fixed || ( $role && $role->has_cap( $capability ) );
				echo '<td><label><span class="screen-reader-text">' . esc_html( $label ) . '</span><input type="checkbox" name="roles[' . esc_attr( $roleName ) . '][]" value="' . esc_attr( $capability ) . '" ' . checked( $checked, true, false ) . ( $fixed ? ' disabled' : '' ) . '></label></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		echo '<p class="description">' . esc_html__( 'Global settings include provider credentials, Search Console, migration and plugin configuration. Only administrators can change this access matrix.', 'wwb-seo-master' ) . '</p>';
		submit_button( __( 'Save access', 'wwb-seo-master' ) );
		echo '</form></div>';
	}

	public function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wwb_seo_save_access' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Role names and capability values are validated against WordPress roles and the plugin allow-list below.
		$submitted = isset( $_POST['roles'] ) && is_array( $_POST['roles'] ) ? wp_unslash( $_POST['roles'] ) : array();
		$allowed   = Capabilities::all();
		foreach ( wp_roles()->roles as $roleName => $details ) {
			$role = get_role( $roleName );
			if ( ! $role || 'administrator' === $roleName ) {
				continue;
			}
			$selected = isset( $submitted[ $roleName ] ) && is_array( $submitted[ $roleName ] ) ? array_map( 'sanitize_key', $submitted[ $roleName ] ) : array();
			foreach ( $allowed as $capability ) {
				if ( Capabilities::ACCESS_MENU === $capability ) {
					continue;
				}
				if ( in_array( $capability, $selected, true ) ) {
					$role->add_cap( $capability );
				} else {
					$role->remove_cap( $capability );
				}
			}
			$menuCapabilities = array( Capabilities::VIEW_REPORTS, Capabilities::EDIT_CONTENT, Capabilities::MANAGE_REDIRECTS, Capabilities::MANAGE_SETTINGS );
			if ( array_intersect( $menuCapabilities, $selected ) ) {
				$role->add_cap( Capabilities::ACCESS_MENU );
			} else {
				$role->remove_cap( Capabilities::ACCESS_MENU );
			}
		}
		Capabilities::ensureAdministrator();
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-access&updated=1' ) );
		exit;
	}
}
