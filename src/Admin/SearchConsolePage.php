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

use WildWebBuilder\SEOMaster\Core\Capabilities;

// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Mutating handlers call authorize() or verify the OAuth state before input; remaining query arguments only display notices.
// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- OAuth secrets are unslashed, trimmed and encrypted; other inputs are explicitly sanitized and validated.

use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\SearchConsole;

final class SearchConsolePage {
	public function __construct( private SearchConsole $service, private Options $options ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Search Console', 'wwb-seo-master' ), __( 'Search Console', 'wwb-seo-master' ), Capabilities::MANAGE_SETTINGS, 'wwb-seo-v4-search-console', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( 'wwb-seo_page_wwb-seo-v4-search-console' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-search-console', plugins_url( 'assets/admin-search-console.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			return;}
		echo '<div class="wrap"><h1>' . esc_html__( 'Google Search Console', 'wwb-seo-master' ) . '</h1>';
		$this->notice();
		echo '<p>' . esc_html__( 'Read-only integration for clicks, impressions, CTR and average position. Data is cached locally for one hour.', 'wwb-seo-master' ) . '</p>';
		if ( $this->options->get( 'site_kit_mode', 0 ) ) {
			echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Site Kit companion mode is enabled.', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'Site Kit keeps its own Google authorization and basic reports. Only continue here if you need WWB-specific query opportunities and URL inspection.', 'wwb-seo-master' ) . '</p></div>';
		}
		if ( ! $this->options->enabled( 'search_console' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Enable the Search Console module under WWB SEO Settings before connecting.', 'wwb-seo-master' ) . '</p></div></div>';
			return;
		}
		$credentials = $this->service->credentials();
		echo '<h2>' . esc_html__( '1. Google OAuth credentials', 'wwb-seo-master' ) . '</h2>';
		echo '<p>' . esc_html__( 'Create an OAuth 2.0 Web application in Google Cloud, enable the Search Console API, and add this exact authorized redirect URI:', 'wwb-seo-master' ) . '</p>';
		echo '<p><code>' . esc_html( $this->service->redirectUri() ) . '</code></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_search_console_credentials">';
		wp_nonce_field( 'wwb_seo_search_console_credentials' );
		echo '<table class="form-table"><tbody><tr><th><label for="wwb-sc-client-id">' . esc_html__( 'Client ID', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" id="wwb-sc-client-id" name="client_id" value="' . esc_attr( $credentials['client_id'] ) . '" required></td></tr>';
		echo '<tr><th><label for="wwb-sc-client-secret">' . esc_html__( 'Client secret', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" type="password" id="wwb-sc-client-secret" name="client_secret" placeholder="' . esc_attr( $credentials['client_secret'] !== '' ? __( 'Saved — leave blank to keep it', 'wwb-seo-master' ) : '' ) . '" ' . ( $credentials['client_secret'] === '' ? 'required' : '' ) . '><p class="description">' . esc_html__( 'The secret and OAuth tokens are encrypted before storage using this WordPress installation’s authentication keys.', 'wwb-seo-master' ) . '</p></td></tr></tbody></table>';
		submit_button( __( 'Save OAuth credentials', 'wwb-seo-master' ), 'secondary' );
		echo '</form>';
		if ( ! $this->service->configured() ) {
			echo '</div>';
			return;}
		echo '<h2>' . esc_html__( '2. Connect account', 'wwb-seo-master' ) . '</h2>';
		if ( ! $this->service->connected() ) {
			$auth = $this->service->authorizationUrl();
			if ( is_wp_error( $auth ) ) {
				$this->error( $auth );
				echo '</div>';
				return;}
			echo '<p><a class="button button-primary" href="' . esc_url( $auth ) . '">' . esc_html__( 'Connect Google Search Console', 'wwb-seo-master' ) . '</a></p></div>';
			return;
		}
		echo '<p><span class="dashicons dashicons-yes-alt" style="color:#16833b"></span> ' . esc_html__( 'Google account connected with read-only access.', 'wwb-seo-master' ) . ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wwb_seo_search_console_disconnect' ), 'wwb_seo_search_console_disconnect' ) ) . '">' . esc_html__( 'Disconnect', 'wwb-seo-master' ) . '</a></p>';
		$sites = $this->service->sites();
		if ( is_wp_error( $sites ) ) {
			$this->error( $sites );
			echo '</div>';
			return;}
		echo '<h2>' . esc_html__( '3. Search Console property', 'wwb-seo-master' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_search_console_property">';
		wp_nonce_field( 'wwb_seo_search_console_property' );
		echo '<select name="property" required><option value="">' . esc_html__( 'Choose property', 'wwb-seo-master' ) . '</option>';
		foreach ( $sites as $site ) {
			echo '<option value="' . esc_attr( $site['siteUrl'] ) . '" ' . selected( $this->service->property(), $site['siteUrl'], false ) . '>' . esc_html( $site['siteUrl'] . ' — ' . $site['permissionLevel'] ) . '</option>';}
		echo '</select> ';
		submit_button( __( 'Save property', 'wwb-seo-master' ), 'secondary', 'submit', false );
		echo '</form>';
		if ( $this->service->property() === '' ) {
			echo '</div>';
			return;}
		$this->dashboard();
		echo '</div>';
	}

	public function saveCredentials(): void {
		$this->authorize( 'wwb_seo_search_console_credentials' );
		$saved = $this->service->saveCredentials(
			sanitize_text_field( wp_unslash( $_POST['client_id'] ?? '' ) ),
			(string) wp_unslash( $_POST['client_secret'] ?? '' )
		);
		if ( ! $saved ) {
			$this->redirect( __( 'OAuth credentials could not be encrypted. Check the values and OpenSSL support, then try again.', 'wwb-seo-master' ), true );}
		$this->redirect( __( 'OAuth credentials saved.', 'wwb-seo-master' ) );
	}

	public function callback(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		$state = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );
		if ( ! wp_verify_nonce( $state, 'wwb_seo_search_console_oauth' ) ) {
			wp_die( esc_html__( 'Invalid OAuth state. Please start the connection again.', 'wwb-seo-master' ), esc_html__( 'Connection failed', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		if ( isset( $_GET['error'] ) ) {
			$this->redirect( sanitize_text_field( wp_unslash( $_GET['error'] ) ), true );}
		$code = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
		if ( $code === '' ) {
			$this->redirect( __( 'Google did not return an authorization code.', 'wwb-seo-master' ), true );}
		$result = $this->service->exchangeCode( $code );
		if ( is_wp_error( $result ) ) {
			$this->redirect( $result->get_error_message(), true );}
		$this->redirect( __( 'Google Search Console connected.', 'wwb-seo-master' ) );
	}

	public function saveProperty(): void {
		$this->authorize( 'wwb_seo_search_console_property' );
		$result = $this->service->setProperty( sanitize_text_field( wp_unslash( $_POST['property'] ?? '' ) ) );
		if ( is_wp_error( $result ) ) {
			$this->redirect( $result->get_error_message(), true );}
		$this->redirect( __( 'Search Console property saved.', 'wwb-seo-master' ) );
	}

	public function disconnect(): void {
		$this->authorize( 'wwb_seo_search_console_disconnect' );
		$this->service->disconnect();
		$this->redirect( __( 'Google Search Console disconnected and stored tokens removed.', 'wwb-seo-master' ) );
	}

	public function refresh(): void {
		$this->authorize( 'wwb_seo_search_console_refresh' );
		$this->service->clearCache();
		$tracker = $this->service->keywordTracker( 28, 250 );
		if ( is_wp_error( $tracker ) ) {
			$this->redirect( $tracker->get_error_message(), true );
		}
		$this->service->captureRankSnapshot( $tracker );
		$this->redirect( __( 'Fresh Search Console data loaded and a local tracker snapshot saved.', 'wwb-seo-master' ) );
	}

	public function inspect(): void {
		$this->authorize( 'wwb_seo_search_console_inspect' );
		$result = $this->service->inspect( esc_url_raw( wp_unslash( $_POST['inspection_url'] ?? '' ) ) );
		if ( is_wp_error( $result ) ) {
			$this->redirect( $result->get_error_message(), true );}
		set_transient( 'wwb_seo_sc_last_inspection_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-v4-search-console&wwb_sc_inspection=1' ) );
		exit;
	}

	private function dashboard(): void {
		$comparison    = $this->service->comparison( 28 );
		$queries       = $this->service->analytics( 'query', 28, 10 );
		$pages         = $this->service->analytics( 'page', 28, 10 );
		$opportunities = $this->service->opportunities( 28, 10 );
		$decay         = $this->service->contentDecay( 28, 10 );
		$cannibal      = $this->service->cannibalization( 28, 10 );
		$tracker       = $this->service->keywordTracker( 28, 250 );
		$discovery     = $this->service->discoveryReports( 28 );
		if ( is_wp_error( $comparison ) ) {
			$this->error( $comparison );
			return;}
		if ( is_wp_error( $queries ) ) {
			$this->error( $queries );
			return;}
		if ( is_wp_error( $pages ) ) {
			$this->error( $pages );
			return;}
		if ( is_wp_error( $opportunities ) ) {
			$this->error( $opportunities );
			return;}
		$totals   = $comparison['current'];
		$previous = $comparison['previous'];
		echo '<hr><div style="display:flex;justify-content:space-between;align-items:center"><h2>' . esc_html__( 'Performance — last 28 finalized days', 'wwb-seo-master' ) . '</h2><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wwb_seo_search_console_refresh' ), 'wwb_seo_search_console_refresh' ) ) . '">' . esc_html__( 'Refresh data', 'wwb-seo-master' ) . '</a></div>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;max-width:900px">';
		$cards = array(
			__( 'Clicks', 'wwb-seo-master' )           => array( number_format_i18n( $totals['clicks'], 0 ), $this->delta( $totals['clicks'], $previous['clicks'] ) ),
			__( 'Impressions', 'wwb-seo-master' )      => array( number_format_i18n( $totals['impressions'], 0 ), $this->delta( $totals['impressions'], $previous['impressions'] ) ),
			__( 'CTR', 'wwb-seo-master' )              => array( number_format_i18n( $totals['ctr'] * 100, 1 ) . '%', $this->delta( $totals['ctr'], $previous['ctr'] ) ),
			__( 'Average position', 'wwb-seo-master' ) => array( number_format_i18n( $totals['position'], 1 ), $this->delta( $previous['position'], $totals['position'] ) ),
		);
		foreach ( $cards as $label => $value ) {
			echo '<div class="postbox" style="padding:16px"><small>' . esc_html( $label ) . '</small><strong style="display:block;font-size:24px;margin-top:6px">' . esc_html( $value[0] ) . '</strong><span style="color:' . esc_attr( str_starts_with( $value[1], '+' ) ? '#16833b' : '#646970' ) . '">' . esc_html( $value[1] ) . ' ' . esc_html__( 'vs previous period', 'wwb-seo-master' ) . '</span></div>';}
		echo '</div>';
		if ( ! is_wp_error( $discovery ) ) { $this->discoveryReports( $discovery ); }
		$this->opportunityTable( $opportunities );
		if ( ! is_wp_error( $tracker ) ) { $this->rankTracker( $tracker ); }
		if ( ! is_wp_error( $decay ) ) { $this->decayTable( $decay ); }
		if ( ! is_wp_error( $cannibal ) ) { $this->cannibalizationTable( $cannibal ); }
		$this->table( __( 'Top search queries', 'wwb-seo-master' ), $queries );
		$this->table( __( 'Top pages', 'wwb-seo-master' ), $pages );
		echo '<p class="description">' . esc_html__( 'Search Console reports top rows and may omit anonymized or low-volume data. Finalized data is requested through two days ago.', 'wwb-seo-master' ) . '</p>';
		echo '<hr><h2>' . esc_html__( 'URL inspection', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Check the version of a URL currently known to Google. This is not a live crawl.', 'wwb-seo-master' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_search_console_inspect">';
		wp_nonce_field( 'wwb_seo_search_console_inspect' );
		echo '<input class="regular-text" type="url" name="inspection_url" value="' . esc_attr( home_url( '/' ) ) . '" required> ';
		submit_button( __( 'Inspect URL', 'wwb-seo-master' ), 'secondary', 'submit', false );
		echo '</form>';
		if ( isset( $_GET['wwb_sc_inspection'] ) ) {
			$inspection = get_transient( 'wwb_seo_sc_last_inspection_' . get_current_user_id() );
			if ( is_array( $inspection ) ) {
				$this->inspectionResult( $inspection );}
		}
	}

	private function discoveryReports( array $reports ): void {
		$branded    = wp_parse_args( (array) ( $reports['branded'] ?? array() ), array( 'status' => 'unavailable', 'rows' => array(), 'totals' => array(), 'message' => '' ) );
		$multimodal = wp_parse_args( (array) ( $reports['multimodal'] ?? array() ), array( 'status' => 'unavailable', 'rows' => array(), 'totals' => array(), 'message' => '' ) );
		echo '<section class="wwb-sc-discovery"><div class="wwb-sc-section-head"><div><span class="wwb-sc-eyebrow">' . esc_html__( 'NEW GOOGLE EVIDENCE', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'How people discover this website', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Use first-party Search Console data to separate brand demand from other discovery and to understand visibility from visual search.', 'wwb-seo-master' ) . '</p></div><span class="wwb-sc-period">' . esc_html( (string) ( $reports['period_start'] ?? '' ) ) . ' – ' . esc_html( (string) ( $reports['period_end'] ?? '' ) ) . '</span></div><div class="wwb-sc-discovery-grid">';
		$this->brandedReport( $branded );
		$this->multimodalReport( $multimodal );
		echo '</div><p class="description">' . esc_html__( 'Google provides branded classification only for eligible top-level properties with sufficient query and impression volume. Missing rows mean unavailable—not zero traffic.', 'wwb-seo-master' ) . '</p></section>';
	}

	private function brandedReport( array $report ): void {
		echo '<article class="wwb-sc-discovery-card"><div class="wwb-sc-card-title"><span class="dashicons dashicons-megaphone" aria-hidden="true"></span><div><h3>' . esc_html__( 'Branded and non-branded search', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'See whether people already know the brand or discover the site through broader searches.', 'wwb-seo-master' ) . '</p></div></div>';
		if ( 'available' !== $report['status'] ) {
			$this->unavailableReport( __( 'Not available for this property', 'wwb-seo-master' ), __( 'Google did not return branded-classification rows for this property and period. This does not mean branded traffic is zero.', 'wwb-seo-master' ), (string) $report['message'] );
			echo '</article>';
			return;
		}
		$labels = array( 'BRANDED' => __( 'Branded', 'wwb-seo-master' ), 'NON_BRANDED' => __( 'Non-branded', 'wwb-seo-master' ) );
		echo '<div class="wwb-sc-split">';
		foreach ( (array) $report['rows'] as $row ) {
			$key = strtoupper( sanitize_key( (string) ( $row['key'] ?? '' ) ) );
			$key = 'NON_BRANDED' === $key ? $key : ( 'BRANDED' === $key ? $key : '' );
			if ( '' === $key ) { continue; }
			echo '<div><span>' . esc_html( $labels[ $key ] ) . '</span><strong>' . esc_html( number_format_i18n( (float) ( $row['clicks'] ?? 0 ), 0 ) ) . '</strong><small>' . esc_html__( 'clicks', 'wwb-seo-master' ) . ' · ' . esc_html( number_format_i18n( (float) ( $row['impressions'] ?? 0 ), 0 ) ) . ' ' . esc_html__( 'impressions', 'wwb-seo-master' ) . '</small></div>';
		}
		echo '</div></article>';
	}

	private function multimodalReport( array $report ): void {
		echo '<article class="wwb-sc-discovery-card"><div class="wwb-sc-card-title"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><div><h3>' . esc_html__( 'Visual and multimodal search', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Google Lens, Circle to Search and image-upload searches reported by Google.', 'wwb-seo-master' ) . '</p></div></div>';
		if ( 'available' !== $report['status'] ) {
			$this->unavailableReport( __( 'No multimodal data available', 'wwb-seo-master' ), __( 'Google did not return multimodal rows for this property and period. WWB does not estimate or invent visibility.', 'wwb-seo-master' ), (string) $report['message'] );
			echo '</article>';
			return;
		}
		$totals = wp_parse_args( (array) $report['totals'], array( 'clicks' => 0, 'impressions' => 0, 'ctr' => 0 ) );
		echo '<div class="wwb-sc-multimodal-total"><div><strong>' . esc_html( number_format_i18n( (float) $totals['clicks'], 0 ) ) . '</strong><span>' . esc_html__( 'clicks', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( number_format_i18n( (float) $totals['impressions'], 0 ) ) . '</strong><span>' . esc_html__( 'impressions', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( number_format_i18n( (float) $totals['ctr'] * 100, 1 ) . '%' ) . '</strong><span>' . esc_html__( 'CTR', 'wwb-seo-master' ) . '</span></div></div>';
		$rows = array_slice( (array) $report['rows'], 0, 3 );
		if ( $rows !== array() ) {
			echo '<ol class="wwb-sc-visual-pages">';
			foreach ( $rows as $row ) {
				echo '<li><a href="' . esc_url( (string) ( $row['key'] ?? '' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( preg_replace( '#^https?://#', '', (string) ( $row['key'] ?? '' ) ), 48, '…' ) ) . '</a><span>' . esc_html( number_format_i18n( (float) ( $row['clicks'] ?? 0 ), 0 ) ) . ' ' . esc_html__( 'clicks', 'wwb-seo-master' ) . '</span></li>';
			}
			echo '</ol>';
		}
		echo '</article>';
	}

	private function unavailableReport( string $title, string $description, string $technicalMessage = '' ): void {
		echo '<div class="wwb-sc-unavailable"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><div><strong>' . esc_html( $title ) . '</strong><p>' . esc_html( $description ) . '</p>';
		if ( '' !== $technicalMessage ) { echo '<details><summary>' . esc_html__( 'Technical details', 'wwb-seo-master' ) . '</summary><code>' . esc_html( $technicalMessage ) . '</code></details>'; }
		echo '</div></div>';
	}

	private function rankTracker( array $tracker ): void {
		$rows = is_array( $tracker['rows'] ?? null ) ? $tracker['rows'] : array();
		$summary = wp_parse_args( (array) ( $tracker['summary'] ?? array() ), array( 'tracked' => 0, 'gained' => 0, 'lost' => 0, 'new' => 0 ) );
		$status = sanitize_key( wp_unslash( $_GET['rank_status'] ?? 'all' ) );
		if ( ! in_array( $status, array( 'all', 'gained', 'lost', 'new', 'steady' ), true ) ) { $status = 'all'; }
		$search = sanitize_text_field( wp_unslash( $_GET['rank_search'] ?? '' ) );
		$filtered = array_values( array_filter( $rows, static function ( $row ) use ( $status, $search ) {
			$statusMatch = 'all' === $status || $status === ( $row['status'] ?? '' );
			$searchMatch = '' === $search || false !== stripos( (string) ( $row['query'] ?? '' ), $search ) || false !== stripos( (string) ( $row['page'] ?? '' ), $search );
			return $statusMatch && $searchMatch;
		} ) );

		echo '<section class="wwb-sc-tracker"><div class="wwb-sc-section-head"><div><span class="wwb-sc-eyebrow">' . esc_html__( 'FIRST-PARTY SEARCH DATA', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Rank & Keyword Tracker', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'See which queries gained or lost visibility and which landing page Google chose. The comparison uses two equal, finalized 28-day periods.', 'wwb-seo-master' ) . '</p></div><div class="wwb-sc-history"><strong>' . esc_html( number_format_i18n( $this->service->rankHistoryCount() ) ) . '</strong><span>' . esc_html__( 'local snapshots', 'wwb-seo-master' ) . '</span></div></div>';
		echo '<div class="wwb-sc-tracker-cards">';
		foreach ( array(
			array( 'tracked', __( 'Tracked queries', 'wwb-seo-master' ), 'neutral' ),
			array( 'gained', __( 'Position gains', 'wwb-seo-master' ), 'positive' ),
			array( 'lost', __( 'Needs attention', 'wwb-seo-master' ), 'negative' ),
			array( 'new', __( 'New queries', 'wwb-seo-master' ), 'new' ),
		) as $card ) {
			echo '<div class="wwb-sc-stat wwb-sc-stat--' . esc_attr( $card[2] ) . '"><strong>' . esc_html( number_format_i18n( (int) $summary[ $card[0] ] ) ) . '</strong><span>' . esc_html( $card[1] ) . '</span></div>';
		}
		echo '</div>';
		echo '<form class="wwb-sc-filters" method="get"><input type="hidden" name="page" value="wwb-seo-v4-search-console"><label><span class="screen-reader-text">' . esc_html__( 'Filter status', 'wwb-seo-master' ) . '</span><select name="rank_status">';
		foreach ( array( 'all' => __( 'All movements', 'wwb-seo-master' ), 'gained' => __( 'Gains', 'wwb-seo-master' ), 'lost' => __( 'Losses', 'wwb-seo-master' ), 'new' => __( 'New', 'wwb-seo-master' ), 'steady' => __( 'Stable', 'wwb-seo-master' ) ) as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '" ' . selected( $status, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label><label class="wwb-sc-search"><span class="screen-reader-text">' . esc_html__( 'Search queries or pages', 'wwb-seo-master' ) . '</span><input type="search" name="rank_search" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search query or page…', 'wwb-seo-master' ) . '"></label><button class="button">' . esc_html__( 'Filter', 'wwb-seo-master' ) . '</button></form>';
		echo '<div class="wwb-sc-table-wrap"><table class="widefat wwb-sc-rank-table"><thead><tr><th>' . esc_html__( 'Query', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Landing page', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Position', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Movement', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Clicks', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Impressions', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'CTR', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		if ( array() === $filtered ) {
			echo '<tr><td colspan="7" class="wwb-sc-empty"><strong>' . esc_html__( 'No matching query movements yet.', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'Try another filter, or refresh after Search Console has collected more data.', 'wwb-seo-master' ) . '</span></td></tr>';
		}
		foreach ( array_slice( $filtered, 0, 100 ) as $row ) {
			$change = (float) $row['position_change'];
			$changeText = 'new' === $row['status'] ? __( 'New', 'wwb-seo-master' ) : ( abs( $change ) < 0.05 ? '—' : ( $change > 0 ? '+' : '' ) . number_format_i18n( $change, 1 ) );
			$page = (string) $row['page'];
			$statusLabels = array( 'gained' => __( 'Gained', 'wwb-seo-master' ), 'lost' => __( 'Lost', 'wwb-seo-master' ), 'new' => __( 'New', 'wwb-seo-master' ), 'steady' => __( 'Stable', 'wwb-seo-master' ) );
			$previousText = '';
			if ( $row['previous_position'] > 0 ) {
				/* translators: %s: previous average Google Search Console position. */
				$previousText = sprintf( __( 'was %s', 'wwb-seo-master' ), number_format_i18n( $row['previous_position'], 1 ) );
			}
			echo '<tr><td><strong>' . esc_html( $row['query'] ) . '</strong><span class="wwb-sc-badge wwb-sc-badge--' . esc_attr( $row['status'] ) . '">' . esc_html( $statusLabels[ $row['status'] ] ?? $row['status'] ) . '</span></td><td>';
			if ( '' !== $page ) { echo '<a href="' . esc_url( $page ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( preg_replace( '#^https?://#', '', $page ), 52, '…' ) ) . '</a>'; } else { echo '—'; }
			if ( ! empty( $row['page_changed'] ) ) { echo '<span class="wwb-sc-page-change">' . esc_html__( 'Landing page changed', 'wwb-seo-master' ) . '</span>'; }
			echo '</td><td><strong>' . esc_html( $row['position'] > 0 ? number_format_i18n( $row['position'], 1 ) : '—' ) . '</strong><small>' . esc_html( $previousText ) . '</small></td><td><span class="wwb-sc-movement wwb-sc-movement--' . esc_attr( $row['status'] ) . '">' . esc_html( $changeText ) . '</span></td><td>' . esc_html( number_format_i18n( $row['clicks'], 0 ) ) . '<small>' . esc_html( $this->signedNumber( $row['clicks'] - $row['previous_clicks'] ) ) . '</small></td><td>' . esc_html( number_format_i18n( $row['impressions'], 0 ) ) . '</td><td>' . esc_html( number_format_i18n( $row['ctr'] * 100, 1 ) . '%' ) . '</td></tr>';
		}
		echo '</tbody></table></div><p class="description">' . esc_html__( 'Positions are Search Console averages, not live rank checks. Up to 26 bounded snapshots are stored locally and removed when you disconnect.', 'wwb-seo-master' ) . '</p></section>';
	}

	private function signedNumber( float $value ): string {
		if ( abs( $value ) < 0.05 ) { return '0'; }
		return ( $value > 0 ? '+' : '' ) . number_format_i18n( $value, 0 );
	}

	private function inspectionResult( array $result ): void {
		echo '<div class="postbox" style="max-width:900px;margin-top:16px;padding:16px"><h3 style="margin-top:0">' . esc_html( $result['coverageState'] !== '' ? $result['coverageState'] : $result['verdict'] ) . '</h3><table class="widefat striped"><tbody>';
		$rows = array(
			__( 'Verdict', 'wwb-seo-master' )            => $result['verdict'],
			__( 'Robots.txt', 'wwb-seo-master' )         => $result['robotsTxtState'],
			__( 'Indexing', 'wwb-seo-master' )           => $result['indexingState'],
			__( 'Page fetch', 'wwb-seo-master' )         => $result['pageFetchState'],
			__( 'Last crawl', 'wwb-seo-master' )         => $result['lastCrawlTime'],
			__( 'Google canonical', 'wwb-seo-master' )   => $result['googleCanonical'],
			__( 'Declared canonical', 'wwb-seo-master' ) => $result['userCanonical'],
		);
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:180px">' . esc_html( $label ) . '</th><td>' . esc_html( $value !== '' ? $value : '—' ) . '</td></tr>';}
		echo '</tbody></table></div>';
	}

	private function table( string $title, array $rows ): void {
		echo '<h2>' . esc_html( $title ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Value', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Clicks', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Impressions', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'CTR', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Position', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		if ( $rows === array() ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No data returned for this period.', 'wwb-seo-master' ) . '</td></tr>';}
		foreach ( $rows as $row ) {
			echo '<tr><td>' . esc_html( $row['key'] ) . '</td><td>' . esc_html( number_format_i18n( $row['clicks'], 0 ) ) . '</td><td>' . esc_html( number_format_i18n( $row['impressions'], 0 ) ) . '</td><td>' . esc_html( number_format_i18n( $row['ctr'] * 100, 1 ) . '%' ) . '</td><td>' . esc_html( number_format_i18n( $row['position'], 1 ) ) . '</td></tr>';}
		echo '</tbody></table>';
	}

	private function opportunityTable( array $rows ): void {
		echo '<h2>' . esc_html__( 'Best SEO opportunities', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'These queries are already visible and may be closer to an achievable improvement. Recommendations are guidance, not ranking guarantees.', 'wwb-seo-master' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Query', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Impressions', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'CTR', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Position', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'How to improve', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		if ( $rows === array() ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No strong opportunities were identified in the available top-query data.', 'wwb-seo-master' ) . '</td></tr>';}
		foreach ( $rows as $row ) {
			echo '<tr><td><strong>' . esc_html( $row['key'] ) . '</strong></td><td>' . esc_html( number_format_i18n( $row['impressions'], 0 ) ) . '</td><td>' . esc_html( number_format_i18n( $row['ctr'] * 100, 1 ) . '%' ) . '</td><td>' . esc_html( number_format_i18n( $row['position'], 1 ) ) . '</td><td>' . esc_html( $row['recommendation'] ) . '</td></tr>';}
		echo '</tbody></table>';
	}

	private function decayTable( array $rows ): void {
		echo '<h2>' . esc_html__( 'Content losing momentum', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Pages with at least a 30% click decline compared with the previous equivalent period. Seasonal changes may be normal, so review before editing.', 'wwb-seo-master' ) . '</p><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Page', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Previous clicks', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Current clicks', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Change', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Action', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		if ( $rows === array() ) { echo '<tr><td colspan="5">' . esc_html__( 'No meaningful content decline was found in the available data.', 'wwb-seo-master' ) . '</td></tr>'; }
		foreach ( $rows as $row ) {
			$postId = url_to_postid( $row['key'] );
			$edit = $postId ? get_edit_post_link( $postId, 'raw' ) : '';
			echo '<tr><td><a href="' . esc_url( $row['key'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( $row['key'], 70, '…' ) ) . '</a></td><td>' . esc_html( number_format_i18n( $row['previous_clicks'], 0 ) ) . '</td><td>' . esc_html( number_format_i18n( $row['clicks'], 0 ) ) . '</td><td><strong style="color:#b32d2e">−' . esc_html( number_format_i18n( $row['drop'] * 100, 0 ) ) . '%</strong></td><td>' . ( $edit ? '<a class="button button-small" href="' . esc_url( $edit ) . '">' . esc_html__( 'Review page', 'wwb-seo-master' ) . '</a>' : '—' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private function cannibalizationTable( array $rows ): void {
		echo '<h2>' . esc_html__( 'Possible search overlap', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'More than one page appeared for the same query. This can be intentional; review whether the pages serve distinct search intents.', 'wwb-seo-master' ) . '</p><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Query', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Pages receiving impressions', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Total impressions', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		if ( $rows === array() ) { echo '<tr><td colspan="3">' . esc_html__( 'No strong overlap was found in the available top-query data.', 'wwb-seo-master' ) . '</td></tr>'; }
		foreach ( $rows as $row ) {
			echo '<tr><td><strong>' . esc_html( $row['query'] ) . '</strong></td><td><ol class="wwb-sc-overlap">';
			foreach ( $row['pages'] as $url => $impressions ) { echo '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( $url, 60, '…' ) ) . '</a> <small>(' . esc_html( number_format_i18n( $impressions, 0 ) ) . ')</small></li>'; }
			echo '</ol></td><td>' . esc_html( number_format_i18n( $row['impressions'], 0 ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private function delta( float $current, float $previous ): string {
		if ( abs( $previous ) < 0.00001 ) {
			return $current > 0 ? '+100%' : '0%';}
		$change = ( ( $current - $previous ) / abs( $previous ) ) * 100;
		return ( $change > 0 ? '+' : '' ) . number_format_i18n( $change, 1 ) . '%';
	}

	private function authorize( string $nonce ): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		check_admin_referer( $nonce );
	}

	private function redirect( string $message, bool $error = false ): void {
		$key = $error ? 'wwb_sc_error' : 'wwb_sc_notice';
		wp_safe_redirect( add_query_arg( array( $key => $message ), admin_url( 'admin.php?page=wwb-seo-v4-search-console' ) ) );
		exit;
	}

	private function notice(): void {
		if ( isset( $_GET['wwb_sc_notice'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['wwb_sc_notice'] ) ) ) . '</p></div>';}
		if ( isset( $_GET['wwb_sc_error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['wwb_sc_error'] ) ) ) . '</p></div>';}
	}

	private function error( \WP_Error $error ): void {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $error->get_error_message() ) . '</p></div>';
	}
}
