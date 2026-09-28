<?php
/** Growth Center admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Analysis\GrowthCenter;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class GrowthCenterPage {
	public function __construct( private GrowthCenter $center ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Content Refresh Center', 'wwb-seo-master' ), __( 'Content Refresh', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-growth', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-growth' ) {
			wp_enqueue_style( 'wwb-seo-growth', plugins_url( 'assets/admin-growth.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
			wp_enqueue_style( 'wwb-seo-refresh', plugins_url( 'assets/admin-refresh.css', WWBSEOMA_FILE ), array( 'wwb-seo-growth' ), WWBSEOMA_VERSION );
		}
	}

	public function refresh(): void {
		$this->authorize( 'wwb_seo_refresh_growth' );
		$this->center->refresh();
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-growth', 'refreshed' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function rollback(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wwb_seo_growth_rollback' );
		$postId   = absint( $_POST['post_id'] ?? 0 );
		$revision = isset( $_POST['revision_id'] ) ? sanitize_text_field( wp_unslash( $_POST['revision_id'] ) ) : '';
		$result   = $this->center->rollback( $postId, $revision );
		$args     = array( 'page' => 'wwb-seo-growth', is_wp_error( $result ) ? 'rollback_error' : 'rolled_back' => 1 );
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	public function updateWorkflow(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wwb_seo_refresh_workflow' );
		$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ), array( 'http', 'https' ) ) : '';
		$status   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'open';
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$updated  = $this->center->updateWorkflow( $url, $status, $decision );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-growth', $updated ? 'workflow_updated' : 'workflow_error' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$report      = $this->center->report();
		$experiments = $report['experiments'];
		$filter      = isset( $_GET['refresh_status'] ) ? sanitize_key( wp_unslash( $_GET['refresh_status'] ) ) : 'active'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$decay       = array_values( array_filter( $report['decay'], static function ( $item ) use ( $filter ) {
			$status = (string) ( $item['status'] ?? 'open' );
			return $filter === 'all' || ( $filter === 'active' && in_array( $status, array( 'open', 'planned', 'in_progress' ), true ) ) || $status === $filter;
		} ) );
		$counts      = array( 'won' => 0, 'lost' => 0, 'uncertain' => 0, 'waiting' => 0, 'measuring' => 0, 'unavailable' => 0 );
		foreach ( $experiments as $experiment ) {
			if ( isset( $counts[ $experiment['status'] ] ) ) { ++$counts[ $experiment['status'] ]; }
		}
		echo '<div class="wrap wwb-growth"><section class="wwb-growth-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'Content Refresh Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Turn verified organic decline into a calm, prioritized workflow—then measure what happened after every SEO change.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_refresh_growth">';
		wp_nonce_field( 'wwb_seo_refresh_growth' );
		echo '<button class="button button-primary">' . esc_html__( 'Analyze content performance', 'wwb-seo-master' ) . '</button></form></section>';
		$this->notices();
		if ( $report['generated'] === '' ) {
			echo '<section class="wwb-growth-empty"><span class="dashicons dashicons-chart-line"></span><h2>' . esc_html__( 'Turn declining content into an action plan', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Connect Search Console, then analyze. No content or performance data is sent to WWB.', 'wwb-seo-master' ) . '</p><ol><li>' . esc_html__( 'Compare two equal 28-day periods.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Prioritize meaningful losses by recoverable opportunity.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Choose an action and track it to completion.', 'wwb-seo-master' ) . '</li></ol></section></div>';
			return;
		}
		/* translators: %s: UTC date and time when the Growth Center report was generated. */
		echo '<p class="description wwb-growth-updated">' . esc_html( sprintf( __( 'Last refreshed: %s UTC. Search Console normally reports with a delay.', 'wwb-seo-master' ), $report['generated'] ) ) . '</p>';
		if ( $report['error'] !== '' ) { echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Search Console data is unavailable:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $report['error'] ) . '</p></div>'; }
		echo '<section class="wwb-growth-stats"><div><strong>' . esc_html( (string) count( $report['decay'] ) ) . '</strong><span>' . esc_html__( 'declining pages', 'wwb-seo-master' ) . '</span></div><div class="is-win"><strong>' . esc_html( (string) $counts['won'] ) . '</strong><span>' . esc_html__( 'positive outcomes', 'wwb-seo-master' ) . '</span></div><div class="is-loss"><strong>' . esc_html( (string) $counts['lost'] ) . '</strong><span>' . esc_html__( 'negative outcomes', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) ( $counts['waiting'] + $counts['measuring'] + $counts['uncertain'] ) ) . '</strong><span>' . esc_html__( 'still learning', 'wwb-seo-master' ) . '</span></div></section>';
		$this->filters( $filter, $report['decay'] );
		$this->decay( $decay );
		$this->experiments( $experiments );
		echo '</div>';
	}

	private function decay( array $items ): void {
		echo '<section class="wwb-growth-section"><header><div><span class="wwb-growth-label">' . esc_html__( 'Content decay', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Pages losing organic momentum', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'The latest 28 complete days are compared with the preceding 28 days. Only meaningful declines are shown.', 'wwb-seo-master' ) . '</p></header><div class="wwb-decay-list">';
		if ( $items === array() ) { echo '<div class="wwb-growth-empty compact"><span class="dashicons dashicons-yes-alt"></span><h3>' . esc_html__( 'No meaningful click decline found', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'That is good news. Refresh later as new Search Console data becomes available.', 'wwb-seo-master' ) . '</p></div>'; }
		foreach ( $items as $item ) {
			$edit = $item['post_id'] ? get_edit_post_link( $item['post_id'], 'raw' ) : '';
			$decisionLabels = array( 'refresh' => __( 'Refresh', 'wwb-seo-master' ), 'merge' => __( 'Merge', 'wwb-seo-master' ), 'redirect' => __( 'Redirect', 'wwb-seo-master' ), 'keep' => __( 'Keep', 'wwb-seo-master' ), 'noindex' => __( 'Noindex', 'wwb-seo-master' ) );
			$statusLabels = array( 'open' => __( 'Open', 'wwb-seo-master' ), 'planned' => __( 'Planned', 'wwb-seo-master' ), 'in_progress' => __( 'In progress', 'wwb-seo-master' ), 'completed' => __( 'Completed', 'wwb-seo-master' ), 'dismissed' => __( 'Dismissed', 'wwb-seo-master' ) );
			echo '<article class="wwb-decay-card status-' . esc_attr( $item['status'] ) . '"><div class="wwb-decay-score"><strong>' . esc_html( (string) $item['priority'] ) . '</strong><small>' . esc_html__( 'opportunity', 'wwb-seo-master' ) . '</small></div><div class="wwb-decay-main"><span class="wwb-pill is-loss">↓ ' . esc_html( number_format_i18n( $item['drop'] * 100, 0 ) ) . '% ' . esc_html__( 'clicks', 'wwb-seo-master' ) . '</span><span class="wwb-pill status">' . esc_html( $statusLabels[ $item['status'] ] ?? $statusLabels['open'] ) . '</span><h3>' . esc_html( $item['title'] ) . '</h3><div class="wwb-refresh-advice"><span class="dashicons dashicons-lightbulb"></span><div><strong>' . esc_html( sprintf( /* translators: %s: Suggested content-refresh decision. */ __( 'Suggested first move: %s', 'wwb-seo-master' ), $decisionLabels[ $item['recommendation'] ] ?? $decisionLabels['refresh'] ) ) . '</strong><p>' . esc_html( $item['reason'] ) . '</p></div></div><div class="wwb-metrics"><span><b>' . esc_html( number_format_i18n( $item['previous_clicks'], 0 ) ) . '</b> ' . esc_html__( 'previous clicks', 'wwb-seo-master' ) . '</span><span><b>' . esc_html( number_format_i18n( $item['clicks'], 0 ) ) . '</b> ' . esc_html__( 'current clicks', 'wwb-seo-master' ) . '</span><span><b>' . esc_html( number_format_i18n( $item['impressions'], 0 ) ) . '</b> ' . esc_html__( 'impressions', 'wwb-seo-master' ) . '</span><span><b>' . esc_html( number_format_i18n( $item['position'], 1 ) ) . '</b> ' . esc_html__( 'position', 'wwb-seo-master' ) . '</span><span><b>' . esc_html( (string) $item['age_days'] ) . '</b> ' . esc_html__( 'days since update', 'wwb-seo-master' ) . '</span></div><form class="wwb-refresh-workflow" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_refresh_workflow"><input type="hidden" name="url" value="' . esc_attr( $item['url'] ) . '">';
			wp_nonce_field( 'wwb_seo_refresh_workflow' );
			echo '<label><span>' . esc_html__( 'Decision', 'wwb-seo-master' ) . '</span><select name="decision"><option value="">' . esc_html__( 'Choose later', 'wwb-seo-master' ) . '</option>';
			foreach ( $decisionLabels as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $item['decision'], $value, false ) . '>' . esc_html( $label ) . '</option>'; }
			echo '</select></label><label><span>' . esc_html__( 'Progress', 'wwb-seo-master' ) . '</span><select name="status">';
			foreach ( $statusLabels as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $item['status'], $value, false ) . '>' . esc_html( $label ) . '</option>'; }
			echo '</select></label><button class="button">' . esc_html__( 'Save plan', 'wwb-seo-master' ) . '</button></form></div><div class="wwb-decay-actions">';
			if ( is_string( $edit ) && $edit !== '' ) { echo '<a class="button button-primary" href="' . esc_url( $edit . '#wwb_seo_v4' ) . '">' . esc_html__( 'Review content', 'wwb-seo-master' ) . '</a>'; }
			echo '<a class="button" href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View page', 'wwb-seo-master' ) . '</a></div></article>';
		}
		echo '</div></section>';
	}

	private function filters( string $active, array $items ): void {
		$counts = array( 'all' => count( $items ), 'active' => 0, 'planned' => 0, 'in_progress' => 0, 'completed' => 0, 'dismissed' => 0 );
		foreach ( $items as $item ) {
			$status = (string) ( $item['status'] ?? 'open' );
			if ( in_array( $status, array( 'open', 'planned', 'in_progress' ), true ) ) { ++$counts['active']; }
			if ( isset( $counts[ $status ] ) ) { ++$counts[ $status ]; }
		}
		$labels = array( 'active' => __( 'Action queue', 'wwb-seo-master' ), 'planned' => __( 'Planned', 'wwb-seo-master' ), 'in_progress' => __( 'In progress', 'wwb-seo-master' ), 'completed' => __( 'Completed', 'wwb-seo-master' ), 'dismissed' => __( 'Dismissed', 'wwb-seo-master' ), 'all' => __( 'All', 'wwb-seo-master' ) );
		echo '<nav class="wwb-refresh-filters" aria-label="' . esc_attr__( 'Refresh workflow filters', 'wwb-seo-master' ) . '">';
		foreach ( $labels as $key => $label ) {
			echo '<a class="' . ( $active === $key ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'wwb-seo-growth', 'refresh_status' => $key ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $label ) . ' <span>' . esc_html( (string) $counts[ $key ] ) . '</span></a>';
		}
		echo '</nav>';
	}

	private function experiments( array $items ): void {
		$labels = array( 'won' => __( 'Positive signal', 'wwb-seo-master' ), 'lost' => __( 'Negative signal', 'wwb-seo-master' ), 'uncertain' => __( 'No clear result', 'wwb-seo-master' ), 'waiting' => __( 'Waiting for data', 'wwb-seo-master' ), 'measuring' => __( 'Measuring', 'wwb-seo-master' ), 'unavailable' => __( 'Data unavailable', 'wwb-seo-master' ) );
		echo '<section class="wwb-growth-section"><header><div><span class="wwb-growth-label">' . esc_html__( 'Growth experiments', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'What happened after your SEO changes?', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'WWB compares equal before-and-after periods. External updates, seasonality and other edits may also affect results.', 'wwb-seo-master' ) . '</p></header><div class="wwb-experiment-grid">';
		if ( $items === array() ) { echo '<div class="wwb-growth-empty compact"><h3>' . esc_html__( 'No tracked SEO changes yet', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Changes saved through the WWB editor, bulk tools, AI assistant or migration will appear here.', 'wwb-seo-master' ) . '</p></div>'; }
		foreach ( $items as $item ) {
			$status = array_key_exists( $item['status'], $labels ) ? $item['status'] : 'uncertain';
			/* translators: %s: Comma-separated list of SEO fields changed in an experiment. */
			echo '<article class="wwb-experiment is-' . esc_attr( $status ) . '"><header><span class="wwb-pill">' . esc_html( $labels[ $status ] ) . '</span><small>' . esc_html( mysql2date( get_option( 'date_format' ), $item['created'] ) ) . '</small></header><h3>' . esc_html( $item['title'] ) . '</h3><p class="wwb-fields">' . esc_html( sprintf( __( 'Changed: %s', 'wwb-seo-master' ), implode( ', ', array_map( static fn( $field ) => str_replace( '_', ' ', $field ), $item['fields'] ) ) ) ) . '</p>';
			if ( $item['status'] === 'waiting' ) {
				echo '<p>' . esc_html__( 'WWB waits for at least seven complete days after the change before drawing a comparison.', 'wwb-seo-master' ) . '</p>';
			} elseif ( $item['status'] === 'unavailable' ) {
				echo '<p>' . esc_html__( 'Search Console did not return comparable data for this page and period.', 'wwb-seo-master' ) . '</p>';
			} else {
				/* translators: 1: Comparison window in days, 2: Evidence confidence level. */
				echo '<div class="wwb-experiment-metrics"><div><strong>' . esc_html( $this->signed( $item['delta']['clicks'] ) ) . '%</strong><small>' . esc_html__( 'clicks', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( $this->signed( $item['delta']['impressions'] ) ) . '%</strong><small>' . esc_html__( 'impressions', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( $this->signed( $item['delta']['ctr'] ) ) . '%</strong><small>' . esc_html__( 'CTR', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( $this->signed( $item['delta']['position'] ) ) . '</strong><small>' . esc_html__( 'positions gained', 'wwb-seo-master' ) . '</small></div></div><p class="wwb-confidence">' . esc_html( sprintf( __( '%1$d-day comparison · %2$s confidence', 'wwb-seo-master' ), $item['window'], $item['confidence'] ) ) . '</p>';
			}
			echo '<footer><a class="button" href="' . esc_url( get_edit_post_link( $item['post_id'], 'raw' ) ?: '' ) . '">' . esc_html__( 'Open content', 'wwb-seo-master' ) . '</a>';
			if ( current_user_can( Capabilities::EDIT_CONTENT ) && in_array( $status, array( 'lost', 'uncertain' ), true ) ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(' . esc_attr( wp_json_encode( __( 'Restore the SEO fields from before this change? The current values will be saved in change history.', 'wwb-seo-master' ) ) ) . ');"><input type="hidden" name="action" value="wwb_seo_growth_rollback"><input type="hidden" name="post_id" value="' . esc_attr( (string) $item['post_id'] ) . '"><input type="hidden" name="revision_id" value="' . esc_attr( $item['id'] ) . '">';
				wp_nonce_field( 'wwb_seo_growth_rollback' );
				echo '<button class="button-link wwb-rollback">' . esc_html__( 'Restore previous SEO fields', 'wwb-seo-master' ) . '</button></form>';
			}
			echo '</footer></article>';
		}
		echo '</div></section>';
	}

	private function notices(): void {
		if ( isset( $_GET['refreshed'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Growth insights refreshed.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['rolled_back'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Previous SEO fields restored. The replaced values remain available in SEO change history.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['rollback_error'] ) ) { echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The selected SEO change could not be restored.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['workflow_updated'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Refresh plan updated.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['workflow_error'] ) ) { echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The refresh plan could not be updated.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private function signed( float $value ): string {
		return ( $value > 0 ? '+' : '' ) . number_format_i18n( $value, 1 );
	}

	private function authorize( string $nonce ): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( $nonce );
	}
}
