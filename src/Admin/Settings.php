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

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Mutating handlers call authorize() before input; remaining query arguments are read-only admin state.
// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload metadata is checked for origin/size and file content is parsed by the strict Transfer importer.

use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\Redirects;
use WildWebBuilder\SEOMaster\Core\NotFoundMonitor;
use WildWebBuilder\SEOMaster\Core\Migration;
use WildWebBuilder\SEOMaster\Core\Transfer;

final class Settings {
	public function __construct( private Options $options, private Redirects $redirects, private NotFoundMonitor $monitor, private Migration $migration, private Transfer $transfer ) {}

	public function menu(): void {
		add_menu_page( __( 'WWB SEO Master', 'wwb-seo-master' ), 'WWB SEO', 'manage_options', 'wwb-seo-v4', array( $this, 'page' ), 'dashicons-chart-line', 58 );
		add_submenu_page( 'wwb-seo-v4', __( 'Settings', 'wwb-seo-master' ), __( 'Settings', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4', array( $this, 'page' ) );
		add_submenu_page( 'wwb-seo-v4', __( 'Redirects', 'wwb-seo-master' ), __( 'Redirects', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-redirects', array( $this, 'redirectsPage' ) );
		add_submenu_page( 'wwb-seo-v4', __( '404 Monitor', 'wwb-seo-master' ), __( '404 Monitor', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-404', array( $this, 'notFoundPage' ) );
		add_submenu_page( 'wwb-seo-v4', __( 'Migration', 'wwb-seo-master' ), __( 'Migration', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-migration', array( $this, 'migrationPage' ) );
	}

	/**
	 * Load local styles only on WWB SEO administration screens.
	 *
	 * @param string $hookSuffix Current administration page hook suffix.
	 * @return void
	 */
	public function assets( string $hookSuffix ): void {
		if ( ! str_contains( $hookSuffix, 'wwb-seo' ) ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-admin-settings', plugins_url( 'assets/admin-settings.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		wp_enqueue_script( 'wwb-seo-admin-tools', plugins_url( 'assets/admin-tools.js', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION, true );
	}

	public function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return; }
		$values = $this->options->all();
		echo '<div class="wrap wwb-settings"><div class="wwb-hero"><span class="wwb-badge">' . esc_html__( 'Version 5.7.1 — archive controls', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'WWB SEO Master', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Fast SEO with connected entities, consistent indexability, AI crawler controls and an opt-in AI assistant. No advertising or telemetry.', 'wwb-seo-master' ) . '</p></div><form method="post" action="options.php">';
		settings_fields( 'wwb_seo_v4' );
		$key = Options::KEY;
		echo '<input type="hidden" name="' . esc_attr( $key ) . '[setup_complete]" value="1"><div class="wwb-grid">';
		$this->moduleCard( $key, $values );
		$this->archiveCard( $key, $values );
		$this->identityCard( $key, $values );
		$this->aiCard( $key, $values );
		$this->crawlerCard( $key, $values );
		echo '<section class="wwb-card"><h2>' . esc_html__( 'Integrations and safety', 'wwb-seo-master' ) . '</h2>';
		foreach ( array(
			'site_kit_mode'       => __( 'Google Site Kit companion mode', 'wwb-seo-master' ),
			'search_console'      => __( 'Direct read-only Search Console', 'wwb-seo-master' ),
			'conflict_protection' => __( 'Disable overlapping output when a major SEO plugin is active', 'wwb-seo-master' ),
		) as $name => $label ) {
			$this->toggle( $key, $values, $name, $label );}
		echo '</section><section class="wwb-card wwb-danger"><h2>' . esc_html__( 'Data lifecycle', 'wwb-seo-master' ) . '</h2>';
		$this->toggle( $key, $values, 'delete_data_on_uninstall', __( 'Permanently delete WWB data when the plugin is deleted', 'wwb-seo-master' ) );
		echo '<p class="wwb-note">' . esc_html__( 'Recommended for clean removal. When enabled, deleting the plugin removes its settings, reports, cached data and WWB metadata. Deactivation never deletes anything. Turn this off only if you plan to reinstall and want to keep the data.', 'wwb-seo-master' ) . '</p></section></div>';
		submit_button();
		echo '</form><hr><h2>' . esc_html__( 'Configuration transfer', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Export module settings and redirects as a portable JSON file.', 'wwb-seo-master' ) . '</p><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wwb_seo_export' ), 'wwb_seo_export' ) ) . '">' . esc_html__( 'Export configuration', 'wwb-seo-master' ) . '</a></p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_import">';
		wp_nonce_field( 'wwb_seo_import' );
		echo '<input type="file" name="wwb_import" accept="application/json,.json" required> ';
		submit_button( __( 'Import configuration', 'wwb-seo-master' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}

	private function archiveCard( string $key, array $values ): void {
		$mode           = (string) ( $values['author_archives'] ?? 'index' );
		$dateMode       = (string) ( $values['date_archives'] ?? 'index' );
		$attachmentMode = (string) ( $values['attachment_pages'] ?? 'keep' );
		echo '<section class="wwb-card"><h2>' . esc_html__( 'Archive indexing', 'wwb-seo-master' ) . '</h2>';
		echo '<div class="wwb-field"><label for="wwb-author-archives">' . esc_html__( 'Author archives', 'wwb-seo-master' ) . '</label>';
		echo '<select id="wwb-author-archives" name="' . esc_attr( $key ) . '[author_archives]">';
		echo '<option value="index" ' . selected( $mode, 'index', false ) . '>' . esc_html__( 'Index author archives', 'wwb-seo-master' ) . '</option>';
		echo '<option value="noindex" ' . selected( $mode, 'noindex', false ) . '>' . esc_html__( 'Noindex author archives', 'wwb-seo-master' ) . '</option>';
		echo '<option value="disable" ' . selected( $mode, 'disable', false ) . '>' . esc_html__( 'Disable and redirect to homepage', 'wwb-seo-master' ) . '</option>';
		echo '</select><p class="description">' . esc_html__( 'Choose Noindex for thin or duplicate author pages. Disable redirects author archives to the homepage. Noindex and disabled author archives are removed from the XML sitemap.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="wwb-field"><label for="wwb-date-archives">' . esc_html__( 'Date archives', 'wwb-seo-master' ) . '</label>';
		echo '<select id="wwb-date-archives" name="' . esc_attr( $key ) . '[date_archives]">';
		echo '<option value="index" ' . selected( $dateMode, 'index', false ) . '>' . esc_html__( 'Index date archives', 'wwb-seo-master' ) . '</option>';
		echo '<option value="noindex" ' . selected( $dateMode, 'noindex', false ) . '>' . esc_html__( 'Noindex date archives', 'wwb-seo-master' ) . '</option>';
		echo '<option value="disable" ' . selected( $dateMode, 'disable', false ) . '>' . esc_html__( 'Disable and redirect to homepage', 'wwb-seo-master' ) . '</option>';
		echo '</select><p class="description">' . esc_html__( 'Date archives often repeat posts already available elsewhere. Noindex keeps them usable for visitors; Disable redirects them to the homepage.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="wwb-field"><label for="wwb-attachment-pages">' . esc_html__( 'Media attachment pages', 'wwb-seo-master' ) . '</label>';
		echo '<select id="wwb-attachment-pages" name="' . esc_attr( $key ) . '[attachment_pages]">';
		echo '<option value="keep" ' . selected( $attachmentMode, 'keep', false ) . '>' . esc_html__( 'Keep and index attachment pages', 'wwb-seo-master' ) . '</option>';
		echo '<option value="noindex" ' . selected( $attachmentMode, 'noindex', false ) . '>' . esc_html__( 'Keep attachment pages but noindex them', 'wwb-seo-master' ) . '</option>';
		echo '<option value="redirect" ' . selected( $attachmentMode, 'redirect', false ) . '>' . esc_html__( 'Redirect to the attached post or media file', 'wwb-seo-master' ) . '</option>';
		echo '</select><p class="description">' . esc_html__( 'Redirect prevents thin standalone media pages. An attachment with a published parent goes to that post; otherwise it goes directly to its media file.', 'wwb-seo-master' ) . '</p></div></section>';
	}

	private function moduleCard( string $key, array $values ): void {
		echo '<section class="wwb-card"><h2>' . esc_html__( 'Core SEO modules', 'wwb-seo-master' ) . '</h2>';
		foreach ( array(
			'enabled'        => __( 'WWB SEO master switch', 'wwb-seo-master' ),
			'metadata'       => __( 'Titles, descriptions, canonical and robots', 'wwb-seo-master' ),
			'schema'         => __( 'Connected Schema.org graph', 'wwb-seo-master' ),
			'social'         => __( 'Open Graph and X Cards', 'wwb-seo-master' ),
			'sitemap'        => __( 'Indexability-aware XML sitemap', 'wwb-seo-master' ),
			'redirects'      => __( 'Internal redirects', 'wwb-seo-master' ),
			'auto_redirects' => __( 'Automatic redirects after URL changes', 'wwb-seo-master' ),
			'breadcrumbs'    => __( 'Breadcrumb HTML and schema', 'wwb-seo-master' ),
			'monitor_404'    => __( 'Privacy-safe 404 monitor', 'wwb-seo-master' ),
		) as $name => $label ) {
			$this->toggle( $key, $values, $name, $label );}
		echo '</section>';
	}

	private function identityCard( string $key, array $values ): void {
		echo '<section class="wwb-card"><h2>' . esc_html__( 'Public identity and knowledge graph', 'wwb-seo-master' ) . '</h2><p class="wwb-note">' . esc_html__( 'Use facts that are publicly visible and consistent across your website.', 'wwb-seo-master' ) . '</p>';
		echo '<div class="wwb-field"><label>' . esc_html__( 'Identity type', 'wwb-seo-master' ) . '</label><select name="' . esc_attr( $key ) . '[site_type]"><option value="organization" ' . selected( $values['site_type'], 'organization', false ) . '>' . esc_html__( 'Organization', 'wwb-seo-master' ) . '</option><option value="person" ' . selected( $values['site_type'], 'person', false ) . '>' . esc_html__( 'Person', 'wwb-seo-master' ) . '</option></select></div>';
		foreach ( array(
			'organization_name'      => array( 'text', __( 'Public name', 'wwb-seo-master' ) ),
			'organization_logo'      => array( 'url', __( 'Logo or profile image URL', 'wwb-seo-master' ) ),
			'organization_email'     => array( 'email', __( 'Public contact email', 'wwb-seo-master' ) ),
			'organization_telephone' => array( 'text', __( 'Public telephone', 'wwb-seo-master' ) ),
		) as $name => $field ) {
			echo '<div class="wwb-field"><label>' . esc_html( $field[1] ) . '</label><input type="' . esc_attr( $field[0] ) . '" name="' . esc_attr( $key ) . '[' . esc_attr( $name ) . ']" value="' . esc_attr( (string) $values[ $name ] ) . '"></div>';}
		echo '<div class="wwb-field"><label>' . esc_html__( 'Official profile URLs (one per line)', 'wwb-seo-master' ) . '</label><textarea rows="5" name="' . esc_attr( $key ) . '[organization_same_as]">' . esc_textarea( implode( "\n", (array) $values['organization_same_as'] ) ) . '</textarea></div></section>';
	}

	private function aiCard( string $key, array $values ): void {
		echo '<section class="wwb-card"><h2>' . esc_html__( 'AI discovery file', 'wwb-seo-master' ) . '</h2>';
		$this->toggle( $key, $values, 'llms_txt', __( 'Publish a dynamic /llms.txt', 'wwb-seo-master' ) );
		echo '<p class="wwb-note">' . esc_html__( 'llms.txt is an experimental convention for services that choose to read it. Google Search states that it ignores llms.txt, so this setting does not improve Google rankings or AI Overview eligibility.', 'wwb-seo-master' ) . '</p>';
		echo '<div class="wwb-field"><label>' . esc_html__( 'Maximum important pages', 'wwb-seo-master' ) . '</label><input type="number" min="5" max="50" name="' . esc_attr( $key ) . '[llms_limit]" value="' . esc_attr( (string) $values['llms_limit'] ) . '"></div>';
		echo '<div class="wwb-field"><label>' . esc_html__( 'Additional verified information', 'wwb-seo-master' ) . '</label><textarea rows="6" name="' . esc_attr( $key ) . '[llms_custom]" placeholder="' . esc_attr__( 'Optional policies, documentation or service notes. Plain Markdown is allowed.', 'wwb-seo-master' ) . '">' . esc_textarea( (string) $values['llms_custom'] ) . '</textarea></div>';
		echo '<p><a href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview llms.txt', 'wwb-seo-master' ) . ' ↗</a></p></section>';
	}

	private function crawlerCard( string $key, array $values ): void {
		echo '<section class="wwb-card"><h2>' . esc_html__( 'AI crawler policy', 'wwb-seo-master' ) . '</h2>';
		$this->toggle( $key, $values, 'crawler_controls', __( 'Publish explicit AI crawler rules', 'wwb-seo-master' ) );
		foreach ( array(
			'ai_search'   => array( __( 'AI search indexing', 'wwb-seo-master' ), __( 'OAI-SearchBot, Claude-SearchBot, PerplexityBot', 'wwb-seo-master' ) ),
			'ai_user'     => array( __( 'User-requested retrieval', 'wwb-seo-master' ), __( 'ChatGPT-User, Claude-User, Perplexity-User', 'wwb-seo-master' ) ),
			'ai_training' => array( __( 'Model training and extended use', 'wwb-seo-master' ), __( 'GPTBot, ClaudeBot, Google-Extended, CCBot', 'wwb-seo-master' ) ),
		) as $name => $copy ) {
			echo '<div class="wwb-field"><label>' . esc_html( $copy[0] ) . '</label><select name="' . esc_attr( $key ) . '[' . esc_attr( $name ) . ']"><option value="allow" ' . selected( $values[ $name ], 'allow', false ) . '>' . esc_html__( 'Allow', 'wwb-seo-master' ) . '</option><option value="block" ' . selected( $values[ $name ], 'block', false ) . '>' . esc_html__( 'Block', 'wwb-seo-master' ) . '</option></select><p class="description">' . esc_html( $copy[1] ) . '</p></div>';
		}
		echo '<p class="wwb-note">' . esc_html__( 'Blocking search or user-retrieval bots may reduce visibility in AI answers. Training controls are kept separate.', 'wwb-seo-master' ) . '</p></section>';
	}

	private function toggle( string $key, array $values, string $name, string $label ): void {
		echo '<label class="wwb-switch"><span>' . esc_html( $label ) . '</span><input type="checkbox" name="' . esc_attr( $key ) . '[' . esc_attr( $name ) . ']" value="1" ' . checked( ! empty( $values[ $name ] ), true, false ) . '></label>';
	}

	public function redirectsPage(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return; }
		echo '<div class="wrap"><h1>' . esc_html__( 'WWB SEO Redirects', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Redirects preserve visitors and search signals when URLs change. WWB SEO automatically creates a permanent redirect after a published permalink changes.', 'wwb-seo-master' ) . '</p>';
		if ( isset( $_GET['wwb_error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['wwb_error'] ) ) ) . '</p></div>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_add_redirect">';
		wp_nonce_field( 'wwb_seo_redirect' );
		echo '<p><input required name="from" placeholder="/old-url"> <input required name="to" placeholder="/new-url"> <select name="code"><option>301</option><option>302</option><option>307</option><option>308</option></select> ';
		submit_button( __( 'Add redirect', 'wwb-seo-master' ), 'primary', 'submit', false );
		echo '</p></form><table class="widefat striped"><thead><tr><th>' . esc_html__( 'From', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'To', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Code', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Source', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Hits', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Last used', 'wwb-seo-master' ) . '</th><th></th></tr></thead><tbody>';
		$stats = $this->redirects->stats();
		foreach ( $this->redirects->all() as $item ) {
			$delete    = wp_nonce_url( admin_url( 'admin-post.php?action=wwb_seo_delete_redirect&from=' . rawurlencode( $item['from'] ) ), 'wwb_seo_delete_redirect' );
			$itemStats = $stats[ md5( $item['from'] ) ] ?? array();
			$source    = match ( $item['source'] ?? 'manual' ) {
				'automatic'=>__( 'Automatic URL change', 'wwb-seo-master' ), 'migration'=>__( 'Migration', 'wwb-seo-master' ), default=>__( 'Manual', 'wwb-seo-master' )};
			echo '<tr><td>' . esc_html( $item['from'] ) . '</td><td>' . esc_html( $item['to'] ) . '</td><td>' . esc_html( (string) $item['code'] ) . '</td><td>' . esc_html( $source ) . '</td><td>' . esc_html( (string) absint( $itemStats['hits'] ?? 0 ) ) . '</td><td>' . esc_html( (string) ( $itemStats['last_seen'] ?? '—' ) ) . '</td><td><a href="' . esc_url( $delete ) . '">' . esc_html__( 'Delete', 'wwb-seo-master' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public function notFoundPage(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return; }
		echo '<div class="wrap"><h1>' . esc_html__( 'WWB SEO 404 Monitor', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Only URL paths are stored; query strings are discarded. Repeated hits are grouped for one minute to protect database performance.', 'wwb-seo-master' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wwb_seo_clear_404' ), 'wwb_seo_clear_404' ) ) . '">' . esc_html__( 'Clear log', 'wwb-seo-master' ) . '</a></p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'URL', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Hits', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Last seen', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		foreach ( array_reverse( $this->monitor->all() ) as $item ) {
			echo '<tr><td>' . esc_html( $item['url'] ) . '</td><td>' . esc_html( (string) $item['hits'] ) . '</td><td>' . esc_html( $item['last_seen'] ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public function migrationPage(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return; }
		echo '<div class="wrap"><h1>' . esc_html__( 'WWB SEO Migration', 'wwb-seo-master' ) . '</h1>';
		echo '<p>' . esc_html__( 'Copy supported SEO metadata from another plugin into WWB SEO Master. Existing WWB values are never overwritten, and every changed page receives a rollback backup.', 'wwb-seo-master' ) . '</p>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'What is imported?', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'Only stored SEO titles, meta descriptions, focus phrases and canonical URLs. Generated title templates, redirects, schema settings and global plugin options are not imported.', 'wwb-seo-master' ) . '</p></div>';
		if ( isset( $_GET['processed'] ) ) {
			/* translators: 1: Number of source records processed, 2: Number of individual metadata fields imported. */
			$resultLabel = sprintf( __( 'Processed %1$d source records and imported %2$d individual fields. A zero import count means the source fields were empty or WWB already had values.', 'wwb-seo-master' ), absint( $_GET['processed'] ), absint( $_GET['imported'] ?? 0 ) );
			echo '<div class="notice notice-success"><p>' . esc_html( $resultLabel ) . '</p></div>';}
		if ( isset( $_GET['continue_source'], $_GET['next_offset'] ) ) {
			$source = sanitize_key( wp_unslash( $_GET['continue_source'] ) );
			$offset = absint( $_GET['next_offset'] );
			echo '<div class="notice notice-info"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><p>' . esc_html__( 'More source records remain.', 'wwb-seo-master' ) . ' <input type="hidden" name="action" value="wwb_seo_migrate"><input type="hidden" name="source" value="' . esc_attr( $source ) . '"><input type="hidden" name="offset" value="' . esc_attr( $offset ) . '">';
			wp_nonce_field( 'wwb_seo_migrate' );
			submit_button( __( 'Continue migration', 'wwb-seo-master' ), 'primary', 'submit', false );
			echo '</p></form></div>';
		}
		if ( isset( $_GET['rollback_remaining'] ) ) {
			$rolledBack = absint( $_GET['rolled_back'] ?? 0 );
			/* translators: %d: Number of posts restored in the preceding rollback batch. */
			$rollbackLabel = sprintf( __( 'Restored %d posts in this rollback batch. More rollback backups remain.', 'wwb-seo-master' ), $rolledBack );
			echo '<div class="notice notice-warning"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><p>' . esc_html( $rollbackLabel ) . ' <input type="hidden" name="action" value="wwb_seo_rollback">';
			wp_nonce_field( 'wwb_seo_rollback' );
			submit_button( __( 'Continue rollback', 'wwb-seo-master' ), 'primary', 'submit', false );
			echo '</p></form></div>';
		} elseif ( isset( $_GET['rollback_complete'] ) ) {
			/* translators: %d: Number of posts restored in the final rollback batch. */
			$rollbackLabel = sprintf( __( 'Rollback complete. Restored %d posts in the final batch.', 'wwb-seo-master' ), absint( $_GET['rolled_back'] ?? 0 ) );
			echo '<div class="notice notice-success"><p>' . esc_html( $rollbackLabel ) . '</p></div>';
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Source', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Supported fields', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Detected records', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Action', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		foreach ( $this->migration->sources() as $source ) {
			$count = $this->migration->count( $source );
			echo '<tr><td><strong>' . esc_html( $this->migration->label( $source ) ) . '</strong></td><td>' . esc_html( implode( ', ', $this->migration->fields( $source ) ) ) . '</td><td><strong>' . esc_html( (string) $count ) . '</strong>';
			if ( $count === 0 ) {
				echo '<br><small>' . esc_html__( 'No stored supported metadata was found. The source plugin may use generated templates instead of per-page values.', 'wwb-seo-master' ) . '</small>';
			}
			echo '</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_migrate"><input type="hidden" name="source" value="' . esc_attr( $source ) . '"><input type="hidden" name="offset" value="0">';
			wp_nonce_field( 'wwb_seo_migrate' );
			submit_button( __( 'Import detected metadata', 'wwb-seo-master' ), 'secondary', 'submit', false, $count === 0 ? array( 'disabled' => 'disabled' ) : array() );
			echo '</form></td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'Rollback imported values', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Rollback restores only pages changed by the importer. Content and settings outside WWB SEO fields are not affected.', 'wwb-seo-master' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_rollback">';
		wp_nonce_field( 'wwb_seo_rollback' );
		submit_button( __( 'Rollback imported WWB values', 'wwb-seo-master' ), 'delete', 'submit', false );
		echo '</form></div>';
	}

	public function addRedirect(): void {
		$this->authorize( 'wwb_seo_redirect' );
		$result = $this->redirects->add(
			sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ),
			esc_url_raw( wp_unslash( $_POST['to'] ?? '' ) ),
			absint( $_POST['code'] ?? 301 )
		);
		$url    = admin_url( 'admin.php?page=wwb-seo-v4-redirects' );
		if ( is_wp_error( $result ) ) {
			$url = add_query_arg( 'wwb_error', $result->get_error_message(), $url ); }
		wp_safe_redirect( $url );
		exit;
	}

	public function deleteRedirect(): void {
		$this->authorize( 'wwb_seo_delete_redirect' );
		$this->redirects->delete( sanitize_text_field( wp_unslash( $_GET['from'] ?? '' ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-v4-redirects' ) );
		exit;
	}

	public function migrate(): void {
		$this->authorize( 'wwb_seo_migrate' );
		$source = sanitize_key( wp_unslash( $_POST['source'] ?? '' ) );
		$offset = absint( $_POST['offset'] ?? 0 );
		$result = $this->migration->importBatch( $source, $offset, 100 );
		$url    = add_query_arg(
			array(
				'page'      => 'wwb-seo-v4-migration',
				'processed' => $result['processed'],
				'imported'  => $result['imported'],
			),
			admin_url( 'admin.php' )
		);
		if ( ! $result['done'] ) {
			$url = add_query_arg(
				array(
					'continue_source' => $source,
					'next_offset'     => $result['next'],
				),
				$url
			);}
		wp_safe_redirect( $url );
		exit;
	}

	public function rollback(): void {
		$this->authorize( 'wwb_seo_rollback' );
		$result = $this->migration->rollbackBatch( 0, 100 );
		$url    = add_query_arg(
			array(
				'page'              => 'wwb-seo-v4-migration',
				'rolled_back'       => $result['processed'],
				$result['done'] ? 'rollback_complete' : 'rollback_remaining' => 1,
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public function clearNotFound(): void {
		$this->authorize( 'wwb_seo_clear_404' );
		$this->monitor->clear();
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-v4-404' ) );
		exit;
	}

	public function export(): void {
		$this->authorize( 'wwb_seo_export' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wwb-seo-config.json"' );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download generated from sanitized plugin configuration.
		echo $this->transfer->export();
		exit;
	}

	public function import(): void {
		$this->authorize( 'wwb_seo_import' );
		if ( ! isset( $_FILES['wwb_import']['tmp_name'] ) || ! is_uploaded_file( $_FILES['wwb_import']['tmp_name'] ) ) {
			wp_die( esc_html__( 'Missing upload', 'wwb-seo-master' ), esc_html__( 'Import failed', 'wwb-seo-master' ), array( 'response' => 400 ) );}
		if ( (int) ( $_FILES['wwb_import']['size'] ?? 0 ) > 1048576 ) {
			wp_die( esc_html__( 'Import file is too large', 'wwb-seo-master' ), esc_html__( 'Import failed', 'wwb-seo-master' ), array( 'response' => 400 ) );}
		$json   = file_get_contents( $_FILES['wwb_import']['tmp_name'] );
		$result = $this->transfer->import( is_string( $json ) ? $json : '' );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), esc_html__( 'Import failed', 'wwb-seo-master' ), array( 'response' => 400 ) );}
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-v4' ) );
		exit;
	}

	private function authorize( string $nonce ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) ); }
		check_admin_referer( $nonce );
	}
}
