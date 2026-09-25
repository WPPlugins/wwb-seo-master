<?php
/** Dashboard version and update status. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;

final class VersionStatus {
	private const WIDGET_ID = 'wwb_seo_version_status';

	public function register(): void {
		if ( ! current_user_can( Capabilities::ACCESS_MENU ) ) {
			return;
		}
		wp_add_dashboard_widget( self::WIDGET_ID, __( 'WWB SEO Master', 'wwb-seo-master' ), array( $this, 'render' ) );
		$this->moveFirst();
	}

	public function assets( string $hook ): void {
		if ( $hook === 'index.php' && current_user_can( Capabilities::ACCESS_MENU ) ) {
			wp_enqueue_style( 'wwb-seo-dashboard-status', plugins_url( 'assets/admin-dashboard-status.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function render(): void {
		$update = $this->availableUpdate();
		echo '<div class="wwb-version-card ' . ( $update ? 'has-update' : 'is-current' ) . '"><div class="wwb-version-icon"><span class="dashicons ' . ( $update ? 'dashicons-update' : 'dashicons-yes-alt' ) . '"></span></div><div class="wwb-version-copy"><span class="wwb-version-kicker">' . esc_html__( 'SEO STATUS', 'wwb-seo-master' ) . '</span><h3>' . esc_html( $update ? __( 'A new version is available', 'wwb-seo-master' ) : __( 'Your SEO plugin is up to date', 'wwb-seo-master' ) ) . '</h3><p>';
		if ( $update ) {
			/* translators: 1: Installed plugin version. 2: Available plugin version. */
			echo esc_html( sprintf( __( 'Installed: %1$s · Available: %2$s', 'wwb-seo-master' ), WWBSEOMA_VERSION, (string) $update->new_version ) );
		} else {
			/* translators: %s: Installed plugin version. */
			echo esc_html( sprintf( __( 'Installed version: %s', 'wwb-seo-master' ), WWBSEOMA_VERSION ) );
		}
		echo '</p></div><div class="wwb-version-actions">';
		if ( $update && current_user_can( 'update_plugins' ) ) {
			$plugin = plugin_basename( WWBSEOMA_FILE );
			if ( ! empty( $update->package ) ) {
				$url = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $plugin ) ), 'upgrade-plugin_' . $plugin );
				echo '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Upgrade now', 'wwb-seo-master' ) . '</a>';
			} else {
				echo '<a class="button button-primary" href="' . esc_url( self_admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'View update', 'wwb-seo-master' ) . '</a>';
			}
		}
		if ( current_user_can( 'update_plugins' ) ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=wwb_seo_check_updates' ), 'wwb_seo_check_updates' );
			echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Check again', 'wwb-seo-master' ) . '</a>';
		}
		echo '</div></div><p class="wwb-version-note">' . esc_html__( 'Update availability uses WordPress’s secure plugin update system. Updates are never installed without your approval.', 'wwb-seo-master' ) . '</p>';
	}

	public function check(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wwb_seo_check_updates' );
		wp_clean_plugins_cache( true );
		wp_update_plugins();
		wp_safe_redirect( add_query_arg( 'wwb-update-checked', 1, admin_url( 'index.php' ) ) );
		exit;
	}

	private function availableUpdate(): ?object {
		$updates = get_site_transient( 'update_plugins' );
		$plugin  = plugin_basename( WWBSEOMA_FILE );
		$item    = is_object( $updates ) && isset( $updates->response[ $plugin ] ) && is_object( $updates->response[ $plugin ] ) ? $updates->response[ $plugin ] : null;
		return $item && version_compare( (string) ( $item->new_version ?? '' ), WWBSEOMA_VERSION, '>' ) ? $item : null;
	}

	private function moveFirst(): void {
		global $wp_meta_boxes;
		$widget = $wp_meta_boxes['dashboard']['normal']['core'][ self::WIDGET_ID ] ?? null;
		if ( ! $widget ) { return; }
		unset( $wp_meta_boxes['dashboard']['normal']['core'][ self::WIDGET_ID ] );
		$wp_meta_boxes['dashboard']['normal']['core'] = array( self::WIDGET_ID => $widget ) + $wp_meta_boxes['dashboard']['normal']['core'];
	}
}
