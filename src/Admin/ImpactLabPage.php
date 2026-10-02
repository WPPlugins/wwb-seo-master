<?php
/** SEO Impact Lab admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Analysis\ImpactLab;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class ImpactLabPage {
	public function __construct( private ImpactLab $lab ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Impact Lab', 'wwb-seo-master' ), __( 'Impact Lab', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-impact-lab', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-impact-lab' ) {
			wp_enqueue_style( 'wwb-seo-impact-lab', plugins_url( 'assets/admin-impact-lab.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
			wp_enqueue_style( 'wwb-seo-impact-feedback', plugins_url( 'assets/admin-impact-feedback.css', WWBSEOMA_FILE ), array( 'wwb-seo-impact-lab' ), WWBSEOMA_VERSION );
		}
	}

	public function create(): void {
		$this->authorize( Capabilities::EDIT_CONTENT, 'wwb_seo_impact_create' );
		$result = $this->lab->create(
			absint( $_POST['post_id'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
			isset( $_POST['goal'] ) ? sanitize_key( wp_unslash( $_POST['goal'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
			isset( $_POST['hypothesis'] ) ? sanitize_textarea_field( wp_unslash( $_POST['hypothesis'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
			absint( $_POST['window'] ?? 28 ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		);
		$this->redirect( is_wp_error( $result ) ? 'create_error' : 'created' );
	}

	public function recommend(): void {
		$this->authorize( Capabilities::EDIT_CONTENT, 'wwb_seo_impact_recommend' );
		$postId = absint( $_POST['post_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		$result = $this->lab->recommend(
			$postId,
			isset( $_POST['goal'] ) ? sanitize_key( wp_unslash( $_POST['goal'] ) ) : 'ctr', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
			absint( $_POST['window'] ?? 28 ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		);
		$notice = is_wp_error( $result ) ? ( $result->get_error_code() === 'no_safe_change' ? 'already_strong' : 'recommend_error' ) : 'recommended';
		$this->storeFeedback( $notice, $postId, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$this->redirect( $notice, array( 'impact_post' => $postId ) );
	}

	public function apply(): void {
		$this->authorize( Capabilities::EDIT_CONTENT, 'wwb_seo_impact_apply' );
		$fields = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['fields'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		$result = $this->lab->applyProposal( isset( $_POST['experiment_id'] ) ? sanitize_text_field( wp_unslash( $_POST['experiment_id'] ) ) : '', $fields ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		$this->redirect( is_wp_error( $result ) ? 'apply_error' : 'applied' );
	}

	public function refresh(): void {
		$this->authorize( Capabilities::VIEW_REPORTS, 'wwb_seo_impact_refresh' );
		$before = $this->lab->experiments();
		if ( $before === array() ) {
			$this->redirect( 'nothing_to_check' );
		}
		$after   = $this->lab->refresh();
		$changed = wp_json_encode( $before ) !== wp_json_encode( $after );
		$ready   = count( array_filter( $after, static fn( $item ) => ( $item['status'] ?? '' ) === 'ready' ) );
		$this->redirect( $ready > 0 ? 'checked_ready' : ( $changed ? 'checked_updated' : 'checked_no_change' ) );
	}

	public function decide(): void {
		$this->authorize( Capabilities::EDIT_CONTENT, 'wwb_seo_impact_decide' );
		$ok = $this->lab->decide(
			isset( $_POST['experiment_id'] ) ? sanitize_text_field( wp_unslash( $_POST['experiment_id'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
			isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
			isset( $_POST['decision_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['decision_note'] ) ) : '' // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		);
		$this->redirect( $ok ? 'decided' : 'decision_error' );
	}

	public function rollback(): void {
		$this->authorize( Capabilities::EDIT_CONTENT, 'wwb_seo_impact_rollback' );
		$result = $this->lab->rollback( isset( $_POST['experiment_id'] ) ? sanitize_text_field( wp_unslash( $_POST['experiment_id'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		$this->redirect( is_wp_error( $result ) ? 'rollback_error' : 'rolled_back' );
	}

	public function discard(): void {
		$this->authorize( Capabilities::EDIT_CONTENT, 'wwb_seo_impact_discard' );
		$result = $this->lab->discard( isset( $_POST['experiment_id'] ) ? sanitize_text_field( wp_unslash( $_POST['experiment_id'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by authorize() immediately above.
		$this->redirect( is_wp_error( $result ) ? 'discard_error' : 'discarded' );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$items  = $this->lab->experiments();
		$counts = array( 'active' => 0, 'ready' => 0, 'decided' => 0 );
		foreach ( $items as $item ) {
			$status = (string) ( $item['status'] ?? '' );
			if ( $status === 'ready' ) { ++$counts['ready']; }
			elseif ( $status === 'decided' ) { ++$counts['decided']; }
			else { ++$counts['active']; }
		}
		echo '<div class="wrap wwb-impact"><header class="wwb-impact-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'SEO Impact Lab', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Turn important SEO changes into evidence: plan the outcome, measure equal periods and remember what worked on this website.', 'wwb-seo-master' ) . '</p></div><form class="wwb-impact-check" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_impact_refresh">';
		wp_nonce_field( 'wwb_seo_impact_refresh' );
		if ( $items === array() ) {
			echo '<button class="button button-primary" disabled>' . esc_html__( 'Start an experiment first', 'wwb-seo-master' ) . '</button><small>' . esc_html__( 'Save a baseline below before checking progress.', 'wwb-seo-master' ) . '</small>';
		} else {
			/* translators: %d: Number of experiments that will be checked. */
			echo '<button class="button button-primary">' . esc_html( sprintf( _n( 'Check %d experiment', 'Check %d experiments', count( $items ), 'wwb-seo-master' ), count( $items ) ) ) . '</button><small>' . esc_html__( 'Looks for a new change or newly available evidence.', 'wwb-seo-master' ) . '</small>';
		}
		echo '</form></header>';
		WorkflowHelp::journey( 'impact' );
		WorkflowHelp::explainer( __( 'How to use Impact Lab', 'wwb-seo-master' ), __( 'Use it for an important metadata or content change when you want to learn from the result.', 'wwb-seo-master' ), __( 'WWB records the before state and compares equal measurement periods when evidence is available.', 'wwb-seo-master' ), __( 'You approve the change and decide whether the result is meaningful. Other events can still affect search performance.', 'wwb-seo-master' ), __( 'Choose one page and one outcome. Test one clear change rather than changing everything at once.', 'wwb-seo-master' ) );
		$this->notices();
		echo '<section class="wwb-impact-stats"><div><strong>' . esc_html( (string) $counts['active'] ) . '</strong><span>' . esc_html__( 'learning', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $counts['ready'] ) . '</strong><span>' . esc_html__( 'ready to decide', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $counts['decided'] ) . '</strong><span>' . esc_html__( 'decisions recorded', 'wwb-seo-master' ) . '</span></div><div class="' . ( $this->lab->connected() ? 'is-connected' : '' ) . '"><strong>' . esc_html( $this->lab->connected() ? __( 'Connected', 'wwb-seo-master' ) : __( 'Local', 'wwb-seo-master' ) ) . '</strong><span>' . esc_html__( 'evidence mode', 'wwb-seo-master' ) . '</span></div></section>';
		if ( current_user_can( Capabilities::EDIT_CONTENT ) ) { $this->planner(); }
		$this->experiments( $items );
		$this->memory();
		echo '</div>';
	}

	private function planner(): void {
		$posts = get_posts( array( 'post_type' => 'any', 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'modified', 'order' => 'DESC' ) );
		echo '<section class="wwb-impact-panel wwb-impact-planner"><div class="wwb-impact-heading"><span class="dashicons dashicons-superhero-alt"></span><div><span class="wwb-impact-eyebrow">' . esc_html__( 'Recommended for most users', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Let WWB recommend the improvement', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Choose a page and outcome. WWB analyzes it locally and prepares one reviewable metadata improvement. Nothing changes until you approve the preview.', 'wwb-seo-master' ) . '</p></div></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_impact_recommend">';
		wp_nonce_field( 'wwb_seo_impact_recommend' );
		echo '<div class="wwb-impact-form"><label><span>' . esc_html__( 'Content to improve', 'wwb-seo-master' ) . '</span><select name="post_id" required><option value="">' . esc_html__( 'Choose published content', 'wwb-seo-master' ) . '</option>';
		foreach ( $posts as $post ) { $type = get_post_type_object( $post->post_type ); $typeLabel = $type ? $type->labels->singular_name : $post->post_type; echo '<option value="' . esc_attr( (string) $post->ID ) . '">' . esc_html( get_the_title( $post ) ?: __( '(Untitled)', 'wwb-seo-master' ) ) . ' · ' . esc_html( $typeLabel ) . '</option>'; }
		echo '</select></label><label><span>' . esc_html__( 'Primary outcome', 'wwb-seo-master' ) . '</span><select name="goal"><option value="ctr">' . esc_html__( 'Improve click-through rate', 'wwb-seo-master' ) . '</option><option value="clicks">' . esc_html__( 'Increase organic clicks', 'wwb-seo-master' ) . '</option><option value="impressions">' . esc_html__( 'Increase search visibility', 'wwb-seo-master' ) . '</option><option value="position">' . esc_html__( 'Improve average position', 'wwb-seo-master' ) . '</option></select></label><label><span>' . esc_html__( 'Measurement window', 'wwb-seo-master' ) . '</span><select name="window"><option value="7">7 ' . esc_html__( 'days', 'wwb-seo-master' ) . '</option><option value="14">14 ' . esc_html__( 'days', 'wwb-seo-master' ) . '</option><option value="28" selected>28 ' . esc_html__( 'days', 'wwb-seo-master' ) . '</option></select></label></div><button type="submit" class="button button-primary button-large">' . esc_html__( 'Analyze and prepare preview', 'wwb-seo-master' ) . '</button></form><details class="wwb-impact-advanced"><summary>' . esc_html__( 'Advanced: test my own idea', 'wwb-seo-master' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_impact_create">';
		wp_nonce_field( 'wwb_seo_impact_create' );
		echo '<div class="wwb-impact-form"><label><span>' . esc_html__( 'Content ID', 'wwb-seo-master' ) . '</span><input type="number" name="post_id" required min="1"></label><label><span>' . esc_html__( 'Primary outcome', 'wwb-seo-master' ) . '</span><select name="goal"><option value="ctr">' . esc_html__( 'Improve click-through rate', 'wwb-seo-master' ) . '</option><option value="clicks">' . esc_html__( 'Increase organic clicks', 'wwb-seo-master' ) . '</option></select></label><input type="hidden" name="window" value="28"><label class="is-wide"><span>' . esc_html__( 'My hypothesis', 'wwb-seo-master' ) . '</span><textarea name="hypothesis" required></textarea></label></div><button class="button">' . esc_html__( 'Save manual baseline', 'wwb-seo-master' ) . '</button></form></details></section>';
	}

	private function experiments( array $items ): void {
		echo '<section class="wwb-impact-section"><header><div><span class="wwb-impact-eyebrow">' . esc_html__( 'Evidence pipeline', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Experiments and decisions', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'Equal before-and-after periods reduce guesswork. Search Console can still be affected by seasonality, competitors and search changes.', 'wwb-seo-master' ) . '</p></header><div class="wwb-impact-list">';
		if ( $items === array() ) { echo '<div class="wwb-impact-empty"><span class="dashicons dashicons-chart-line"></span><h3>' . esc_html__( 'Your first decision starts with a baseline', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Create a test above, make the planned change, and return here to follow the evidence.', 'wwb-seo-master' ) . '</p></div>'; }
		foreach ( $items as $item ) { $this->card( $item ); }
		echo '</div></section>';
	}

	private function card( array $item ): void {
		$status = (string) ( $item['status'] ?? 'awaiting_change' );
		$labels = array( 'proposal' => __( 'Ready for your review', 'wwb-seo-master' ), 'awaiting_change' => __( 'Waiting for change', 'wwb-seo-master' ), 'measuring' => __( 'Measuring', 'wwb-seo-master' ), 'needs_connection' => __( 'Google evidence needed', 'wwb-seo-master' ), 'unavailable' => __( 'Data unavailable', 'wwb-seo-master' ), 'ready' => __( 'Ready to decide', 'wwb-seo-master' ), 'decided' => __( 'Decision recorded', 'wwb-seo-master' ) );
		$result = is_array( $item['result'] ?? null ) ? $item['result'] : array();
		$edit   = get_edit_post_link( absint( $item['post_id'] ), 'raw' );
		echo '<article class="wwb-impact-card status-' . esc_attr( $status ) . '"><div class="wwb-impact-card-top"><div><span class="wwb-impact-status">' . esc_html( $labels[ $status ] ?? $status ) . '</span><h3>' . esc_html( (string) $item['title'] ) . '</h3><p class="wwb-impact-hypothesis">“' . esc_html( (string) $item['hypothesis'] ) . '”</p></div><div class="wwb-impact-goal"><small>' . esc_html__( 'Goal', 'wwb-seo-master' ) . '</small><strong>' . esc_html( $this->goalLabel( (string) $item['goal'] ) ) . '</strong><span>' . esc_html( (string) absint( $item['window'] ) ) . ' ' . esc_html__( 'day comparison', 'wwb-seo-master' ) . '</span></div></div>';
		if ( $status === 'proposal' ) { $this->proposal( $item ); echo '</article>'; return; }
		echo '<ol class="wwb-impact-timeline"><li class="is-done"><b>1</b><span>' . esc_html__( 'Baseline saved', 'wwb-seo-master' ) . '</span></li><li class="' . ( empty( $item['revision_id'] ) ? 'is-current' : 'is-done' ) . '"><b>2</b><span>' . esc_html__( 'Change detected', 'wwb-seo-master' ) . '</span></li><li class="' . ( in_array( $status, array( 'measuring', 'needs_connection', 'unavailable' ), true ) ? 'is-current' : ( in_array( $status, array( 'ready', 'decided' ), true ) ? 'is-done' : '' ) ) . '"><b>3</b><span>' . esc_html__( 'Evidence collected', 'wwb-seo-master' ) . '</span></li><li class="' . ( $status === 'ready' ? 'is-current' : ( $status === 'decided' ? 'is-done' : '' ) ) . '"><b>4</b><span>' . esc_html__( 'Decision', 'wwb-seo-master' ) . '</span></li></ol>';
		if ( $result !== array() ) {
			$verdict = (string) ( $result['verdict'] ?? 'uncertain' );
			/* translators: %s: Confidence label such as high, medium or low. */
			$confidence = sprintf( __( '%s confidence', 'wwb-seo-master' ), (string) $result['confidence'] );
			echo '<div class="wwb-impact-result verdict-' . esc_attr( $verdict ) . '"><div><small>' . esc_html__( 'Before', 'wwb-seo-master' ) . '</small><strong>' . esc_html( $this->formatMetric( (string) $item['goal'], (float) $result['before'] ) ) . '</strong></div><span class="dashicons dashicons-arrow-right-alt"></span><div><small>' . esc_html__( 'After', 'wwb-seo-master' ) . '</small><strong>' . esc_html( $this->formatMetric( (string) $item['goal'], (float) $result['after'] ) ) . '</strong></div><div class="wwb-impact-verdict"><small>' . esc_html__( 'Observed result', 'wwb-seo-master' ) . '</small><strong>' . esc_html( ucfirst( $verdict ) ) . '</strong><span>' . esc_html( $confidence ) . '</span></div></div>';
		}
		$fields = array_map( array( $this, 'fieldLabel' ), (array) ( $item['fields'] ?? array() ) );
		if ( $fields !== array() ) { echo '<p class="wwb-impact-changes"><strong>' . esc_html__( 'Change detected:', 'wwb-seo-master' ) . '</strong> ' . esc_html( implode( ', ', $fields ) ) . '</p>'; }
		echo '<div class="wwb-impact-actions">';
		if ( $status === 'awaiting_change' && $edit ) { echo '<a class="button button-primary" href="' . esc_url( $edit ) . '">' . esc_html__( 'Make the planned change', 'wwb-seo-master' ) . '</a>'; }
		if ( $status === 'needs_connection' ) { echo '<a class="button button-primary" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-v4-search-console', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Connect Search Console', 'wwb-seo-master' ) . '</a>'; }
		if ( $edit ) { echo '<a class="button" href="' . esc_url( $edit ) . '">' . esc_html__( 'Open content', 'wwb-seo-master' ) . '</a>'; }
		if ( $status !== 'decided' && current_user_can( Capabilities::EDIT_CONTENT ) ) { echo '<form class="wwb-impact-discard" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'' . esc_js( __( 'Cancel this experiment? Your page and SEO fields will not be changed.', 'wwb-seo-master' ) ) . '\');"><input type="hidden" name="action" value="wwb_seo_impact_discard"><input type="hidden" name="experiment_id" value="' . esc_attr( (string) $item['id'] ) . '">'; wp_nonce_field( 'wwb_seo_impact_discard' ); echo '<button class="button-link-delete">' . esc_html__( 'Cancel experiment', 'wwb-seo-master' ) . '</button></form>'; }
		echo '</div>';
		if ( $status === 'ready' && current_user_can( Capabilities::EDIT_CONTENT ) ) { $this->decisionForm( $item ); }
		if ( $status === 'decided' ) { echo '<div class="wwb-impact-decision"><strong>' . esc_html__( 'Decision:', 'wwb-seo-master' ) . ' ' . esc_html( ucfirst( (string) $item['decision'] ) ) . '</strong>' . ( ! empty( $item['decision_note'] ) ? '<p>' . esc_html( (string) $item['decision_note'] ) . '</p>' : '' ) . '</div>'; }
		echo '</article>';
	}

	private function decisionForm( array $item ): void {
		echo '<div class="wwb-impact-decide"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_impact_decide"><input type="hidden" name="experiment_id" value="' . esc_attr( (string) $item['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_impact_decide' );
		echo '<label><span>' . esc_html__( 'Record what you learned', 'wwb-seo-master' ) . '</span><textarea name="decision_note" rows="2" placeholder="' . esc_attr__( 'Optional context for the next person.', 'wwb-seo-master' ) . '"></textarea></label><div><button class="button button-primary" name="decision" value="keep">' . esc_html__( 'Keep change', 'wwb-seo-master' ) . '</button> <button class="button" name="decision" value="revise">' . esc_html__( 'Revise and retest', 'wwb-seo-master' ) . '</button> <button class="button" name="decision" value="wait">' . esc_html__( 'Wait for more data', 'wwb-seo-master' ) . '</button></div></form>';
		if ( $this->lab->rollbackAvailable( $item ) ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'' . esc_js( __( 'Restore the WWB SEO fields saved before this experiment?', 'wwb-seo-master' ) ) . '\');"><input type="hidden" name="action" value="wwb_seo_impact_rollback"><input type="hidden" name="experiment_id" value="' . esc_attr( (string) $item['id'] ) . '">'; wp_nonce_field( 'wwb_seo_impact_rollback' ); echo '<button class="button wwb-impact-rollback">' . esc_html__( 'Restore previous SEO fields', 'wwb-seo-master' ) . '</button></form>'; }
		echo '</div>';
	}

	private function proposal( array $item ): void {
		$proposal = is_array( $item['proposal'] ?? null ) ? $item['proposal'] : array();
		$analysis = is_array( $item['analysis'] ?? null ) ? $item['analysis'] : array();
		$unsafe   = absint( $analysis['predicted_score'] ?? 0 ) < absint( $analysis['score'] ?? 0 );
		$isExperiment = (string) ( $analysis['proposal_kind'] ?? '' ) === 'experiment';
		if ( $isExperiment ) { echo '<div class="wwb-impact-message is-info"><span class="dashicons dashicons-randomize"></span><div><strong>' . esc_html__( 'Strong foundation — test a different search result angle', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'The current metadata already passes the controllable checks. This is an optional experiment with another accurate title or description, designed to learn what earns more search engagement without lowering the local SEO score.', 'wwb-seo-master' ) . '</p></div></div>'; }
		echo '<div class="wwb-impact-proposal-summary"><div><small>' . esc_html__( 'Current local score', 'wwb-seo-master' ) . '</small><strong>' . esc_html( (string) absint( $analysis['score'] ?? 0 ) ) . '</strong></div><span class="dashicons dashicons-arrow-right-alt"></span><div><small>' . esc_html__( 'Estimated after checks', 'wwb-seo-master' ) . '</small><strong>' . esc_html( (string) absint( $analysis['predicted_score'] ?? 0 ) ) . '</strong></div><p>' . esc_html__( 'This estimate describes controllable checks, not guaranteed rankings.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form class="wwb-impact-proposal" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_impact_apply"><input type="hidden" name="experiment_id" value="' . esc_attr( (string) $item['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_impact_apply' );
		echo '<h4>' . esc_html__( 'Review every proposed change', 'wwb-seo-master' ) . '</h4><p>' . esc_html__( 'Only checked fields will be applied. The original values are saved for safe rollback.', 'wwb-seo-master' ) . '</p><div class="wwb-impact-proposal-fields">';
		foreach ( $proposal as $field => $values ) {
			echo '<label><span class="wwb-impact-proposal-check"><input type="checkbox" name="fields[]" value="' . esc_attr( (string) $field ) . '" checked> <strong>' . esc_html( $this->fieldLabel( (string) $field ) ) . '</strong></span><span class="wwb-impact-before"><small>' . esc_html__( 'Current', 'wwb-seo-master' ) . '</small>' . esc_html( (string) ( $values['before'] ?? '' ) ?: __( '(Not set)', 'wwb-seo-master' ) ) . '</span><span class="wwb-impact-after"><small>' . esc_html__( 'Proposed', 'wwb-seo-master' ) . '</small>' . esc_html( (string) ( $values['after'] ?? '' ) ) . '</span></label>';
		}
		echo '</div>';
		if ( $unsafe ) { echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'Approval blocked:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'This saved proposal would lower the controllable score. Discard it and run a new analysis with the corrected safeguards.', 'wwb-seo-master' ) . '</p></div>'; }
		echo '<div class="wwb-impact-proposal-actions"><button class="button button-primary button-large"' . ( $unsafe ? ' disabled' : '' ) . '>' . esc_html__( 'Approve selected changes and start measuring', 'wwb-seo-master' ) . '</button><span>' . esc_html__( 'Nothing is published until you click approve.', 'wwb-seo-master' ) . '</span></div></form><div class="wwb-impact-actions"><form class="wwb-impact-discard" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_impact_discard"><input type="hidden" name="experiment_id" value="' . esc_attr( (string) $item['id'] ) . '">';
		wp_nonce_field( 'wwb_seo_impact_discard' );
		echo '<button class="button-link-delete">' . esc_html__( 'Discard recommendation', 'wwb-seo-master' ) . '</button></form></div>';
	}

	private function memory(): void {
		$memory = $this->lab->memory();
		echo '<section class="wwb-impact-section wwb-impact-memory"><header><div><span class="wwb-impact-eyebrow">' . esc_html__( 'Decision memory', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'What this website is teaching you', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'WWB summarizes completed tests locally. It does not use your results to train a shared model.', 'wwb-seo-master' ) . '</p></header><div class="wwb-impact-memory-grid">';
		if ( $memory === array() ) { echo '<div class="wwb-impact-empty compact"><h3>' . esc_html__( 'The memory grows with every decision', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Complete and record a few focused experiments to reveal patterns unique to this website.', 'wwb-seo-master' ) . '</p></div>'; }
		foreach ( $memory as $goal => $data ) { echo '<div class="wwb-impact-memory-card"><span>' . esc_html( $this->goalLabel( $goal ) ) . '</span><strong>' . esc_html( (string) $data['tests'] ) . '</strong><small>' . esc_html__( 'completed tests', 'wwb-seo-master' ) . '</small><div><b class="positive">' . esc_html( (string) $data['positive'] ) . ' ' . esc_html__( 'positive', 'wwb-seo-master' ) . '</b><b class="uncertain">' . esc_html( (string) $data['uncertain'] ) . ' ' . esc_html__( 'uncertain', 'wwb-seo-master' ) . '</b><b class="negative">' . esc_html( (string) $data['negative'] ) . ' ' . esc_html__( 'negative', 'wwb-seo-master' ) . '</b></div></div>'; }
		echo '</div></section>';
	}

	private function goalLabel( string $goal ): string { return array( 'ctr' => __( 'Click-through rate', 'wwb-seo-master' ), 'clicks' => __( 'Organic clicks', 'wwb-seo-master' ), 'impressions' => __( 'Search visibility', 'wwb-seo-master' ), 'position' => __( 'Average position', 'wwb-seo-master' ) )[ $goal ] ?? $goal; }
	private function fieldLabel( string $field ): string { return ucwords( str_replace( array( 'post_', '_' ), array( '', ' ' ), $field ) ); }
	private function formatMetric( string $goal, float $value ): string { return $goal === 'ctr' ? number_format_i18n( $value * 100, 1 ) . '%' : number_format_i18n( $value, $goal === 'position' ? 1 : 0 ); }
	private function authorize( string $capability, string $nonce ): void { if ( ! current_user_can( $capability ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } check_admin_referer( $nonce ); }
	private function redirect( string $notice, array $extra = array() ): void { wp_safe_redirect( add_query_arg( array_merge( array( 'page' => 'wwb-seo-impact-lab', 'impact_notice' => $notice ), $extra ), admin_url( 'admin.php' ) ) ); exit; }
	private function storeFeedback( string $notice, int $postId, string $detail ): void {
		set_transient( 'wwb_seo_impact_feedback_' . get_current_user_id(), array( 'notice' => sanitize_key( $notice ), 'post_id' => absint( $postId ), 'detail' => sanitize_text_field( $detail ) ), 5 * MINUTE_IN_SECONDS );
	}
	private function notices(): void { $notice = isset( $_GET['impact_notice'] ) ? sanitize_key( wp_unslash( $_GET['impact_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice state.
		$postId   = isset( $_GET['impact_post'] ) ? absint( $_GET['impact_post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only result context.
		$detail   = '';
		$feedbackKey = 'wwb_seo_impact_feedback_' . get_current_user_id();
		$feedback = get_transient( $feedbackKey );
		if ( is_array( $feedback ) && ! empty( $feedback['notice'] ) ) {
			$notice = sanitize_key( (string) $feedback['notice'] ); $postId = absint( $feedback['post_id'] ?? 0 ); $detail = sanitize_text_field( (string) ( $feedback['detail'] ?? '' ) ); delete_transient( $feedbackKey );
		}
		$postTitle = $postId ? get_the_title( $postId ) : '';
		if ( $notice === 'already_strong' ) { echo '<section class="wwb-impact-feedback is-protected"><span class="dashicons dashicons-shield-alt"></span><div><span class="wwb-impact-eyebrow">' . esc_html__( 'Analysis complete · no change made', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'The existing metadata was protected', 'wwb-seo-master' ) . '</h2>' . ( $postTitle !== '' ? '<p><strong>' . esc_html( $postTitle ) . '</strong></p>' : '' ) . '<p>' . esc_html__( 'WWB did not find a replacement that was safely better according to the controllable checks. Your current title and description remain unchanged.', 'wwb-seo-master' ) . '</p><div class="wwb-impact-feedback-actions"><a class="button" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-content-quality', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Review content opportunities instead', 'wwb-seo-master' ) . '</a><a class="button" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-opportunities', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Open Next actions', 'wwb-seo-master' ) . '</a></div></div></section>'; return; }
		$messages = array( 'recommended' => __( 'Recommendation ready. Review the before-and-after preview below; nothing has changed yet.', 'wwb-seo-master' ), 'applied' => __( 'Approved fields applied. The original values are saved and measurement has started.', 'wwb-seo-master' ), 'created' => __( 'Baseline saved only. Nothing on the page was changed; make the planned change when you are ready.', 'wwb-seo-master' ), 'nothing_to_check' => __( 'Start an experiment and save its baseline before checking progress.', 'wwb-seo-master' ), 'checked_no_change' => __( 'Check complete. No new content or SEO-field change was found yet.', 'wwb-seo-master' ), 'checked_updated' => __( 'Check complete. Experiment progress was updated.', 'wwb-seo-master' ), 'checked_ready' => __( 'Check complete. At least one experiment is ready for a decision.', 'wwb-seo-master' ), 'decided' => __( 'Decision added to this website’s SEO memory.', 'wwb-seo-master' ), 'rolled_back' => __( 'Previous WWB SEO fields restored safely.', 'wwb-seo-master' ), 'discarded' => __( 'Experiment cancelled. Your page and SEO fields were not changed.', 'wwb-seo-master' ) ); if ( isset( $messages[ $notice ] ) ) { echo '<div class="wwb-impact-message is-success"><span class="dashicons dashicons-yes-alt"></span><strong>' . esc_html( $messages[ $notice ] ) . '</strong></div>'; } elseif ( str_contains( $notice, 'error' ) ) { echo '<div class="wwb-impact-message is-error"><span class="dashicons dashicons-warning"></span><div><strong>' . esc_html__( 'Analysis could not create a safe preview. The page was not changed.', 'wwb-seo-master' ) . '</strong>' . ( $detail !== '' ? '<p>' . esc_html( $detail ) . '</p>' : '<p>' . esc_html__( 'Please verify that the selected content is published and try again.', 'wwb-seo-master' ) . '</p>' ) . '</div></div>'; } }
}
