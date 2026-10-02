<?php
/** SEO Opportunity Center admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Mutating handlers call authorize(), which verifies capability and nonce before reading form data.

use WildWebBuilder\SEOMaster\Analysis\OpportunityCenter;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class OpportunityCenterPage {
	public function __construct( private OpportunityCenter $center ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Opportunity Center', 'wwb-seo-master' ), __( 'Opportunities', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-opportunities', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-opportunities' ) {
			wp_enqueue_style( 'wwb-seo-opportunities', plugins_url( 'assets/admin-opportunities.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function refresh(): void {
		$this->authorize( 'wwb_seo_refresh_opportunities' );
		$this->center->refresh();
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-opportunities', 'refreshed' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function updateStatus(): void {
		$this->authorize( 'wwb_seo_opportunity_status' );
		$id     = isset( $_POST['task_id'] ) ? sanitize_key( wp_unslash( $_POST['task_id'] ) ) : '';
		$status = isset( $_POST['task_status'] ) ? sanitize_key( wp_unslash( $_POST['task_status'] ) ) : '';
		$this->center->setStatus( $id, $status );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-opportunities', 'updated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$filter = isset( $_GET['opportunity_status'] ) ? sanitize_key( wp_unslash( $_GET['opportunity_status'] ) ) : 'open'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		if ( ! in_array( $filter, array( 'open', 'active', 'done', 'snoozed', 'ignored', 'all' ), true ) ) { $filter = 'open'; }
		$tasks  = $this->center->tasks();
		$counts = array_fill_keys( array( 'open', 'active', 'done', 'snoozed', 'ignored' ), 0 );
		foreach ( $tasks as $task ) { ++$counts[ $task['status'] ]; }
		$visible = $filter === 'all' ? $tasks : array_values( array_filter( $tasks, static fn( $task ) => $task['status'] === $filter ) );
		$data    = $this->center->data();

		echo '<div class="wrap wwb-opportunities"><div class="wwb-opportunity-hero"><div><span class="wwb-eyebrow">WWB SEO MASTER</span><h1>' . esc_html__( 'SEO Missions & Opportunities', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Turn verified website signals into a focused action plan. Start a mission, fix the issue and let WWB confirm the result.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_refresh_opportunities">';
		wp_nonce_field( 'wwb_seo_refresh_opportunities' );
		echo '<button class="button button-primary">' . esc_html__( 'Refresh opportunities', 'wwb-seo-master' ) . '</button></form></div>';
		WorkflowHelp::journey( 'actions' );
		WorkflowHelp::explainer( __( 'How to use Next actions', 'wwb-seo-master' ), __( 'Use it when you want a short, ordered plan instead of a wall of SEO warnings.', 'wwb-seo-master' ), __( 'WWB combines estimated impact, page value, evidence confidence, ease and change safety into an explainable priority.', 'wwb-seo-master' ), __( 'You decide whether the recommendation suits the page. Start, snooze or ignore it without changing the website automatically.', 'wwb-seo-master' ), __( 'Start one of the three focused missions, make the change and refresh the evidence when finished.', 'wwb-seo-master' ) );
		if ( isset( $_GET['refreshed'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Opportunity list refreshed.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $data['generated'] ) ) {
			echo '<div class="wwb-opportunity-empty"><span class="dashicons dashicons-lightbulb"></span><h2>' . esc_html__( 'Build your first action plan', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Run the Content Portfolio and Technical SEO scans first for the richest recommendations, then refresh this page.', 'wwb-seo-master' ) . '</p></div></div>';
			return;
		}
		/* translators: %s: UTC date and time when the opportunity report was generated. */
		echo '<p class="description">' . esc_html( sprintf( __( 'Last refreshed: %s UTC', 'wwb-seo-master' ), (string) $data['generated'] ) ) . '</p>';
		$this->focusPlan( $tasks, $counts );
		echo '<div class="wwb-opportunity-stats">';
		$this->stat( __( 'Open', 'wwb-seo-master' ), $counts['open'], 'dashicons-flag' );
		$this->stat( __( 'Active missions', 'wwb-seo-master' ), $counts['active'], 'dashicons-controls-play' );
		$this->stat( __( 'Completed', 'wwb-seo-master' ), $counts['done'], 'dashicons-yes-alt' );
		$this->stat( __( 'High priority', 'wwb-seo-master' ), count( array_filter( $tasks, static fn( $task ) => in_array( $task['status'], array( 'open', 'active' ), true ) && $task['priority'] === 'high' ) ), 'dashicons-warning' );
		echo '</div><nav class="wwb-opportunity-filters" aria-label="' . esc_attr__( 'Opportunity filters', 'wwb-seo-master' ) . '">';
		foreach ( array( 'open' => __( 'Open', 'wwb-seo-master' ), 'active' => __( 'Active missions', 'wwb-seo-master' ), 'done' => __( 'Completed', 'wwb-seo-master' ), 'snoozed' => __( 'Snoozed', 'wwb-seo-master' ), 'ignored' => __( 'Ignored', 'wwb-seo-master' ), 'all' => __( 'All', 'wwb-seo-master' ) ) as $key => $label ) {
			$url = add_query_arg( array( 'page' => 'wwb-seo-opportunities', 'opportunity_status' => $key ), admin_url( 'admin.php' ) );
			echo '<a class="' . esc_attr( $filter === $key ? 'is-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . ( $key !== 'all' ? ' <span>' . esc_html( (string) $counts[ $key ] ) . '</span>' : '' ) . '</a>';
		}
		echo '</nav><div class="wwb-opportunity-list">';
		if ( $visible === array() ) { echo '<div class="wwb-opportunity-empty"><span class="dashicons dashicons-yes-alt"></span><h2>' . esc_html__( 'Nothing here right now', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Choose another filter or refresh the opportunity list.', 'wwb-seo-master' ) . '</p></div>'; }
		foreach ( $visible as $task ) { $this->card( $task ); }
		echo '</div></div>';
	}

	private function card( array $task ): void {
		$labels = array( 'high' => __( 'High priority', 'wwb-seo-master' ), 'medium' => __( 'Medium priority', 'wwb-seo-master' ), 'low' => __( 'Low priority', 'wwb-seo-master' ) );
		$statusLabels = array( 'active' => __( 'Mission in progress', 'wwb-seo-master' ), 'done' => ! empty( $task['verified'] ) ? __( 'Verified by rescan', 'wwb-seo-master' ) : __( 'Completed', 'wwb-seo-master' ) );
		echo '<article class="wwb-opportunity-card priority-' . esc_attr( $task['priority'] ) . ' status-' . esc_attr( $task['status'] ) . '"><div class="wwb-opportunity-main"><div class="wwb-opportunity-meta"><span class="priority">' . esc_html( $labels[ $task['priority'] ] ) . '</span><span>' . esc_html( ucfirst( $task['category'] ) ) . '</span>' . ( isset( $statusLabels[ $task['status'] ] ) ? '<span class="mission-status">' . esc_html( $statusLabels[ $task['status'] ] ) . '</span>' : '' ) . '</div><h2>' . esc_html( $task['title'] ) . '</h2><p>' . esc_html( $task['reason'] ) . '</p><p class="wwb-opportunity-evidence"><strong>' . esc_html__( 'Evidence:', 'wwb-seo-master' ) . '</strong> ' . esc_html( (string) ( $task['evidence'] ?? __( 'Based on locally observed website signals.', 'wwb-seo-master' ) ) ) . '</p>';
		if ( ! empty( $task['factors'] ) && is_array( $task['factors'] ) ) {
			echo '<div class="wwb-opportunity-score"><strong>' . esc_html( (string) $this->score( $task ) ) . '<small>/100 ' . esc_html__( 'priority', 'wwb-seo-master' ) . '</small></strong><div>';
			foreach ( array( 'impact' => __( 'Impact', 'wwb-seo-master' ), 'business_value' => __( 'Page value', 'wwb-seo-master' ), 'confidence' => __( 'Confidence', 'wwb-seo-master' ), 'ease' => __( 'Ease', 'wwb-seo-master' ), 'safety' => __( 'Safety', 'wwb-seo-master' ) ) as $key => $label ) { echo '<span>' . esc_html( $label ) . ' <b>' . esc_html( (string) absint( $task['factors'][ $key ] ?? 0 ) ) . '</b></span>'; }
			echo '</div></div>';
		}
		echo '<p class="recommendation"><strong>' . esc_html__( 'Recommended:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $task['recommendation'] ) . '</p></div><div class="wwb-opportunity-actions">';
		if ( $task['url'] !== '' ) { echo '<a class="button button-primary" href="' . esc_url( $task['url'] ) . '">' . esc_html( $task['action_label'] ) . '</a>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_opportunity_status"><input type="hidden" name="task_id" value="' . esc_attr( $task['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_opportunity_status' );
		if ( $task['status'] === 'open' ) {
			echo '<button class="button" name="task_status" value="active">' . esc_html__( 'Start mission', 'wwb-seo-master' ) . '</button><button class="button-link" name="task_status" value="snoozed">' . esc_html__( 'Snooze 7 days', 'wwb-seo-master' ) . '</button><button class="button-link" name="task_status" value="ignored">' . esc_html__( 'Ignore', 'wwb-seo-master' ) . '</button>';
		} elseif ( $task['status'] === 'active' ) {
			echo '<button class="button" name="task_status" value="done">' . esc_html__( 'Mark complete manually', 'wwb-seo-master' ) . '</button><span class="description">' . esc_html__( 'Refresh opportunities after the fix so WWB can verify it automatically.', 'wwb-seo-master' ) . '</span><button class="button-link" name="task_status" value="open">' . esc_html__( 'Stop mission', 'wwb-seo-master' ) . '</button>';
		} else {
			echo '<button class="button" name="task_status" value="open">' . esc_html__( 'Reopen', 'wwb-seo-master' ) . '</button>';
		}
		echo '</form></div></article>';
	}

	private function focusPlan( array $tasks, array $counts ): void {
		$candidates = array_values( array_filter( $tasks, static fn( $task ) => in_array( $task['status'], array( 'active', 'open' ), true ) ) );
		$focus      = array_slice( $candidates, 0, 3 );
		$total      = $counts['open'] + $counts['active'] + $counts['done'];
		$progress   = $total > 0 ? (int) round( ( $counts['done'] / $total ) * 100 ) : 0;
		echo '<section class="wwb-mission-plan"><header><div><span class="wwb-eyebrow">' . esc_html__( 'FOCUS PLAN', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Your next three SEO missions', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'A short queue keeps the work achievable. High-impact signals appear first.', 'wwb-seo-master' ) . '</p></div><div class="wwb-mission-progress"><strong>' . esc_html( (string) $progress ) . '%</strong><span>' . esc_html__( 'completed', 'wwb-seo-master' ) . '</span></div></header><div class="wwb-mission-bar"><span style="width:' . esc_attr( (string) $progress ) . '%"></span></div><ol>';
		if ( $focus === array() ) { echo '<li class="is-empty">' . esc_html__( 'No open missions. Refresh the analysis to look for new opportunities.', 'wwb-seo-master' ) . '</li>'; }
		foreach ( $focus as $task ) {
			$context = $task['status'] === 'active' ? __( 'In progress', 'wwb-seo-master' ) : sprintf( /* translators: %d: Explainable priority score. */ __( '%d/100 priority', 'wwb-seo-master' ), $this->score( $task ) );
			echo '<li><span class="mission-number"></span><div><strong>' . esc_html( $task['title'] ) . '</strong><small>' . esc_html( $context ) . '</small></div>' . ( $task['url'] !== '' ? '<a href="' . esc_url( $task['url'] ) . '">' . esc_html__( 'Open', 'wwb-seo-master' ) . '</a>' : '' ) . '</li>';
		}
		echo '</ol></section>';
	}

	private function stat( string $label, int $value, string $icon ): void {
		echo '<div><span class="dashicons ' . esc_attr( $icon ) . '"></span><strong>' . esc_html( (string) $value ) . '</strong><small>' . esc_html( $label ) . '</small></div>';
	}

	private function score( array $task ): int {
		$score = absint( $task['score'] ?? 0 );
		if ( $score <= 100 ) {
			return $score;
		}
		$priority = (string) ( $task['priority'] ?? 'low' );
		return $priority === 'high' ? 78 : ( $priority === 'medium' ? 58 : 38 );
	}

	private function authorize( string $nonce ): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( $nonce );
	}
}
