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

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;}

// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery -- Explicit opt-in uninstall must permanently remove plugin-owned metadata and transient prefixes; caching is not applicable.

function wwb_seo_v4_uninstall_site(): void {
	global $wpdb;
	$options = get_option( 'wwb_seo_v4_options', array() );
	if ( empty( $options['delete_data_on_uninstall'] ) ) {
		return;}
	wp_clear_scheduled_hook( 'wwb_seo_autopilot_batch' );
	foreach ( array(
		'wwb_seo_v4_options',
		'wwb_seo_master_options',
		'wwb_seo_v4_redirects',
		'wwb_seo_master_redirects',
		'wwb_seo_v4_redirect_stats',
		'wwb_seo_v4_404s',
		'wwb_seo_v4_migration_log',
		'wwb_seo_schema_version',
		'wwb_seo_search_console_credentials',
		'wwb_seo_search_console_tokens',
		'wwb_seo_search_console_property',
		'wwb_seo_technical_audit',
		'wwb_seo_ai_settings',
		'wwb_seo_ai_api_key',
		'wwb_seo_ai_usage',
		'wwb_seo_backlink_center',
		'wwb_seo_content_index',
		'wwb_seo_indexnow_queue',
		'wwb_seo_indexnow_status',
		'wwb_seo_indexnow_key',
		'wwb_seo_capabilities_version',
		'wwb_seo_templates',
		'wwb_seo_sitemap_controls',
		'wwb_seo_schema_defaults',
		'wwb_seo_opportunity_tasks',
		'wwb_seo_opportunity_states',
		'wwb_seo_cannibalization_report',
		'wwb_seo_cannibalization_states',
		'wwb_seo_growth_report',
		'wwb_seo_impact_lab',
		'wwb_seo_index_intelligence',
		'wwb_seo_autopilot_report',
		'wwb_seo_autopilot_state',
		'wwb_seo_autopilot_build',
		'wwb_seo_keyword_map',
		'wwb_seo_internal_link_graph',
		'wwb_seo_internal_link_actions',
		'wwb_seo_release_guard',
		'wwb_seo_release_guard_log',
		'wwb_seo_refresh_workflow',
		'wwb_seo_ai_readiness',
		'wwb_seo_topical_authority',
		'wwb_seo_link_intelligence',
		'wwb_seo_taxonomy_language_intelligence',
		'wwb_seo_abilities',
	) as $option ) {
		delete_option( $option );}
	$postKeys = array(
		'_wwb_seo_title',
		'_wwb_seo_description',
		'_wwb_seo_focus_keyword',
		'_wwb_seo_canonical',
		'_wwb_seo_robots',
		'_wwb_seo_og_title',
		'_wwb_seo_og_description',
		'_wwb_seo_og_image',
		'_wwb_seo_schema_type',
		'_wwb_seo_schema_data',
		'_wwb_seo_schema_json',
		'_wwb_seo_v4_audit',
		'_wwb_seo_v4_migration_backup',
		'_wwb_seo_finisher_snapshot',
		'_wwb_seo_revisions',
		'_wwb_seo_release_baseline',
		'_wwb_seo_cornerstone',
		'_wwb_seo_primary_topic',
		'_wwb_seo_search_intent',
		'_wwb_seo_content_role',
		'_wwb_seo_content_cluster',
		'_wwb_seo_outgoing_ids',
		'_wwb_seo_incoming_count',
		'_wwb_seo_link_issues',
	);
	foreach ( $postKeys as $key ) {
		$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => $key ), array( '%s' ) );}
	foreach ( array( '_wwb_seo_title', '_wwb_seo_description', '_wwb_seo_canonical', '_wwb_seo_robots' ) as $key ) {
		$wpdb->delete( $wpdb->termmeta, array( 'meta_key' => $key ), array( '%s' ) );}
	$transientLike = $wpdb->esc_like( '_transient_wwb_seo_sc_' ) . '%';
	$timeoutLike   = $wpdb->esc_like( '_transient_timeout_wwb_seo_sc_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $transientLike, $timeoutLike ) );
	$linkLike        = $wpdb->esc_like( '_transient_wwb_seo_links_' ) . '%';
	$linkTimeoutLike = $wpdb->esc_like( '_transient_timeout_wwb_seo_links_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $linkLike, $linkTimeoutLike ) );
	$allLike        = $wpdb->esc_like( '_transient_wwb_seo_' ) . '%';
	$allTimeoutLike = $wpdb->esc_like( '_transient_timeout_wwb_seo_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $allLike, $allTimeoutLike ) );
	foreach ( wp_roles()->roles as $roleName => $details ) {
		$role = get_role( $roleName );
		if ( ! $role ) {
			continue;
		}
		foreach ( array( 'wwb_seo_access_menu', 'wwb_seo_view_reports', 'wwb_seo_edit_content', 'wwb_seo_manage_redirects', 'wwb_seo_use_ai', 'wwb_seo_manage_settings' ) as $capability ) {
			$role->remove_cap( $capability );
		}
	}
}

if ( is_multisite() ) {
	$wwbseoma_offset = 0;
	do {
		$wwbseoma_site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $wwbseoma_offset,
			)
		);
		foreach ( $wwbseoma_site_ids as $wwbseoma_site_id ) {
			switch_to_blog( (int) $wwbseoma_site_id );
			try {
				wwb_seo_v4_uninstall_site();
			} finally {
				restore_current_blog();}
		}
		$wwbseoma_count   = count( $wwbseoma_site_ids );
		$wwbseoma_offset += $wwbseoma_count;
	} while ( 100 === $wwbseoma_count );
} else {
	wwb_seo_v4_uninstall_site();}
