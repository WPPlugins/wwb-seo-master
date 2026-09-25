<?php
/** Cannibalization Center admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Mutating handlers call authorize(), which verifies capability and nonce before reading form data.

use WildWebBuilder\SEOMaster\Analysis\CannibalizationCenter;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class CannibalizationPage {
	public function __construct( private CannibalizationCenter $center ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Cannibalization Center', 'wwb-seo-master' ), __( 'Cannibalization', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-cannibalization', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-cannibalization' ) { wp_enqueue_style( 'wwb-seo-cannibalization', plugins_url( 'assets/admin-cannibalization.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION ); }
	}

	public function refresh(): void {
		$this->authorize( 'wwb_seo_refresh_cannibalization' );
		$this->center->refresh();
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-cannibalization', 'refreshed' => 1 ), admin_url( 'admin.php' ) ) ); exit;
	}

	public function update(): void {
		$this->authorize( 'wwb_seo_update_cannibalization' );
		$id = isset( $_POST['case_id'] ) ? sanitize_key( wp_unslash( $_POST['case_id'] ) ) : '';
		$status = isset( $_POST['case_status'] ) ? sanitize_key( wp_unslash( $_POST['case_status'] ) ) : 'open';
		$preferred = isset( $_POST['preferred_url'] ) ? esc_url_raw( wp_unslash( $_POST['preferred_url'] ) ) : '';
		$this->center->update( $id, $status, $preferred );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-cannibalization', 'updated' => 1 ), admin_url( 'admin.php' ) ) ); exit;
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		$filter = isset( $_GET['case_status'] ) ? sanitize_key( wp_unslash( $_GET['case_status'] ) ) : 'open'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		if ( ! in_array( $filter, array( 'open', 'monitoring', 'resolved', 'ignored', 'all' ), true ) ) { $filter = 'open'; }
		$cases = $this->center->cases();
		$report = $this->center->report();
		$counts = array_fill_keys( array( 'open', 'monitoring', 'resolved', 'ignored' ), 0 );
		foreach ( $cases as $case ) { ++$counts[ $case['status'] ]; }
		$visible = $filter === 'all' ? $cases : array_values( array_filter( $cases, static fn( $case ) => $case['status'] === $filter ) );

		echo '<div class="wrap wwb-cannibalization"><div class="wwb-cannibal-hero"><div><span>WWB SEO MASTER</span><h1>' . esc_html__( 'Cannibalization Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Find pages that may compete for the same query, compare their signals and choose a clear primary page without making automatic changes.', 'wwb-seo-master' ) . '</p></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_refresh_cannibalization">';
		wp_nonce_field( 'wwb_seo_refresh_cannibalization' );
		echo '<button class="button button-primary">' . esc_html__( 'Run analysis', 'wwb-seo-master' ) . '</button></form></div>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Important:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'Two pages ranking for one query can be healthy when they satisfy different search intents. Treat each result as a review case, not an automatic error.', 'wwb-seo-master' ) . '</p></div>';
		if ( ! empty( $report['error'] ) ) { echo '<div class="notice notice-warning inline"><p>' . esc_html( $report['error'] ) . '</p></div>'; }
		if ( empty( $report['generated'] ) ) { echo '<div class="wwb-cannibal-empty"><span class="dashicons dashicons-randomize"></span><h2>' . esc_html__( 'Run your first analysis', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'WWB can compare duplicate focus phrases locally. Connect Search Console for evidence from real queries and impressions.', 'wwb-seo-master' ) . '</p></div></div>'; return; }
		echo '<div class="wwb-cannibal-stats">'; $this->stat( __( 'Open reviews', 'wwb-seo-master' ), $counts['open'] ); $this->stat( __( 'Monitoring', 'wwb-seo-master' ), $counts['monitoring'] ); $this->stat( __( 'Resolved', 'wwb-seo-master' ), $counts['resolved'] ); $this->stat( __( 'Total cases', 'wwb-seo-master' ), count( $cases ) ); echo '</div>';
		echo '<nav class="wwb-cannibal-filters">';
		foreach ( array( 'open' => __( 'Open', 'wwb-seo-master' ), 'monitoring' => __( 'Monitoring', 'wwb-seo-master' ), 'resolved' => __( 'Resolved', 'wwb-seo-master' ), 'ignored' => __( 'Ignored', 'wwb-seo-master' ), 'all' => __( 'All', 'wwb-seo-master' ) ) as $key => $label ) { echo '<a class="' . esc_attr( $filter === $key ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'wwb-seo-cannibalization', 'case_status' => $key ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $label ) . '</a>'; }
		echo '</nav><div class="wwb-cannibal-list">';
		if ( $visible === array() ) { echo '<div class="wwb-cannibal-empty"><h2>' . esc_html__( 'No cases in this view', 'wwb-seo-master' ) . '</h2></div>'; }
		foreach ( $visible as $case ) { $this->card( $case ); }
		echo '</div></div>';
	}

	private function card( array $case ): void {
		$riskLabels = array( 'high' => __( 'High overlap', 'wwb-seo-master' ), 'medium' => __( 'Review', 'wwb-seo-master' ), 'review' => __( 'Local warning', 'wwb-seo-master' ) );
		$score = min( 100, max( 0, (int) ( $case['opportunity_score'] ?? $case['score'] ?? 0 ) ) );
		$decision = is_array( $case['decision'] ?? null ) ? $case['decision'] : array();
		echo '<article class="wwb-cannibal-card risk-' . esc_attr( $case['risk'] ) . '"><header><div><span class="risk">' . esc_html( $riskLabels[ $case['risk']] ?? __( 'Review', 'wwb-seo-master' ) ) . '</span><span class="source">' . esc_html( $case['source'] === 'search-console' ? __( 'Search Console evidence', 'wwb-seo-master' ) : __( 'Duplicate focus phrase', 'wwb-seo-master' ) ) . '</span><h2>“' . esc_html( $case['query'] ) . '”</h2><p>' . esc_html( $case['reason'] ) . '</p></div><div class="wwb-cannibal-metrics"><div class="opportunity"><strong>' . esc_html( (string) $score ) . '</strong><small>' . esc_html__( 'Opportunity score', 'wwb-seo-master' ) . '</small><i><b style="width:' . esc_attr( (string) $score ) . '%"></b></i></div><div class="impressions"><strong>' . esc_html( number_format_i18n( $case['impressions'], 0 ) ) . '</strong><small>' . esc_html__( 'impressions', 'wwb-seo-master' ) . '</small></div></div></header>';
		if ( $decision !== array() ) {
			echo '<section class="wwb-decision"><div class="wwb-decision-icon"><span class="dashicons dashicons-lightbulb"></span></div><div><span>' . esc_html__( 'Decision Assistant recommends', 'wwb-seo-master' ) . '</span><h3>' . esc_html( (string) ( $decision['label'] ?? '' ) ) . '</h3><p>' . esc_html( (string) ( $decision['why'] ?? '' ) ) . '</p><ol>';
			foreach ( is_array( $decision['steps'] ?? null ) ? $decision['steps'] : array() as $step ) { echo '<li>' . esc_html( (string) $step ) . '</li>'; }
			echo '</ol></div></section>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_update_cannibalization"><input type="hidden" name="case_id" value="' . esc_attr( $case['id'] ) . '">'; wp_nonce_field( 'wwb_seo_update_cannibalization' );
		echo '<div class="wwb-cannibal-pages"><div class="page-row page-head"><span>' . esc_html__( 'Primary', 'wwb-seo-master' ) . '</span><span>' . esc_html__( 'Page', 'wwb-seo-master' ) . '</span><span>' . esc_html__( 'Visibility', 'wwb-seo-master' ) . '</span><span></span></div>';
		foreach ( $case['pages'] as $page ) {
			$share = $case['impressions'] > 0 ? (float) $page['impressions'] / (float) $case['impressions'] * 100 : 0;
			echo '<label class="page-row"><span><input type="radio" name="preferred_url" value="' . esc_attr( $page['url'] ) . '" ' . checked( $case['preferred_url'], $page['url'], false ) . '></span><span><strong>' . esc_html( $page['title'] ) . '</strong><small>' . esc_html( $page['url'] ) . '</small>' . ( $page['important'] ? '<em>' . esc_html__( 'Important content', 'wwb-seo-master' ) . '</em>' : '' ) . '</span><span><strong>' . esc_html( number_format_i18n( $page['impressions'], 0 ) ) . '</strong><small>' . esc_html( number_format_i18n( $share, 1 ) ) . '%</small></span><span>' . ( $page['post_id'] > 0 ? '<a class="button button-small" href="' . esc_url( get_edit_post_link( $page['post_id'], 'raw' ) ) . '">' . esc_html__( 'Edit', 'wwb-seo-master' ) . '</a>' : '<a class="button button-small" href="' . esc_url( $page['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'wwb-seo-master' ) . '</a>' ) . '</span></label>';
		}
		echo '</div><div class="wwb-cannibal-actions"><select name="case_status"><option value="open" ' . selected( $case['status'], 'open', false ) . '>' . esc_html__( 'Needs review', 'wwb-seo-master' ) . '</option><option value="monitoring" ' . selected( $case['status'], 'monitoring', false ) . '>' . esc_html__( 'Monitor', 'wwb-seo-master' ) . '</option><option value="resolved" ' . selected( $case['status'], 'resolved', false ) . '>' . esc_html__( 'Resolved', 'wwb-seo-master' ) . '</option><option value="ignored" ' . selected( $case['status'], 'ignored', false ) . '>' . esc_html__( 'Different intent / ignore', 'wwb-seo-master' ) . '</option></select><button class="button button-primary">' . esc_html__( 'Save decision', 'wwb-seo-master' ) . '</button><span>' . esc_html__( 'Choosing a primary page records your plan only. WWB will not redirect, delete or change canonical tags automatically.', 'wwb-seo-master' ) . '</span></div></form></article>';
	}

	private function stat( string $label, int $value ): void { echo '<div><strong>' . esc_html( (string) $value ) . '</strong><span>' . esc_html( $label ) . '</span></div>'; }
	private function authorize( string $nonce ): void { if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } check_admin_referer( $nonce ); }
}
