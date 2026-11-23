<?php
/** SEO Autopilot admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Each mutation verifies its action nonce before reading form data.

use WildWebBuilder\SEOMaster\Analysis\Autopilot;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class AutopilotPage {
	public function __construct( private Autopilot $autopilot ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Autopilot', 'wwb-seo-master' ), __( 'SEO Autopilot', 'wwb-seo-master' ), Capabilities::EDIT_CONTENT, 'wwb-seo-autopilot', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-autopilot' ) {
			wp_enqueue_style( 'wwb-seo-autopilot', plugins_url( 'assets/admin-autopilot.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
			wp_enqueue_script( 'wwb-seo-autopilot', plugins_url( 'assets/admin-autopilot.js', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION, true );
			wp_localize_script( 'wwb-seo-autopilot', 'wwbSeoAutopilot', array( 'confirmApply' => __( 'Apply only the selected SEO fields? The previous values will remain available in SEO change history.', 'wwb-seo-master' ), 'ajaxUrl' => admin_url( 'admin-ajax.php' ), 'statusNonce' => wp_create_nonce( 'wwb_seo_autopilot_status' ), 'complete' => __( 'Scan complete. Loading the new recommendation queue…', 'wwb-seo-master' ), 'running' => __( 'Scanning in the background', 'wwb-seo-master' ), 'paused' => __( 'Scan paused', 'wwb-seo-master' ), 'stopped' => __( 'Scan stopped', 'wwb-seo-master' ), 'of' => __( 'of', 'wwb-seo-master' ), 'pagesAnalyzed' => __( 'pages analyzed', 'wwb-seo-master' ), 'lastActivity' => __( 'Last activity:', 'wwb-seo-master' ), 'connectionIssue' => __( 'Progress could not be refreshed. WWB will try again automatically.', 'wwb-seo-master' ) ) );
		}
	}

	public function scan(): void {
		$this->authorize( 'wwb_seo_autopilot_scan' );
		$this->autopilot->start();
		$this->redirect( array( 'started' => 1 ) );
	}

	public function control(): void {
		$this->authorize( 'wwb_seo_autopilot_control' );
		$mode = sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) );
		if ( $mode === 'pause' ) { $this->autopilot->pause(); }
		elseif ( $mode === 'resume' ) { $this->autopilot->resume(); }
		elseif ( $mode === 'stop' ) { $this->autopilot->stop(); }
		$this->redirect( array( 'controlled' => 1 ) );
	}

	public function status(): void {
		check_ajax_referer( 'wwb_seo_autopilot_status', 'nonce' );
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_send_json_error( array( 'message' => __( 'Forbidden', 'wwb-seo-master' ) ), 403 ); }
		$state = $this->autopilot->state();
		if ( $state['status'] === 'running' ) { $state = $this->autopilot->processBatch(); }
		$state['percent'] = (int) $state['total'] > 0 ? min( 100, (int) round( ( (int) $state['processed'] / (int) $state['total'] ) * 100 ) ) : ( $state['status'] === 'complete' ? 100 : 0 );
		wp_send_json_success( $state );
	}

	public function apply(): void {
		$this->authorize( 'wwb_seo_autopilot_apply' );
		$id = sanitize_text_field( wp_unslash( $_POST['task_id'] ?? '' ) );
		$fields = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['fields'] ) ) : array();
		$result = $this->autopilot->apply( $id, $fields );
		$this->redirect( array( is_wp_error( $result ) ? 'apply_error' : 'applied' => 1 ) );
	}

	public function dismiss(): void {
		$this->authorize( 'wwb_seo_autopilot_dismiss' );
		$id = sanitize_text_field( wp_unslash( $_POST['task_id'] ?? '' ) );
		$this->autopilot->dismiss( $id );
		$this->redirect( array( 'dismissed' => 1 ) );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		$report = $this->autopilot->report();
		$state  = $this->autopilot->state();
		$items  = array_values( array_filter( $report['items'], static fn( $item ) => ( $item['status'] ?? 'open' ) === 'open' ) );
		$fields = array( 'focus_keyword' => __( 'Focus phrase', 'wwb-seo-master' ), 'title' => __( 'SEO title', 'wwb-seo-master' ), 'description' => __( 'Meta description', 'wwb-seo-master' ), 'og_title' => __( 'Social title', 'wwb-seo-master' ), 'og_description' => __( 'Social description', 'wwb-seo-master' ), 'og_image' => __( 'Social image', 'wwb-seo-master' ), 'canonical' => __( 'Canonical URL', 'wwb-seo-master' ), 'robots' => __( 'Robots', 'wwb-seo-master' ), 'schema_type' => __( 'Schema type', 'wwb-seo-master' ) );
		echo '<div class="wrap wwb-autopilot" data-scan-status="' . esc_attr( $state['status'] ) . '"><section class="wwb-autopilot-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'SEO Autopilot', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Turn verified SEO gaps into reviewable fixes. Nothing changes until you approve it.', 'wwb-seo-master' ) . '</p></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_autopilot_scan">';
		wp_nonce_field( 'wwb_seo_autopilot_scan' );
		echo '<button class="button button-primary button-hero">' . esc_html( in_array( $state['status'], array( 'running', 'paused' ), true ) ? __( 'Restart full scan', 'wwb-seo-master' ) : __( 'Scan entire website', 'wwb-seo-master' ) ) . '</button></form></section>';
		$this->notices();
		if ( in_array( $state['status'], array( 'running', 'paused', 'stopped' ), true ) ) {
			$this->progress( $state );
		} elseif ( $state['status'] === 'complete' && $state['started'] !== '' ) {
			$this->completed( $state, count( $items ) );
		}
		WorkflowHelp::journey( 'autopilot' );
		WorkflowHelp::explainer( __( 'How to use Autopilot', 'wwb-seo-master' ), __( 'Use it when you want WWB to find safe metadata gaps across published content.', 'wwb-seo-master' ), __( 'WWB scans in the background and prepares before-and-after suggestions.', 'wwb-seo-master' ), __( 'Nothing is published automatically. You select the fields and approve only accurate suggestions.', 'wwb-seo-master' ), __( 'Run the scan, review one recommendation at a time, then return to Next actions.', 'wwb-seo-master' ) );
		echo '<section class="wwb-autopilot-trust"><div><span class="dashicons dashicons-visibility"></span><strong>' . esc_html__( 'Preview first', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'See every before-and-after value.', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-lock"></span><strong>' . esc_html__( 'Approval required', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Choose exactly which fields to apply.', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-backup"></span><strong>' . esc_html__( 'Reversible', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Every accepted change enters SEO history.', 'wwb-seo-master' ) . '</small></div></section>';
		if ( $report['generated'] === '' ) {
			echo '<section class="wwb-autopilot-empty"><span class="dashicons dashicons-superhero-alt"></span><h2>' . esc_html__( 'Your safe automation layer is ready', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Scan every published page in small background batches. You can leave this screen and return later; WWB never rewrites page content.', 'wwb-seo-master' ) . '</p></section></div>';
			return;
		}
		echo '<div class="wwb-autopilot-summary"><div><strong>' . esc_html( (string) count( $items ) ) . '</strong><span>' . esc_html__( 'ready for review', 'wwb-seo-master' ) . '</span></div><p>' . esc_html( sprintf( /* translators: %s: UTC scan timestamp. */ __( 'Last complete scan: %s UTC · Full published-content coverage', 'wwb-seo-master' ), (string) $report['generated'] ) ) . '</p></div><div class="wwb-autopilot-queue">';
		if ( $items === array() ) { echo '<section class="wwb-autopilot-empty compact"><span class="dashicons dashicons-yes-alt"></span><h2>' . esc_html__( 'No safe metadata gaps found', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Your reviewed queue is clear. Run another scan after publishing or changing content.', 'wwb-seo-master' ) . '</p></section>'; }
		foreach ( $items as $item ) { $this->card( $item, $fields ); }
		echo '</div></div>';
	}

	private function progress( array $state ): void {
		$total = max( 0, (int) $state['total'] );
		$processed = min( $total, max( 0, (int) $state['processed'] ) );
		$percent = $total > 0 ? (int) round( ( $processed / $total ) * 100 ) : 0;
		$labels = array( 'running' => __( 'Scanning in the background', 'wwb-seo-master' ), 'paused' => __( 'Scan paused', 'wwb-seo-master' ), 'stopped' => __( 'Scan stopped', 'wwb-seo-master' ) );
		echo '<section class="wwb-autopilot-progress" data-wwb-progress aria-live="polite"><header><div><span class="dashicons dashicons-update"></span><strong data-wwb-progress-label>' . esc_html( $labels[ $state['status'] ] ?? __( 'Preparing scan', 'wwb-seo-master' ) ) . '</strong><small>' . esc_html__( 'Live status: WWB updates this panel as each background batch finishes.', 'wwb-seo-master' ) . '</small></div><b data-wwb-progress-percent>' . esc_html( (string) $percent ) . '%</b></header><div class="track" role="progressbar" aria-label="' . esc_attr__( 'Website scan progress', 'wwb-seo-master' ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) $percent ) . '"><i style="width:' . esc_attr( (string) $percent ) . '%"></i></div><div class="wwb-progress-details"><strong data-wwb-progress-count>' . esc_html( sprintf( /* translators: 1: Processed pages. 2: Total pages. */ __( '%1$d of %2$d pages analyzed', 'wwb-seo-master' ), $processed, $total ) ) . '</strong><span data-wwb-progress-activity>' . esc_html( sprintf( /* translators: %s: UTC timestamp of the latest scan activity. */ __( 'Last activity: %s UTC', 'wwb-seo-master' ), (string) $state['updated'] ) ) . '</span></div><p class="wwb-progress-connection" data-wwb-progress-connection hidden></p><footer><span>' . esc_html__( 'You can leave this page. WordPress will continue the queued scan in the background.', 'wwb-seo-master' ) . '</span><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_autopilot_control">';
		wp_nonce_field( 'wwb_seo_autopilot_control' );
		if ( $state['status'] === 'running' ) { echo '<button class="button" name="mode" value="pause">' . esc_html__( 'Pause', 'wwb-seo-master' ) . '</button>'; }
		else { echo '<button class="button button-primary" name="mode" value="resume">' . esc_html__( 'Continue', 'wwb-seo-master' ) . '</button>'; }
		echo '<button class="button-link-delete" name="mode" value="stop">' . esc_html__( 'Stop scan', 'wwb-seo-master' ) . '</button></form></footer></section>';
	}

	private function completed( array $state, int $recommendations ): void {
		echo '<section class="wwb-autopilot-complete" aria-live="polite"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><div><strong>' . esc_html__( 'Full-site scan complete', 'wwb-seo-master' ) . '</strong><p>' . esc_html( sprintf( /* translators: 1: Number of analyzed pages. 2: Number of recommendations ready for review. */ __( '%1$d pages analyzed · %2$d recommendations ready for review', 'wwb-seo-master' ), absint( $state['processed'] ), $recommendations ) ) . '</p><small>' . esc_html( sprintf( /* translators: %s: UTC timestamp when the scan finished. */ __( 'Finished: %s UTC', 'wwb-seo-master' ), (string) $state['updated'] ) ) . '</small></div></section>';
	}

	private function card( array $item, array $labels ): void {
		echo '<article class="wwb-autopilot-card"><header><div class="wwb-autopilot-priority"><strong>' . esc_html( (string) $item['priority'] ) . '</strong><small>' . esc_html__( 'priority', 'wwb-seo-master' ) . '</small></div><div><span class="wwb-autopilot-confidence">' . esc_html( ucfirst( $item['confidence'] ) ) . ' ' . esc_html__( 'confidence', 'wwb-seo-master' ) . '</span><h2>' . esc_html( $item['title'] ) . '</h2><p>' . esc_html( sprintf( /* translators: 1: Current score. 2: Predicted score. */ __( '%1$d current score → up to %2$d after the complete recommendation', 'wwb-seo-master' ), $item['current_score'], $item['predicted_score'] ) ) . '</p></div></header>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wwb-autopilot-review"><input type="hidden" name="action" value="wwb_seo_autopilot_apply"><input type="hidden" name="task_id" value="' . esc_attr( $item['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_autopilot_apply' );
		echo '<div class="wwb-autopilot-select"><label><input type="checkbox" data-wwb-select-all checked> <strong>' . esc_html__( 'Select all safe changes', 'wwb-seo-master' ) . '</strong></label><span data-wwb-selected></span></div><div class="wwb-autopilot-changes">';
		foreach ( $item['changes'] as $field => $change ) {
			echo '<label class="wwb-autopilot-change"><input type="checkbox" name="fields[]" value="' . esc_attr( $field ) . '" checked><span class="field">' . esc_html( $labels[ $field ] ?? $field ) . '</span><span class="before"><small>' . esc_html__( 'Current', 'wwb-seo-master' ) . '</small><del>' . esc_html( $change['before'] !== '' ? $change['before'] : __( 'Not set', 'wwb-seo-master' ) ) . '</del></span><span class="after"><small>' . esc_html__( 'Proposed', 'wwb-seo-master' ) . '</small><ins>' . esc_html( $change['after'] ) . '</ins></span></label>';
		}
		echo '</div><footer><button class="button button-primary">' . esc_html__( 'Approve selected changes', 'wwb-seo-master' ) . '</button>';
		if ( $item['edit_url'] !== '' ) { echo '<a class="button" href="' . esc_url( $item['edit_url'] . '#wwb_seo_v4' ) . '">' . esc_html__( 'Open in editor', 'wwb-seo-master' ) . '</a>'; }
		echo '</form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_autopilot_dismiss"><input type="hidden" name="task_id" value="' . esc_attr( $item['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_autopilot_dismiss' );
		echo '<button class="button-link">' . esc_html__( 'Dismiss recommendation', 'wwb-seo-master' ) . '</button></form></footer></article>';
	}

	private function notices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These are read-only status notices after nonce-protected redirects.
		if ( isset( $_GET['started'] ) ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Full-site scan started. Live progress is shown directly below and updates automatically.', 'wwb-seo-master' ) . '</p></div>'; }
		if ( isset( $_GET['applied'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Selected changes applied and saved to SEO change history.', 'wwb-seo-master' ) . '</p></div>'; }
		if ( isset( $_GET['dismissed'] ) ) { echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Recommendation dismissed.', 'wwb-seo-master' ) . '</p></div>'; }
		if ( isset( $_GET['apply_error'] ) ) { echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The recommendation could not be applied. Refresh the queue and try again.', 'wwb-seo-master' ) . '</p></div>'; }
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	private function authorize( string $nonce ): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( $nonce );
	}

	private function redirect( array $args ): void {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => 'wwb-seo-autopilot' ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
