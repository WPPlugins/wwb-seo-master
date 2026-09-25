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
		$this->redirect( __( 'Search Console cache cleared.', 'wwb-seo-master' ) );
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
		$this->opportunityTable( $opportunities );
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
