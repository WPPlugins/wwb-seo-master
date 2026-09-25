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
		if ( ! in_array( $filter, array( 'open', 'done', 'snoozed', 'ignored', 'all' ), true ) ) { $filter = 'open'; }
		$tasks  = $this->center->tasks();
		$counts = array_fill_keys( array( 'open', 'done', 'snoozed', 'ignored' ), 0 );
		foreach ( $tasks as $task ) { ++$counts[ $task['status'] ]; }
		$visible = $filter === 'all' ? $tasks : array_values( array_filter( $tasks, static fn( $task ) => $task['status'] === $filter ) );
		$data    = $this->center->data();

		echo '<div class="wrap wwb-opportunities"><div class="wwb-opportunity-hero"><div><span class="wwb-eyebrow">WWB SEO MASTER</span><h1>' . esc_html__( 'SEO Opportunity Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'A prioritized action plan built from your local audits, content graph and optional Search Console data.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_refresh_opportunities">';
		wp_nonce_field( 'wwb_seo_refresh_opportunities' );
		echo '<button class="button button-primary">' . esc_html__( 'Refresh opportunities', 'wwb-seo-master' ) . '</button></form></div>';
		if ( isset( $_GET['refreshed'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Opportunity list refreshed.', 'wwb-seo-master' ) . '</p></div>'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $data['generated'] ) ) {
			echo '<div class="wwb-opportunity-empty"><span class="dashicons dashicons-lightbulb"></span><h2>' . esc_html__( 'Build your first action plan', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Run the Content Portfolio and Technical SEO scans first for the richest recommendations, then refresh this page.', 'wwb-seo-master' ) . '</p></div></div>';
			return;
		}
		/* translators: %s: UTC date and time when the opportunity report was generated. */
		echo '<p class="description">' . esc_html( sprintf( __( 'Last refreshed: %s UTC', 'wwb-seo-master' ), (string) $data['generated'] ) ) . '</p>';
		echo '<div class="wwb-opportunity-stats">';
		$this->stat( __( 'Open', 'wwb-seo-master' ), $counts['open'], 'dashicons-flag' );
		$this->stat( __( 'High priority', 'wwb-seo-master' ), count( array_filter( $tasks, static fn( $task ) => $task['status'] === 'open' && $task['priority'] === 'high' ) ), 'dashicons-warning' );
		$this->stat( __( 'Completed', 'wwb-seo-master' ), $counts['done'], 'dashicons-yes-alt' );
		$this->stat( __( 'Snoozed', 'wwb-seo-master' ), $counts['snoozed'], 'dashicons-clock' );
		echo '</div><nav class="wwb-opportunity-filters" aria-label="' . esc_attr__( 'Opportunity filters', 'wwb-seo-master' ) . '">';
		foreach ( array( 'open' => __( 'Open', 'wwb-seo-master' ), 'done' => __( 'Completed', 'wwb-seo-master' ), 'snoozed' => __( 'Snoozed', 'wwb-seo-master' ), 'ignored' => __( 'Ignored', 'wwb-seo-master' ), 'all' => __( 'All', 'wwb-seo-master' ) ) as $key => $label ) {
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
		echo '<article class="wwb-opportunity-card priority-' . esc_attr( $task['priority'] ) . '"><div class="wwb-opportunity-main"><div class="wwb-opportunity-meta"><span class="priority">' . esc_html( $labels[ $task['priority'] ] ) . '</span><span>' . esc_html( ucfirst( $task['category'] ) ) . '</span></div><h2>' . esc_html( $task['title'] ) . '</h2><p>' . esc_html( $task['reason'] ) . '</p><p class="recommendation"><strong>' . esc_html__( 'Recommended:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $task['recommendation'] ) . '</p></div><div class="wwb-opportunity-actions">';
		if ( $task['url'] !== '' ) { echo '<a class="button button-primary" href="' . esc_url( $task['url'] ) . '">' . esc_html( $task['action_label'] ) . '</a>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_opportunity_status"><input type="hidden" name="task_id" value="' . esc_attr( $task['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_opportunity_status' );
		if ( $task['status'] === 'open' ) {
			echo '<button class="button" name="task_status" value="done">' . esc_html__( 'Mark complete', 'wwb-seo-master' ) . '</button><button class="button-link" name="task_status" value="snoozed">' . esc_html__( 'Snooze 7 days', 'wwb-seo-master' ) . '</button><button class="button-link" name="task_status" value="ignored">' . esc_html__( 'Ignore', 'wwb-seo-master' ) . '</button>';
		} else {
			echo '<button class="button" name="task_status" value="open">' . esc_html__( 'Reopen', 'wwb-seo-master' ) . '</button>';
		}
		echo '</form></div></article>';
	}

	private function stat( string $label, int $value, string $icon ): void {
		echo '<div><span class="dashicons ' . esc_attr( $icon ) . '"></span><strong>' . esc_html( (string) $value ) . '</strong><small>' . esc_html( $label ) . '</small></div>';
	}

	private function authorize( string $nonce ): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( $nonce );
	}
}
