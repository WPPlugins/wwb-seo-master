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

// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Unslashed metadata arrays are allow-listed and sanitized by Meta and SchemaBuilder before storage.

use WildWebBuilder\SEOMaster\Analysis\Analyzer;
use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\SEORevisions;
use WildWebBuilder\SEOMaster\Core\SchemaBuilder;
use WildWebBuilder\SEOMaster\Core\SchemaDefaults;
use WildWebBuilder\SEOMaster\Core\ReleaseGuard;
use WildWebBuilder\SEOMaster\Analysis\InternalLinks;
use WildWebBuilder\SEOMaster\Analysis\ContentDocument;
use WildWebBuilder\SEOMaster\Analysis\SmartFinisher;
use WildWebBuilder\SEOMaster\AI\OpenAIClient;
use WildWebBuilder\SEOMaster\AI\Assistant;

final class Editor {
	private const QUICK_SNAPSHOT = '_wwb_seo_quick_optimizer_snapshot';
	public function __construct( private Meta $meta, private Analyzer $analyzer, private ?SchemaBuilder $schemaBuilder = null, private ?InternalLinks $internalLinks = null, private ?SmartFinisher $finisher = null, private ?OpenAIClient $aiClient = null, private ?SEORevisions $revisions = null, private ?SchemaDefaults $schemaDefaults = null, private ?ReleaseGuard $releaseGuard = null ) {
		$this->schemaBuilder ??= new SchemaBuilder();
		$this->internalLinks ??= new InternalLinks( $meta );
		$this->finisher      ??= new SmartFinisher( $meta, $analyzer, new ContentDocument() );
		$this->revisions     ??= new SEORevisions( $meta );
		$this->schemaDefaults ??= new SchemaDefaults( $this->schemaBuilder );
		$this->releaseGuard ??= new ReleaseGuard( $meta );
	}

	public function assets( string $hook ): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;}
		$screen = get_current_screen();
		if ( ! $screen || ! post_type_exists( $screen->post_type ) || ! is_post_type_viewable( $screen->post_type ) ) {
			return;}
		wp_enqueue_style( 'wwb-seo-live', plugins_url( 'assets/admin-live.css', WWBSEOMA_FILE ), array(), $this->assetVersion( 'assets/admin-live.css' ) );
		wp_enqueue_style( 'wwb-seo-release-guard', plugins_url( 'assets/admin-release-guard.css', WWBSEOMA_FILE ), array( 'wwb-seo-live' ), $this->assetVersion( 'assets/admin-release-guard.css' ) );
		wp_enqueue_script( 'wwb-seo-live', plugins_url( 'assets/admin-live.js', WWBSEOMA_FILE ), array( 'wp-data' ), $this->assetVersion( 'assets/admin-live.js' ), true );
		wp_enqueue_script( 'wwb-seo-schema', plugins_url( 'assets/admin-schema.js', WWBSEOMA_FILE ), array( 'wwb-seo-live' ), $this->assetVersion( 'assets/admin-schema.js' ), true );
		wp_enqueue_script( 'wwb-seo-finisher', plugins_url( 'assets/admin-finisher.js', WWBSEOMA_FILE ), array( 'wwb-seo-live' ), $this->assetVersion( 'assets/admin-finisher.js' ), true );
		wp_enqueue_script( 'wwb-seo-revisions', plugins_url( 'assets/admin-revisions.js', WWBSEOMA_FILE ), array(), $this->assetVersion( 'assets/admin-revisions.js' ), true );
		wp_enqueue_script( 'wwb-seo-release-guard', plugins_url( 'assets/admin-release-guard.js', WWBSEOMA_FILE ), array( 'wwb-seo-live' ), $this->assetVersion( 'assets/admin-release-guard.js' ), true );
		$canUseAi = current_user_can( Assistant::capability() );
		if ( $canUseAi ) {
			wp_enqueue_script( 'wwb-seo-ai', plugins_url( 'assets/admin-ai.js', WWBSEOMA_FILE ), array( 'wwb-seo-live', 'wp-data' ), $this->assetVersion( 'assets/admin-ai.js' ), true );}
		wp_enqueue_media();
		$post_url = get_permalink( get_the_ID() );
		wp_localize_script(
			'wwb-seo-live',
			'wwbSeoLive',
			array(
				'siteName'      => get_bloginfo( 'name' ),
				'homeUrl'       => home_url( '/' ),
				'postUrl'       => $post_url ? $post_url : home_url( '/' ),
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'aiNonce'       => $canUseAi ? wp_create_nonce( 'wwb_seo_ai' ) : '',
				'aiEnabled'     => $canUseAi && $this->aiClient ? ( ! empty( $this->aiClient->settings()['enabled'] ) && $this->aiClient->hasUsableProvider() ) : false,
				'aiSettingsUrl' => admin_url( 'admin.php?page=wwb-seo-ai' ),
				'autoAnalyze'   => filter_input( INPUT_GET, 'wwb_ai_analyze', FILTER_VALIDATE_BOOLEAN ) === true,
				'labels'        => array(
					'good'                   => __( 'Good', 'wwb-seo-master' ),
					'improve'                => __( 'Could be improved', 'wwb-seo-master' ),
					'poor'                   => __( 'Needs attention', 'wwb-seo-master' ),
					'passed'                 => __( 'Looks good', 'wwb-seo-master' ),
					'descriptionPlaceholder' => __( 'Add a meta description to preview it here.', 'wwb-seo-master' ),
					'copied'                 => __( 'Copied', 'wwb-seo-master' ),
					'allSaved'               => __( 'All page and SEO changes are saved.', 'wwb-seo-master' ),
					'justSaved'              => __( 'SEO changes saved.', 'wwb-seo-master' ),
					'savedDetail'            => __( 'WWB SEO is synchronized with the saved WordPress page.', 'wwb-seo-master' ),
					'unsaved'                => __( 'Page or SEO changes are not saved yet.', 'wwb-seo-master' ),
					'unsavedDetail'          => __( 'Review the highlighted fields, then use WordPress Update or Publish to keep the changes.', 'wwb-seo-master' ),
					'saving'                 => __( 'Saving page and SEO changes…', 'wwb-seo-master' ),
					'savingDetail'           => __( 'Keep this page open while WordPress finishes saving.', 'wwb-seo-master' ),
					'saveFailed'             => __( 'WordPress could not confirm the save.', 'wwb-seo-master' ),
					'saveFailedDetail'       => __( 'Your changes remain in the editor. Check the WordPress error and try Update again.', 'wwb-seo-master' ),
					'goToSave'               => __( 'Go to WordPress save button', 'wwb-seo-master' ),
					'finisherPending'        => __( 'Recommendations were added to the editor, but are not saved yet. Review them, then update the page.', 'wwb-seo-master' ),
					'finisherRestored'       => __( 'Previous metadata was restored in the editor, but is not saved yet. Update the page to keep it.', 'wwb-seo-master' ),
					'finisherSaved'          => __( 'The selected SEO recommendations were saved with the page.', 'wwb-seo-master' ),
					'appliedPending'         => __( 'Applied — update page to save', 'wwb-seo-master' ),
					'aiPending'              => __( 'Selected AI improvements are in the editor, but are not saved yet. Review them, then update the page.', 'wwb-seo-master' ),
					'aiSaved'                => __( 'The selected AI improvements were saved with the page.', 'wwb-seo-master' ),
					'ready'                  => __( 'Ready', 'wwb-seo-master' ),
					'incomplete'             => __( 'Needs attention', 'wwb-seo-master' ),
					'optional'               => __( 'Optional', 'wwb-seo-master' ),
					'suggestions'            => __( 'suggestions', 'wwb-seo-master' ),
					'noSuggestions'          => __( 'No open suggestions', 'wwb-seo-master' ),
				),
			)
		);
		wp_localize_script(
			'wwb-seo-release-guard',
			'wwbSeoReleaseGuard',
			array(
				'baseline' => $this->releaseGuard->baseline( get_the_ID() ),
				'blocking' => $this->releaseGuard->settings()['blocking'],
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'wwb_seo_release_guard_override' ),
				'postId' => get_the_ID(),
				'confirm' => __( 'Release Guard found serious SEO changes. Publish or update anyway?', 'wwb-seo-master' ),
				'approved' => __( 'Approved for the next save attempt.', 'wwb-seo-master' ),
			)
		);
		wp_localize_script(
			'wwb-seo-revisions',
			'wwbSeoRevisions',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'wwb_seo_restore_revision' ),
				'postId'         => get_the_ID(),
				'confirmRestore' => __( 'Restore this SEO version? The current SEO values will be saved as a new revision.', 'wwb-seo-master' ),
				'restoring'      => __( 'Restoring SEO version…', 'wwb-seo-master' ),
				'failed'         => __( 'The SEO version could not be restored.', 'wwb-seo-master' ),
			)
		);
	}

	public function listAssets( string $hook ): void {
		if ( $hook !== 'edit.php' || ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! post_type_exists( $screen->post_type ) || ! is_post_type_viewable( $screen->post_type ) ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-quick-optimizer', plugins_url( 'assets/admin-quick-optimizer.css', WWBSEOMA_FILE ), array(), $this->assetVersion( 'assets/admin-quick-optimizer.css' ) );
		wp_enqueue_script( 'wwb-seo-quick-optimizer', plugins_url( 'assets/admin-quick-optimizer.js', WWBSEOMA_FILE ), array(), $this->assetVersion( 'assets/admin-quick-optimizer.js' ), true );
		wp_localize_script(
			'wwb-seo-quick-optimizer',
			'wwbSeoQuickOptimizer',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'wwb_seo_quick_optimizer' ),
				'analyze'   => __( 'Check safe potential', 'wwb-seo-master' ),
				'analyzing' => __( 'Analyzing...', 'wwb-seo-master' ),
				'improving' => __( 'Improving...', 'wwb-seo-master' ),
				'undoing'   => __( 'Restoring...', 'wwb-seo-master' ),
				'current'   => __( 'Now:', 'wwb-seo-master' ),
				'potential' => __( 'Potential:', 'wwb-seo-master' ),
				'estimated' => __( 'Estimated after checks', 'wwb-seo-master' ),
				'improve'   => __( 'Improve SEO', 'wwb-seo-master' ),
				'undo'      => __( 'Undo', 'wwb-seo-master' ),
				'done'      => __( 'SEO improved', 'wwb-seo-master' ),
				'noChange'  => __( 'This page already has the strongest safe automatic result.', 'wwb-seo-master' ),
				'noAutomatic' => __( 'No safe automatic changes are available for this page.', 'wwb-seo-master' ),
				'needsReview' => __( 'Needs review', 'wwb-seo-master' ),
				'reviewContent' => __( 'Review content', 'wwb-seo-master' ),
				/* translators: %d: Current SEO score from 0 to 100. */
				'scoreLabel' => __( 'Current SEO score: %d out of 100', 'wwb-seo-master' ),
				'allPassed' => __( 'All core checks passed.', 'wwb-seo-master' ),
				'failed'    => __( 'The request could not be completed. Please try again.', 'wwb-seo-master' ),
			)
		);
	}

	/** Use file changes to prevent stale optimized admin assets after updates. */
	private function assetVersion( string $relativePath ): string {
		$modified = filemtime( WWBSEOMA_DIR . $relativePath );
		return $modified ? WWBSEOMA_VERSION . '.' . $modified : WWBSEOMA_VERSION;
	}

	public function boxes(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			return;
		}
		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
			add_meta_box( 'wwb_seo_v4', 'WWB SEO Master', array( $this, 'render' ), $type, 'normal', 'high' );
		}
	}

	public function columns(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;
		}
		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( $this, 'addScoreColumn' ) );
			add_action( "manage_{$type}_posts_custom_column", array( $this, 'renderScoreColumn' ), 10, 2 );
		}
	}

	public function addScoreColumn( array $columns ): array {
		$columns['wwb_seo_score'] = __( 'WWB SEO', 'wwb-seo-master' );
		return $columns;
	}

	public function renderScoreColumn( string $column, int $postId ): void {
		if ( $column !== 'wwb_seo_score' ) {
			return;}
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post ) {
			echo '&mdash;';
			return;}
		$score      = $this->analyzer->score( $this->analyzer->analyze( $post ) );
		$scoreClass = $score >= 80 ? 'is-good' : ( $score >= 50 ? 'is-review' : 'is-poor' );
		/* translators: %d: Current SEO score from 0 to 100. */
		$scoreLabel = sprintf( __( 'Current SEO score: %d out of 100', 'wwb-seo-master' ), $score );
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) || ! current_user_can( 'edit_post', $postId ) ) {
			echo '<span class="wwb-seo-list-score ' . esc_attr( $scoreClass ) . '" aria-label="' . esc_attr( $scoreLabel ) . '"><strong>' . esc_html( (string) $score ) . '</strong><small>/100</small></span>';
			return;
		}
		$aiReady = $this->aiClient && $this->aiClient->hasUsableProvider() && ! empty( $this->aiClient->settings()['enabled'] ) && current_user_can( Assistant::capability() );
		$aiUrl   = add_query_arg( 'wwb_ai_analyze', '1', get_edit_post_link( $postId, 'raw' ) ?: '' ) . '#wwb-seo-ai-assistant';
		echo '<div class="wwb-seo-quick" data-post-id="' . esc_attr( (string) $postId ) . '"><div class="wwb-seo-quick-head"><span class="wwb-seo-list-score ' . esc_attr( $scoreClass ) . '" aria-label="' . esc_attr( $scoreLabel ) . '"><strong>' . esc_html( (string) $score ) . '</strong><small>/100</small></span><div class="wwb-seo-quick-actions"><button type="button" class="button button-small wwb-seo-quick-analyze">' . esc_html__( 'Check safe potential', 'wwb-seo-master' ) . '</button>';
		if ( $aiReady ) {
			echo '<a class="button button-small wwb-seo-quick-ai" href="' . esc_url( $aiUrl ) . '">' . esc_html__( 'Improve with AI', 'wwb-seo-master' ) . '</a>';
		} elseif ( current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			echo '<a class="button-link wwb-seo-quick-ai-setup" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-ai' ) ) . '">' . esc_html__( 'Set up AI', 'wwb-seo-master' ) . '</a>';
		}
		echo '</div><span class="spinner"></span></div><div class="wwb-seo-quick-result" role="status" aria-live="polite"></div></div>';
	}

	public function quickAnalyze(): void {
		$post = $this->authorizeQuickRequest();
		$result = $this->finisher->recommendation( $post );
		$plan = $this->quickPlan( $post, $result );
		wp_send_json_success(
			array(
				'current'   => (int) $result['score'],
				'potential' => max( (int) $result['score'], (int) $plan['prediction']['score'] ),
				'canImprove' => $plan['changes'] !== array(),
				'automaticChanges' => count( $plan['changes'] ),
				'remaining' => count( $plan['prediction']['remaining'] ),
				'remainingSummary' => $this->remainingSummary( count( $plan['prediction']['remaining'] ) ),
				'reasons'   => array_values( array_map( static fn( $check ) => sanitize_text_field( (string) ( $check['recommendation'] ?? '' ) ), array_slice( $plan['prediction']['remaining'], 0, 3 ) ) ),
				'editUrl'   => get_edit_post_link( $post, 'raw' ) ?: '',
			)
		);
	}

	public function quickApply(): void {
		$post       = $this->authorizeQuickRequest();
		$before     = $this->revisions->snapshot( $post->ID );
		$result     = $this->finisher->recommendation( $post );
		$plan       = $this->quickPlan( $post, $result );
		if ( $plan['changes'] === array() ) {
			wp_send_json_error( array( 'message' => __( 'No safe automatic changes are available for this page.', 'wwb-seo-master' ) ), 409 );
		}
		foreach ( $plan['changes'] as $field => $value ) {
			$this->meta->set( $post->ID, $field, $value );
		}
		$after = $this->revisions->snapshot( $post->ID );
		if ( $before === $after ) {
			wp_send_json_error( array( 'message' => __( 'No safe automatic changes are available for this page.', 'wwb-seo-master' ) ), 409 );
		}
		update_post_meta( $post->ID, self::QUICK_SNAPSHOT, array( 'user_id' => get_current_user_id(), 'created' => time(), 'values' => $before ) );
		$this->revisions->record( $post->ID, $before, $after, 'quick_optimizer', __( 'Applied from the page-list SEO quick optimizer.', 'wwb-seo-master' ) );
		$this->analyzer->invalidate( $post->ID );
		$current = $this->analyzer->score( $this->analyzer->analyze( $post ) );
		$updated = $this->finisher->recommendation( $post );
		$updatedPlan = $this->quickPlan( $post, $updated );
		wp_send_json_success( array( 'previous' => (int) $result['score'], 'current' => $current, 'changed' => array_keys( $this->revisions->changes( $before, $after ) ), 'canUndo' => true, 'remaining' => count( $updatedPlan['prediction']['remaining'] ), 'remainingSummary' => $this->remainingSummary( count( $updatedPlan['prediction']['remaining'] ) ), 'editUrl' => get_edit_post_link( $post, 'raw' ) ?: '' ) );
	}

	private function quickPlan( \WP_Post $post, array $result ): array {
		$package = is_array( $result['packages']['recommended'] ?? null ) ? $result['packages']['recommended'] : array();
		$checks = $this->analyzer->analyze( $post );
		$failed = array();
		foreach ( $checks as $check ) {
			if ( is_array( $check ) && empty( $check['passed'] ) ) {
				$failed[ (string) ( $check['id'] ?? '' ) ] = true;
			}
		}
		$current = array(
			'focus_keyword' => $this->meta->get( $post->ID, 'focus_keyword' ),
			'title' => $this->meta->get( $post->ID, 'title', get_the_title( $post ) ),
			'description' => $this->meta->get( $post->ID, 'description' ),
			'og_title' => $this->meta->get( $post->ID, 'og_title' ),
			'og_description' => $this->meta->get( $post->ID, 'og_description' ),
			'og_image' => $this->meta->get( $post->ID, 'og_image' ),
		);
		$changes = array();
		foreach ( array( 'focus_keyword', 'description', 'og_title', 'og_description', 'og_image' ) as $field ) {
			$proposed = is_scalar( $package[ $field ] ?? null ) ? trim( (string) $package[ $field ] ) : '';
			if ( $current[ $field ] === '' && $proposed !== '' ) {
				$changes[ $field ] = $proposed;
			}
		}
		$proposedTitle = is_scalar( $package['title'] ?? null ) ? trim( (string) $package['title'] ) : '';
		$storedTitle = $this->meta->get( $post->ID, 'title' );
		if ( $proposedTitle !== '' && ( $storedTitle === '' || isset( $failed['focus.in_title'] ) ) && $proposedTitle !== $current['title'] ) {
			$changes['title'] = $proposedTitle;
		}
		if ( $this->meta->get( $post->ID, 'schema_type' ) === '' ) {
			$changes['schema_type'] = $this->schemaDefaults->typeForPost( $post );
		}
		$focus = (string) ( $changes['focus_keyword'] ?? $current['focus_keyword'] );
		if ( $this->meta->get( $post->ID, 'primary_topic' ) === '' && $focus !== '' ) {
			$changes['primary_topic'] = $focus;
		}
		$effective = $current;
		foreach ( $changes as $field => $value ) {
			if ( array_key_exists( $field, $effective ) ) {
				$effective[ $field ] = $value;
			}
		}
		return array( 'changes' => $changes, 'prediction' => $this->finisher->prediction( $checks, $effective ) );
	}

	private function remainingSummary( int $count ): string {
		/* translators: %d: Number of SEO checks that need attention. */
		return sprintf( _n( '%d SEO check needs attention.', '%d SEO checks need attention.', $count, 'wwb-seo-master' ), $count );
	}

	public function quickUndo(): void {
		$post     = $this->authorizeQuickRequest();
		$snapshot = get_post_meta( $post->ID, self::QUICK_SNAPSHOT, true );
		if ( ! is_array( $snapshot ) || ! is_array( $snapshot['values'] ?? null ) ) {
			wp_send_json_error( array( 'message' => __( 'The quick-optimization backup is no longer available.', 'wwb-seo-master' ) ), 404 );
		}
		$current = $this->revisions->snapshot( $post->ID );
		foreach ( Meta::FIELDS as $field ) {
			$this->meta->set( $post->ID, $field, $snapshot['values'][ $field ] ?? '' );
		}
		$restored = $this->revisions->snapshot( $post->ID );
		$this->revisions->record( $post->ID, $current, $restored, 'restore', __( 'Undid the page-list SEO quick optimization.', 'wwb-seo-master' ) );
		delete_post_meta( $post->ID, self::QUICK_SNAPSHOT );
		$this->analyzer->invalidate( $post->ID );
		wp_send_json_success( array( 'current' => $this->analyzer->score( $this->analyzer->analyze( $post ) ) ) );
	}

	private function authorizeQuickRequest(): \WP_Post {
		check_ajax_referer( 'wwb_seo_quick_optimizer', 'nonce' );
		$postId = absint( $_POST['post_id'] ?? 0 );
		if ( $postId < 1 || ! current_user_can( Capabilities::EDIT_CONTENT ) || ! current_user_can( 'edit_post', $postId ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot optimize this page.', 'wwb-seo-master' ) ), 403 );
		}
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post || ! is_post_type_viewable( $post->post_type ) ) {
			wp_send_json_error( array( 'message' => __( 'Page not found.', 'wwb-seo-master' ) ), 404 );
		}
		return $post;
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( 'wwb_seo_v4_save', 'wwb_seo_v4_nonce' );
		echo '<input type="hidden" name="wwb_seo_change_source" value="manual">';
		$just_saved = $this->request_shows_successful_save( $post );
		$checks     = $this->analyzer->analyze( $post );
		$score      = $this->analyzer->score( $checks );
		[$scoreLabel, $scoreColor] = $this->scorePresentation( $score );
		echo '<div class="wwb-seo-v4-editor" data-post-url="' . esc_url( get_permalink( $post ) ) . '" data-just-saved="' . ( $just_saved ? '1' : '0' ) . '">';
		echo '<header class="wwb-editor-hero"><div><span class="wwb-editor-eyebrow">' . esc_html__( 'Editor Experience 2.0', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'SEO publishing readiness', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Prepare search, social, structured data and internal links in one focused workflow.', 'wwb-seo-master' ) . '</p></div><div class="wwb-readiness-score" style="--wwb-score-color:' . esc_attr( $scoreColor ) . '"><strong><span data-wwb-readiness-score>' . esc_html( (string) $score ) . '</span><small>/100</small></strong><span data-wwb-readiness-label>' . esc_html( $scoreLabel ) . '</span></div></header>';
		$this->render_save_state( $post, $just_saved );
		echo '<div class="wwb-editor-status-grid" aria-label="' . esc_attr__( 'Publishing readiness by area', 'wwb-seo-master' ) . '">';
		foreach ( array(
			'search' => array( 'search', __( 'Search', 'wwb-seo-master' ) ),
			'social' => array( 'share', __( 'Social', 'wwb-seo-master' ) ),
			'schema' => array( 'editor-code', __( 'Schema', 'wwb-seo-master' ) ),
			'links'  => array( 'admin-links', __( 'Links', 'wwb-seo-master' ) ),
		) as $area => $status ) {
			echo '<button type="button" class="wwb-editor-status" data-wwb-open-panel="' . esc_attr( $area ) . '"><span class="dashicons dashicons-' . esc_attr( $status[0] ) . '"></span><span><strong>' . esc_html( $status[1] ) . '</strong><small data-wwb-area-status="' . esc_attr( $area ) . '">' . esc_html__( 'Review', 'wwb-seo-master' ) . '</small></span><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></button>';
		}
		echo '</div>';
		echo '<nav class="wwb-editor-tabs" role="tablist" aria-label="' . esc_attr__( 'SEO editor sections', 'wwb-seo-master' ) . '">';
		foreach ( array(
			'overview' => __( 'Overview', 'wwb-seo-master' ),
			'search'   => __( 'Search', 'wwb-seo-master' ),
			'social'   => __( 'Social', 'wwb-seo-master' ),
			'schema'   => __( 'Schema', 'wwb-seo-master' ),
			'links'    => __( 'Links', 'wwb-seo-master' ),
			'advanced' => __( 'Advanced', 'wwb-seo-master' ),
		) as $panel => $label ) {
			$active = $panel === 'overview';
			echo '<button type="button" role="tab" id="wwb-tab-' . esc_attr( $panel ) . '" aria-controls="wwb-panel-' . esc_attr( $panel ) . '" aria-selected="' . ( $active ? 'true' : 'false' ) . '" tabindex="' . ( $active ? '0' : '-1' ) . '" data-wwb-tab="' . esc_attr( $panel ) . '">' . esc_html( $label ) . '</button>';
		}
		echo '</nav><div class="wwb-editor-panels">';

		echo '<section class="wwb-editor-panel" id="wwb-panel-overview" role="tabpanel" aria-labelledby="wwb-tab-overview" data-wwb-panel="overview">';
		echo '<div class="wwb-panel-heading"><div><span>' . esc_html__( 'Start here', 'wwb-seo-master' ) . '</span><h3>' . esc_html__( 'Improve this page', 'wwb-seo-master' ) . '</h3></div><p>' . esc_html__( 'Review the score, apply one safe improvement package, then save the page.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="wwb-score-card"><div class="wwb-score-ring" style="--wwb-score-color:' . esc_attr( $scoreColor ) . '"><span class="wwb-score-value">' . esc_html( (string) $score ) . '</span><small>/100</small></div><div><strong class="wwb-score-label">' . esc_html( $scoreLabel ) . '</strong><p>' . esc_html__( 'The score summarizes core technical checks. Blue recommendations such as title length, content depth and link opportunities are advisory and do not reduce the score.', 'wwb-seo-master' ) . '</p></div></div>';
		$this->renderFinisher( $post );
		if ( current_user_can( Assistant::capability() ) ) {
			$this->renderAiAssistant( $post );
		}
		$this->renderReleaseGuard();
		echo '<details class="wwb-audit-details"><summary><strong>' . esc_html__( 'Explainable audit', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'View all checks', 'wwb-seo-master' ) . '</span></summary><ul>';
		foreach ( $checks as $check ) {
			$symbol = $check['passed'] ? '✓' : '•';
			echo '<li data-check-id="' . esc_attr( $check['id'] ) . '" data-severity="' . esc_attr( $check['severity'] ) . '" data-recommendation="' . esc_attr( $check['recommendation'] ) . '"><strong><span class="wwb-check-symbol">' . esc_html( $symbol ) . '</span> ' . esc_html( $check['label'] ?? $check['id'] ) . '</strong>: <span class="wwb-check-message">' . esc_html( $check['passed'] ? __( 'Looks good', 'wwb-seo-master' ) : $check['recommendation'] ) . '</span> <small>(<span class="wwb-check-observed">' . esc_html( (string) $check['observed'] ) . '</span>)</small></li>';
		}
		echo '</ul><p><small>' . esc_html__( 'The live result is advisory. The saved audit is recalculated on the server when the page is saved.', 'wwb-seo-master' ) . '</small></p></details>';
		$this->renderRevisions( $post );
		echo '</section>';

		echo '<section class="wwb-editor-panel" id="wwb-panel-search" role="tabpanel" aria-labelledby="wwb-tab-search" data-wwb-panel="search" hidden><div class="wwb-panel-heading"><div><span>' . esc_html__( 'Search result', 'wwb-seo-master' ) . '</span><h3>' . esc_html__( 'Search appearance', 'wwb-seo-master' ) . '</h3></div><p>' . esc_html__( 'Write a clear promise for searchers and preview it while you work.', 'wwb-seo-master' ) . '</p></div>';
		$cornerstone = $this->meta->get( $post->ID, 'cornerstone' ) === '1';
		echo '<div class="wwb-important-content"><label><input type="checkbox" name="wwb_seo[cornerstone]" value="1" ' . checked( $cornerstone, true, false ) . '><span><strong>' . esc_html__( 'Important content', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Mark this as one of the pages you most want visitors and search engines to find. WWB will prioritize it in content and internal-link reviews.', 'wwb-seo-master' ) . '</small></span></label></div>';
		$businessValue = max( 1, min( 5, absint( $this->meta->get( $post->ID, 'business_value', $cornerstone ? '5' : '3' ) ) ) );
		echo '<p class="wwb-field"><label><strong>' . esc_html__( 'Business value', 'wwb-seo-master' ) . '</strong><br><select name="wwb_seo[business_value]">';
		foreach ( array( 1 => __( '1 — Supporting content', 'wwb-seo-master' ), 2 => __( '2 — Low business value', 'wwb-seo-master' ), 3 => __( '3 — Normal page', 'wwb-seo-master' ), 4 => __( '4 — Important lead or service page', 'wwb-seo-master' ), 5 => __( '5 — Critical revenue or conversion page', 'wwb-seo-master' ) ) as $value => $label ) {
			echo '<option value="' . esc_attr( (string) $value ) . '" ' . selected( $businessValue, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label><span class="description">' . esc_html__( 'Used only to rank recommendations. It does not change metadata, content or rankings by itself.', 'wwb-seo-master' ) . '</span></p>';
		$this->input( $post, 'focus_keyword', __( 'Focus phrase', 'wwb-seo-master' ), array(), __( 'Choose one natural phrase that describes the page’s main search intent. Do not force it into every paragraph.', 'wwb-seo-master' ) );
		$this->input( $post, 'primary_topic', __( 'Primary topic', 'wwb-seo-master' ), array( 'maxlength' => '120' ), __( 'Describe the page’s main subject in a short, natural phrase. This helps content, AI-readiness and keyword-map reviews agree on the same topic.', 'wwb-seo-master' ) );
		echo '<p class="wwb-field"><label><strong>' . esc_html__( 'Search intent', 'wwb-seo-master' ) . '</strong><br><select name="wwb_seo[search_intent]">';
		$currentIntent = $this->meta->get( $post->ID, 'search_intent' );
		foreach ( array( '' => __( 'Choose intent', 'wwb-seo-master' ), 'informational' => __( 'Informational', 'wwb-seo-master' ), 'commercial' => __( 'Commercial research', 'wwb-seo-master' ), 'transactional' => __( 'Transactional', 'wwb-seo-master' ), 'navigational' => __( 'Navigational', 'wwb-seo-master' ), 'local' => __( 'Local', 'wwb-seo-master' ) ) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $currentIntent, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label><span class="description">' . esc_html__( 'Choose what a visitor most likely wants to accomplish. WWB can recommend this in the whole-page optimization.', 'wwb-seo-master' ) . '</span></p>';
		$this->input( $post, 'title', __( 'SEO title', 'wwb-seo-master' ), array( 'maxlength' => '120' ), __( 'Aim for a clear, unique title. Roughly 35–60 characters often display well, but accuracy matters more than hitting an exact length.', 'wwb-seo-master' ) );
		$this->textarea( $post, 'description', __( 'Meta description', 'wwb-seo-master' ), array( 'maxlength' => '320' ), __( 'Summarize the page accurately and explain its value. Roughly 120–160 characters often fit common snippets, but search engines may show more, less or different text.', 'wwb-seo-master' ) );
		echo '<div class="wwb-preview-toolbar"><strong>' . esc_html__( 'Google preview', 'wwb-seo-master' ) . '</strong><div role="group" aria-label="' . esc_attr__( 'Preview device', 'wwb-seo-master' ) . '"><button type="button" class="button button-small is-active" data-wwb-device="desktop">' . esc_html__( 'Desktop', 'wwb-seo-master' ) . '</button><button type="button" class="button button-small" data-wwb-device="mobile">' . esc_html__( 'Mobile', 'wwb-seo-master' ) . '</button></div></div>';
		echo '<div class="wwb-serp-preview" data-device="desktop"><div class="wwb-serp-site"><span class="wwb-serp-favicon">W</span><span><strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong><small class="wwb-preview-url">' . esc_html( get_permalink( $post ) ) . '</small></span></div><div class="wwb-preview-title">' . esc_html( $this->meta->get( $post->ID, 'title', get_the_title( $post ) ) ) . '</div><div class="wwb-preview-description" title="' . esc_attr( $this->meta->get( $post->ID, 'description' ) ) . '">' . esc_html( $this->meta->get( $post->ID, 'description', __( 'Add a meta description to preview it here.', 'wwb-seo-master' ) ) ) . '</div></div><p class="description wwb-preview-note">' . esc_html__( 'The preview may show only two lines, like a search result. The complete metadata remains visible and editable in the field above.', 'wwb-seo-master' ) . '</p>';
		echo '</section>';

		echo '<section class="wwb-editor-panel" id="wwb-panel-social" role="tabpanel" aria-labelledby="wwb-tab-social" data-wwb-panel="social" hidden><div class="wwb-panel-heading"><div><span>' . esc_html__( 'Social preview', 'wwb-seo-master' ) . '</span><h3>' . esc_html__( 'Social sharing', 'wwb-seo-master' ) . '</h3></div><p>' . esc_html__( 'Control how the page looks when people share it. Empty fields safely reuse your search metadata.', 'wwb-seo-master' ) . '</p></div>';
		$this->input( $post, 'og_title', __( 'Open Graph title', 'wwb-seo-master' ), array( 'maxlength' => '120' ), __( 'Use a clear social title, or leave this empty to reuse the SEO title.', 'wwb-seo-master' ) );
		$this->textarea( $post, 'og_description', __( 'Open Graph description', 'wwb-seo-master' ), array( 'maxlength' => '320' ), __( 'Use an accurate social summary, or leave this empty to reuse the meta description.', 'wwb-seo-master' ) );
		$this->input( $post, 'og_image', __( 'Open Graph image URL', 'wwb-seo-master' ), array( 'type' => 'url' ), __( 'Recommended image: 1200 × 630 pixels, crawlable and representative of the page.', 'wwb-seo-master' ) );
		echo '<div class="wwb-social-preview"><img class="wwb-social-image" alt="" hidden><div><small class="wwb-social-domain">' . esc_html( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) . '</small><strong class="wwb-social-title">' . esc_html( $this->meta->get( $post->ID, 'og_title', $this->meta->get( $post->ID, 'title', get_the_title( $post ) ) ) ) . '</strong><p class="wwb-social-description">' . esc_html( $this->meta->get( $post->ID, 'og_description', $this->meta->get( $post->ID, 'description' ) ) ) . '</p></div></div>';
		echo '</section>';

		echo '<section class="wwb-editor-panel" id="wwb-panel-schema" role="tabpanel" aria-labelledby="wwb-tab-schema" data-wwb-panel="schema" hidden>';
		$this->renderSchemaBuilder( $post );
		echo '<details><summary><strong>' . esc_html__( 'Citation-ready content helpers', 'wwb-seo-master' ) . '</strong></summary><p>' . esc_html__( 'These shortcodes always produce visible HTML. FAQ and how-to markup is added only when the matching visible content is present.', 'wwb-seo-master' ) . '</p><p><code>[wwbseo_answer]...[/wwbseo_answer]</code></p><p><code>[wwbseo_faq question="A real question?"]A factual answer.[/wwbseo_faq]</code></p><p><code>[wwbseo_howto title="How to do it"]' . esc_html__( "First step\nSecond step\nThird step", 'wwb-seo-master' ) . '[/wwbseo_howto]</code></p></details></section>';

		echo '<section class="wwb-editor-panel" id="wwb-panel-links" role="tabpanel" aria-labelledby="wwb-tab-links" data-wwb-panel="links" hidden>';
		$this->renderLinkSuggestions( $post );
		echo '</section>';

		echo '<section class="wwb-editor-panel" id="wwb-panel-advanced" role="tabpanel" aria-labelledby="wwb-tab-advanced" data-wwb-panel="advanced" hidden><div class="wwb-panel-heading"><div><span>' . esc_html__( 'Expert controls', 'wwb-seo-master' ) . '</span><h3>' . esc_html__( 'Advanced', 'wwb-seo-master' ) . '</h3></div><p>' . esc_html__( 'Use these controls only when the page needs a different canonical or indexing directive.', 'wwb-seo-master' ) . '</p></div>';
		$this->input( $post, 'canonical', __( 'Canonical URL', 'wwb-seo-master' ), array( 'type' => 'url' ), __( 'Leave empty to use the page URL. Set this only when another URL is the preferred version of substantially duplicate content.', 'wwb-seo-master' ) );
		echo '<p><label><strong>' . esc_html__( 'Robots', 'wwb-seo-master' ) . '</strong><br><select name="wwb_seo[robots]"><option value="">' . esc_html__( 'Site default', 'wwb-seo-master' ) . '</option>';
		$robots = $this->meta->get( $post->ID, 'robots' );
		foreach ( array( 'index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow' ) as $value ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $robots, $value, false ) . '>' . esc_html( $value ) . '</option>';
		}
		echo '</select></label></p></section></div></div>';
	}

	private function renderReleaseGuard(): void {
		echo '<section class="wwb-release-guard" data-wwb-release-guard><header><div><span class="dashicons dashicons-shield"></span><div><strong>' . esc_html__( 'SEO Release Guard', 'wwb-seo-master' ) . '</strong><small data-wwb-guard-summary>' . esc_html__( 'Watching for SEO regressions before Update or Publish.', 'wwb-seo-master' ) . '</small></div></div><span class="wwb-guard-state is-ready" data-wwb-guard-state>' . esc_html__( 'Ready', 'wwb-seo-master' ) . '</span></header><div class="wwb-guard-issues" data-wwb-guard-issues hidden></div><div class="wwb-guard-block" data-wwb-guard-block hidden><p><strong>' . esc_html__( 'Explicit approval required', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'An administrator selected one or more triggered rules for additional protection.', 'wwb-seo-master' ) . '</p><button type="button" class="button button-primary" data-wwb-guard-approve>' . esc_html__( 'I understand — allow next save', 'wwb-seo-master' ) . '</button></div></section>';
	}

	public function save( int $postId ): void {
		if ( wp_is_post_revision( $postId ) || wp_is_post_autosave( $postId ) ) {
			return; }
		if ( ! isset( $_POST['wwb_seo_v4_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wwb_seo_v4_nonce'] ) ), 'wwb_seo_v4_save' ) ) {
			return; }
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) || ! current_user_can( 'edit_post', $postId ) ) {
			return; }
		$data = isset( $_POST['wwb_seo'] ) && is_array( $_POST['wwb_seo'] ) ? wp_unslash( $_POST['wwb_seo'] ) : array();
		$before = $this->revisions->snapshot( $postId );
		if ( ! empty( $_POST['wwb_finisher_applied'] ) ) {
			$this->finisher->storeSnapshot( $postId );}
		foreach ( Meta::FIELDS as $field ) {
			if ( $field === 'cornerstone' ) {
				$this->meta->set( $postId, $field, empty( $data[ $field ] ) ? '' : '1' );
			} elseif ( array_key_exists( $field, $data ) ) {
				$this->meta->set( $postId, $field, $data[ $field ] ); }
		}
		$type        = isset( $data['schema_type'] ) ? sanitize_text_field( (string) $data['schema_type'] ) : 'WebPage';
		$schemaInput = isset( $_POST['wwb_schema'] ) && is_array( $_POST['wwb_schema'] ) ? wp_unslash( $_POST['wwb_schema'] ) : array();
		$schemaData  = $this->schemaBuilder->sanitize( $type, $schemaInput );
		$schemaData  = array_filter( $schemaData, static fn( mixed $value ): bool => $value !== '' && $value !== array() );
		$this->meta->set( $postId, 'schema_data', (string) wp_json_encode( $schemaData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		$source = sanitize_key( wp_unslash( $_POST['wwb_seo_change_source'] ?? 'manual' ) );
		$note   = sanitize_text_field( wp_unslash( $_POST['wwb_seo_revision_note'] ?? '' ) );
		$this->revisions->record( $postId, $before, $this->revisions->snapshot( $postId ), $source, $note );
		$this->analyzer->invalidate( $postId );
		update_option( 'wwb_seo_review_milestone', 1, false );
	}

	public function restoreRevision(): void {
		check_ajax_referer( 'wwb_seo_restore_revision', 'nonce' );
		$postId     = absint( $_POST['post_id'] ?? 0 );
		$revisionId = sanitize_text_field( wp_unslash( $_POST['revision_id'] ?? '' ) );
		if ( $postId < 1 || ! current_user_can( Capabilities::EDIT_CONTENT ) || ! current_user_can( 'edit_post', $postId ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to restore SEO versions for this content.', 'wwb-seo-master' ) ), 403 );}
		$result = $this->revisions->restore( $postId, $revisionId );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 404 );}
		$this->analyzer->invalidate( $postId );
		wp_send_json_success( array( 'message' => __( 'SEO version restored.', 'wwb-seo-master' ) ) );
	}

	private function renderRevisions( \WP_Post $post ): void {
		$history = $this->revisions->history( $post->ID );
		$labels  = array(
			'title'          => __( 'SEO title', 'wwb-seo-master' ),
			'description'    => __( 'Meta description', 'wwb-seo-master' ),
			'focus_keyword'  => __( 'Focus phrase', 'wwb-seo-master' ),
			'canonical'      => __( 'Canonical URL', 'wwb-seo-master' ),
			'robots'         => __( 'Robots', 'wwb-seo-master' ),
			'og_title'       => __( 'Social title', 'wwb-seo-master' ),
			'og_description' => __( 'Social description', 'wwb-seo-master' ),
			'og_image'       => __( 'Social image', 'wwb-seo-master' ),
			'schema_type'    => __( 'Schema type', 'wwb-seo-master' ),
			'schema_data'    => __( 'Schema fields', 'wwb-seo-master' ),
			'schema_json'    => __( 'Custom schema JSON', 'wwb-seo-master' ),
			'cornerstone'    => __( 'Important content', 'wwb-seo-master' ),
		);
		$sources = array(
			'manual'         => __( 'Manual edit', 'wwb-seo-master' ),
			'smart_finisher' => __( 'Recommended page improvements', 'wwb-seo-master' ),
			'ai'             => __( 'AI optimization', 'wwb-seo-master' ),
			'migration'      => __( 'Migration', 'wwb-seo-master' ),
			'restore'        => __( 'Restored version', 'wwb-seo-master' ),
			'bulk'           => __( 'Bulk edit', 'wwb-seo-master' ),
		);
		echo '<details class="wwb-seo-revisions"><summary><strong>' . esc_html__( 'SEO change history', 'wwb-seo-master' ) . '</strong> <span>(' . esc_html( (string) count( $history ) ) . ')</span></summary>';
		echo '<p>' . esc_html__( 'WWB stores up to 20 SEO versions for this page. Add an optional note before saving to remember why the change was made.', 'wwb-seo-master' ) . '</p>';
		echo '<p><label><strong>' . esc_html__( 'Change note', 'wwb-seo-master' ) . '</strong><br><input class="widefat" name="wwb_seo_revision_note" maxlength="160" placeholder="' . esc_attr__( 'Example: Updated title after Search Console review', 'wwb-seo-master' ) . '"></label></p>';
		echo '<div class="wwb-seo-revision-status" role="status" aria-live="polite"></div>';
		if ( $history === array() ) {
			echo '<p><em>' . esc_html__( 'No SEO changes have been recorded yet.', 'wwb-seo-master' ) . '</em></p></details>';
			return;}
		foreach ( $history as $revision ) {
			$user    = get_userdata( absint( $revision['user_id'] ?? 0 ) );
			$author  = $user instanceof \WP_User ? $user->display_name : __( 'System', 'wwb-seo-master' );
			$created = get_date_from_gmt( (string) $revision['created'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
			$source  = $sources[ $revision['source'] ?? '' ] ?? __( 'SEO change', 'wwb-seo-master' );
			$changes = $this->revisions->changes( $revision['before'], $revision['after'] );
			echo '<details class="wwb-seo-revision"><summary><strong>' . esc_html( $source ) . '</strong> — ' . esc_html( $created ) . ' · ' . esc_html( $author ) . '</summary>';
			if ( ! empty( $revision['note'] ) ) {
				echo '<p><em>' . esc_html( (string) $revision['note'] ) . '</em></p>';}
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Field', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Before', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'After', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
			foreach ( $changes as $field => $values ) {
				$before = $values['before'] !== '' ? wp_html_excerpt( $values['before'], 160, '…' ) : __( 'Not set', 'wwb-seo-master' );
				$after  = $values['after'] !== '' ? wp_html_excerpt( $values['after'], 160, '…' ) : __( 'Not set', 'wwb-seo-master' );
				echo '<tr><th>' . esc_html( $labels[ $field ] ?? $field ) . '</th><td>' . esc_html( $before ) . '</td><td>' . esc_html( $after ) . '</td></tr>';}
			echo '</tbody></table><p><button type="button" class="button wwb-seo-revision-restore" data-revision-id="' . esc_attr( (string) $revision['id'] ) . '">' . esc_html__( 'Restore this version', 'wwb-seo-master' ) . '</button></p></details>';
		}
		echo '</details>';
	}

	/**
	 * Render persistent save feedback inside the SEO editor.
	 *
	 * @param \WP_Post $post       Post being edited.
	 * @param bool     $just_saved Whether WordPress confirmed a save on this request.
	 */
	private function render_save_state( \WP_Post $post, bool $just_saved ): void {
		$title  = $just_saved ? __( 'SEO changes saved.', 'wwb-seo-master' ) : __( 'All page and SEO changes are saved.', 'wwb-seo-master' );
		$detail = __( 'Changes in this panel are stored only when you use WordPress Update or Publish.', 'wwb-seo-master' );
		if ( $just_saved ) {
			$modified = get_post_modified_time( get_option( 'time_format' ), false, $post, true );
			/* translators: %s: Local time when WordPress saved the page. */
			$detail = sprintf( __( 'WordPress confirmed the save at %s.', 'wwb-seo-master' ), $modified );
		}
		echo '<div class="wwb-save-state" data-state="saved"><span class="wwb-save-state-icon dashicons dashicons-saved" aria-hidden="true"></span><span class="wwb-save-state-copy" role="status" aria-live="polite" aria-atomic="true"><strong>' . esc_html( $title ) . '</strong><small>' . esc_html( $detail ) . '</small></span><button type="button" class="button button-small wwb-save-state-action" hidden>' . esc_html__( 'Go to WordPress save button', 'wwb-seo-master' ) . '</button></div>';
	}

	/**
	 * Check WordPress' read-only redirect message for a confirmed post save.
	 *
	 * @param \WP_Post $post Post being edited.
	 * @return bool Whether the request represents a successful save.
	 */
	private function request_shows_successful_save( \WP_Post $post ): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only WordPress post-update message used only for save feedback.
		$message = isset( $_GET['message'] ) && is_scalar( $_GET['message'] ) ? absint( wp_unslash( $_GET['message'] ) ) : 0;
		$post_id = isset( $_GET['post'] ) && is_scalar( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		return $post_id === $post->ID && in_array( $message, array( 1, 6, 10 ), true );
	}

	private function renderFinisher( \WP_Post $post ): void {
		$result   = $this->finisher->recommendation( $post );
		$snapshot = $this->finisher->snapshot( $post->ID );
		$fields   = array(
			'focus_keyword'  => __( 'Focus phrase', 'wwb-seo-master' ),
			'title'          => __( 'SEO title', 'wwb-seo-master' ),
			'description'    => __( 'Meta description', 'wwb-seo-master' ),
			'og_title'       => __( 'Social title', 'wwb-seo-master' ),
			'og_description' => __( 'Social description', 'wwb-seo-master' ),
			'og_image'       => __( 'Social image', 'wwb-seo-master' ),
			'canonical'      => __( 'Canonical URL', 'wwb-seo-master' ),
			'robots'         => __( 'Robots', 'wwb-seo-master' ),
			'schema_type'    => __( 'Schema type', 'wwb-seo-master' ),
		);
		echo '<details class="wwb-finisher"><summary><span><span class="wwb-finisher-kicker">' . esc_html__( 'Recommended page improvements', 'wwb-seo-master' ) . '</span><strong>' . esc_html( $result['verdict'] ) . '</strong></span><span class="wwb-finisher-open">' . esc_html__( 'Review recommendations', 'wwb-seo-master' ) . '</span></summary><div class="wwb-finisher-body"><p>' . esc_html( $result['summary'] ) . ' ' . esc_html__( 'Recommendations are based only on this page and never guarantee rankings.', 'wwb-seo-master' ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Confidence:', 'wwb-seo-master' ) . '</strong> ' . esc_html( ucfirst( (string) $result['confidence'] ) ) . '</p>';
		if ( $result['reasons'] !== array() ) {
			echo '<details><summary>' . esc_html__( 'Why this verdict?', 'wwb-seo-master' ) . '</summary><ul>';
			foreach ( $result['reasons'] as $reason ) {
				echo '<li>' . esc_html( $reason ) . '</li>';
			}echo '</ul></details>';}
		echo '<fieldset class="wwb-finisher-modes"><legend>' . esc_html__( 'Choose an approach', 'wwb-seo-master' ) . '</legend>';
		foreach ( array(
			'safe'        => array( __( 'Safe improvement', 'wwb-seo-master' ), __( 'Preserves existing wording and fills clear gaps.', 'wwb-seo-master' ) ),
			'recommended' => array( __( 'Recommended', 'wwb-seo-master' ), __( 'Creates a complete, accurate metadata package.', 'wwb-seo-master' ) ),
			'maximum'     => array( __( 'Maximum optimization', 'wwb-seo-master' ), __( 'Uses the clearest relevant heading and applies every selected field.', 'wwb-seo-master' ) ),
		) as $mode => $copy ) {
			echo '<label><input type="radio" name="wwb_finisher_mode" value="' . esc_attr( $mode ) . '" ' . checked( $mode, 'recommended', false ) . '> <strong>' . esc_html( $copy[0] ) . '</strong><span>' . esc_html( $copy[1] ) . '</span></label>';}
		echo '</fieldset><div class="wwb-finisher-table"><table class="widefat striped"><thead><tr><th class="check-column"><input type="checkbox" class="wwb-finisher-select-all" checked aria-label="' . esc_attr__( 'Select all recommendations', 'wwb-seo-master' ) . '"></th><th>' . esc_html__( 'Field', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Current', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Recommended', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		foreach ( $fields as $field => $label ) {
			$current = $this->meta->get( $post->ID, $field );
			/* translators: %s: SEO field label. */
			$applyLabel = sprintf( __( 'Apply %s', 'wwb-seo-master' ), $label );
			echo '<tr data-finisher-field="' . esc_attr( $field ) . '"><th class="check-column"><input type="checkbox" class="wwb-finisher-select" checked aria-label="' . esc_attr( $applyLabel ) . '"></th><th>' . esc_html( $label ) . '</th><td class="wwb-finisher-current">' . esc_html( $current !== '' ? $current : __( 'Not set', 'wwb-seo-master' ) ) . '</td><td class="wwb-finisher-recommended"></td></tr>';
		}
		echo '</tbody></table></div><input type="hidden" name="wwb_finisher_applied" value="0">';
		wp_add_inline_script(
			'wwb-seo-finisher',
			'window.wwbSeoFinisherData = ' . wp_json_encode(
				array(
					'packages' => $result['packages'],
					'snapshot' => $snapshot['values'] ?? array(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			) . ';',
			'before'
		);
		echo '<p class="wwb-finisher-actions"><button type="button" class="button button-primary wwb-finisher-apply">' . esc_html__( 'Add selected recommendations to editor', 'wwb-seo-master' ) . '</button><span class="wwb-finisher-selected-count" aria-live="polite"></span>';
		if ( ! empty( $snapshot['values'] ) ) {
			/* translators: %s: Date and time when the metadata snapshot was saved. */
			$snapshotLabel = sprintf( __( 'Snapshot saved %s', 'wwb-seo-master' ), (string) ( $snapshot['created'] ?? '' ) );
			echo ' <button type="button" class="button wwb-finisher-restore">' . esc_html__( 'Restore previous metadata', 'wwb-seo-master' ) . '</button> <small>' . esc_html( $snapshotLabel ) . '</small>';
		}
		echo '</p><div class="notice notice-warning inline wwb-finisher-notice" hidden><p role="status" aria-live="polite">' . esc_html__( 'Recommendations were added to the editor, but are not saved yet. Review them, then update the page.', 'wwb-seo-master' ) . '</p></div></div></details>';
	}

	private function renderAiAssistant( \WP_Post $post ): void {
		$ready = $this->aiClient && $this->aiClient->hasUsableProvider() && ! empty( $this->aiClient->settings()['enabled'] );
		if ( ! $ready ) {
			echo '<details id="wwb-seo-ai-assistant" class="wwb-ai-assistant wwb-ai-unavailable"><summary><span><span class="wwb-finisher-kicker">' . esc_html__( 'Optional AI assistant', 'wwb-seo-master' ) . '</span><strong>' . esc_html__( 'Optimize with AI', 'wwb-seo-master' ) . '</strong></span><span class="wwb-ai-setup-state">' . esc_html__( 'Not configured', 'wwb-seo-master' ) . '</span></summary><div class="wwb-ai-unavailable-body"><p>' . esc_html__( 'Enable the assistant and configure a WordPress AI connector or an OpenAI fallback key when you want AI suggestions.', 'wwb-seo-master' ) . '</p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-ai' ) ) . '">' . esc_html__( 'Open AI settings', 'wwb-seo-master' ) . '</a></div></details>';
			return;
		}
		echo '<section id="wwb-seo-ai-assistant" class="wwb-ai-assistant" data-post-id="' . esc_attr( (string) $post->ID ) . '"><div class="wwb-ai-heading"><div><span class="wwb-finisher-kicker">' . esc_html__( 'Whole-page AI optimization', 'wwb-seo-master' ) . '</span><h3>' . esc_html__( 'Optimize the whole page', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Get one editable recommendation package for search metadata, social sharing, page topic, search intent, schema and useful content opportunities. Nothing changes until you approve it.', 'wwb-seo-master' ) . '</p></div><div class="wwb-ai-badges"><span>SEO</span><span>AIO</span><span>GEO</span><span>AEO</span></div></div>';
		echo '<div class="wwb-ai-evidence-mode"><div><strong>' . esc_html__( 'Evidence-driven strategy', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'WWB combines the saved page with available read-only Search Console queries. It never invents search volume or ranking data.', 'wwb-seo-master' ) . '</p></div><label><input type="checkbox" class="wwb-ai-competitor-research"> <span><strong>' . esc_html__( 'Include live competitor research', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Optional: allows the configured AI provider to search the web and inspect current competitor patterns. Results require human review.', 'wwb-seo-master' ) . '</small></span></label></div>';
		echo '<div class="wwb-ai-start"><button type="button" class="button button-primary button-hero wwb-ai-analyze">' . esc_html__( 'Recommend everything for this page', 'wwb-seo-master' ) . '</button><span class="spinner"></span><span class="wwb-ai-status" role="status" aria-live="polite"></span><small>' . esc_html__( 'Save or update the page first so AI reads the latest content.', 'wwb-seo-master' ) . '</small></div>';
		echo '<div class="wwb-ai-results" hidden><div class="wwb-ai-progress" aria-label="' . esc_attr__( 'Optimization steps', 'wwb-seo-master' ) . '"><span class="is-complete">1. ' . esc_html__( 'Analyze', 'wwb-seo-master' ) . '</span><span class="is-active">2. ' . esc_html__( 'Review and edit', 'wwb-seo-master' ) . '</span><span>3. ' . esc_html__( 'Apply', 'wwb-seo-master' ) . '</span><span>4. ' . esc_html__( 'Save page', 'wwb-seo-master' ) . '</span></div><div class="wwb-ai-score-comparison"></div><div class="wwb-ai-toolbar"><div><strong>' . esc_html__( 'Your complete page package', 'wwb-seo-master' ) . '</strong><span class="wwb-ai-selected-count"></span></div><label><input type="checkbox" class="wwb-ai-select-all" checked> ' . esc_html__( 'Select all safe changes', 'wwb-seo-master' ) . '</label></div><p class="wwb-ai-edit-help">' . esc_html__( 'Edit any proposed value directly below. Uncheck anything you do not want to use.', 'wwb-seo-master' ) . '</p><div class="wwb-ai-suggestions"></div><div class="wwb-ai-protected"><span class="dashicons dashicons-lock"></span><div><strong>' . esc_html__( 'Indexing stays protected', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'AI does not change robots directives or canonical URLs. Schema types are suggested, but factual schema details must come from information you verify.', 'wwb-seo-master' ) . '</p></div></div><div class="wwb-ai-insights"></div><div class="wwb-ai-actions"><button type="button" class="button button-primary button-hero wwb-ai-apply-save">' . esc_html__( 'Apply selected and save page', 'wwb-seo-master' ) . '</button><button type="button" class="button wwb-ai-apply">' . esc_html__( 'Apply without saving', 'wwb-seo-master' ) . '</button><button type="button" class="button wwb-ai-undo" hidden>' . esc_html__( 'Undo applied changes', 'wwb-seo-master' ) . '</button><button type="button" class="button-link wwb-ai-reanalyze">' . esc_html__( 'Run analysis again', 'wwb-seo-master' ) . '</button></div><div class="wwb-ai-safety"><span class="dashicons dashicons-shield"></span><p><strong>' . esc_html__( 'You stay in control.', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'Every proposed value is editable. WordPress saves the approved package with the page and keeps its normal revision and permission checks.', 'wwb-seo-master' ) . '</p></div></div></section>';
	}

	private function input( \WP_Post $post, string $field, string $label, array $attributes = array(), string $help = '' ): void {
		$attributes = array_merge( array( 'type' => 'text' ), $attributes );
		echo '<p class="wwb-field" data-field="' . esc_attr( $field ) . '"><label><strong>' . esc_html( $label ) . '</strong><br><input class="widefat" name="wwb_seo[' . esc_attr( $field ) . ']" value="' . esc_attr( $this->meta->get( $post->ID, $field ) ) . '"';
		foreach ( $attributes as $name => $value ) {
			echo ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';}
		echo '></label>' . ( $help !== '' ? '<span class="description">' . esc_html( $help ) . '</span>' : '' ) . '<small class="wwb-char-count" aria-live="polite"></small></p>';
	}

	private function textarea( \WP_Post $post, string $field, string $label, array $attributes = array(), string $help = '' ): void {
		echo '<p class="wwb-field" data-field="' . esc_attr( $field ) . '"><label><strong>' . esc_html( $label ) . '</strong><br><textarea class="widefat" name="wwb_seo[' . esc_attr( $field ) . ']"';
		foreach ( $attributes as $name => $value ) {
			echo ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';}
		echo '>' . esc_textarea( $this->meta->get( $post->ID, $field ) ) . '</textarea></label>' . ( $help !== '' ? '<span class="description">' . esc_html( $help ) . '</span>' : '' ) . '<small class="wwb-char-count" aria-live="polite"></small></p>';
	}

	private function scorePresentation( int $score ): array {
		if ( $score >= 80 ) {
			return array( __( 'Good', 'wwb-seo-master' ), '#16833b' );}
		if ( $score >= 50 ) {
			return array( __( 'Could be improved', 'wwb-seo-master' ), '#b26200' );}
		return array( __( 'Needs attention', 'wwb-seo-master' ), '#c62828' );
	}

	private function renderSchemaBuilder( \WP_Post $post ): void {
		$types    = $this->schemaBuilder->types();
		$fallback = $this->schemaDefaults->typeForPost( $post );
		$current  = $this->meta->get( $post->ID, 'schema_type', $fallback );
		if ( ! isset( $types[ $current ] ) ) {
			$current = 'WebPage';}
		$data   = $this->schemaBuilder->data( $post->ID );
		$errors = $this->schemaBuilder->validate( $current, $this->schemaBuilder->resolvedData( $post->ID, $current, $data, $this->meta->get( $post->ID, 'title', get_the_title( $post ) ) ) );
		echo '<section class="wwb-schema-builder" id="wwb-seo-guided-schema"><h3>' . esc_html__( 'Guided schema builder', 'wwb-seo-master' ) . '</h3>';
		echo '<p>' . esc_html__( 'Choose the type that best matches the main visible content. Required fields must be complete before WWB SEO publishes the selected structured-data node.', 'wwb-seo-master' ) . '</p>';
		echo '<p class="wwb-schema-inheritance"><strong>' . esc_html__( 'Enter business details once:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'Reusable values from Schema defaults are inherited automatically. Leave a field empty to use the site default, or enter a value to override it only on this page.', 'wwb-seo-master' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-schema-defaults' ) ) . '">' . esc_html__( 'Manage site defaults', 'wwb-seo-master' ) . '</a></p>';
		echo '<p><label><strong>' . esc_html__( 'Main schema type', 'wwb-seo-master' ) . '</strong><br><select class="wwb-schema-type" name="wwb_seo[schema_type]">';
		foreach ( $types as $type => $definition ) {
			$suffix = $definition['google'] ? __( ' — Google rich-result type', 'wwb-seo-master' ) : __( ' — semantic type', 'wwb-seo-master' );
			echo '<option value="' . esc_attr( $type ) . '" ' . selected( $current, $type, false ) . '>' . esc_html( $definition['label'] . $suffix ) . '</option>';
		}
		echo '</select></label></p>';
		/* translators: %d: Number of required schema fields that need attention. */
		$schemaStatus = $errors === array() ? __( 'Schema is complete', 'wwb-seo-master' ) : sprintf( __( '%d required field(s) need attention', 'wwb-seo-master' ), count( $errors ) );
		echo '<div class="wwb-schema-status ' . ( $errors === array() ? 'is-complete' : 'is-incomplete' ) . '" aria-live="polite"><strong>' . esc_html( $schemaStatus ) . '</strong><span>' . esc_html__( ' Complete markup can make a page eligible, but Google never guarantees a rich result.', 'wwb-seo-master' ) . '</span></div>';
		foreach ( $types as $type => $definition ) {
			$active = $type === $current;
			$typeDefaults = $this->schemaDefaults->dataForType( $type );
			echo '<fieldset class="wwb-schema-panel" data-schema-panel="' . esc_attr( $type ) . '" ' . ( $active ? '' : 'hidden' ) . '><legend class="screen-reader-text">' . esc_html( $definition['label'] ) . '</legend>';
			echo '<p class="description">' . esc_html( $definition['description'] ) . '</p>';
			if ( $definition['fields'] === array() ) {
				echo '<p>' . esc_html__( 'No additional fields are needed. WWB SEO uses the page title, description, canonical URL and site graph automatically.', 'wwb-seo-master' ) . '</p>';}
			foreach ( $definition['fields'] as $key => $field ) {
				$value    = $data[ $key ] ?? ( $field['type'] === 'lines' ? array() : '' );
				$value    = is_array( $value ) ? implode( "\n", $value ) : (string) $value;
				$required = ! empty( $field['required'] );
				$defaultValue = $typeDefaults[ $key ] ?? ( $field['type'] === 'lines' ? array() : '' );
				$defaultText  = is_array( $defaultValue ) ? implode( "\n", $defaultValue ) : (string) $defaultValue;
				echo '<div class="wwb-schema-field" data-schema-field="' . esc_attr( $key ) . '" data-required="' . ( $required ? '1' : '0' ) . '" data-default-value="' . esc_attr( $defaultText ) . '"><label><strong>' . esc_html( $field['label'] ) . '</strong> <span class="wwb-schema-requirement">' . esc_html( $required ? __( 'Required', 'wwb-seo-master' ) : __( 'Recommended', 'wwb-seo-master' ) ) . '</span><br>';
				$disabled = disabled( $active, false, false );
				if ( $field['type'] === 'textarea' || $field['type'] === 'lines' ) {
					echo '<textarea class="widefat" rows="' . ( $field['type'] === 'lines' ? '5' : '3' ) . '" name="wwb_schema[' . esc_attr( $key ) . ']"' . ( isset( $field['maxlength'] ) ? ' maxlength="' . esc_attr( (string) $field['maxlength'] ) . '"' : '' ) . esc_attr( $disabled ) . '>' . esc_textarea( $value ) . '</textarea>';
				} elseif ( $field['type'] === 'select' ) {
					echo '<select name="wwb_schema[' . esc_attr( $key ) . ']"' . esc_attr( $disabled ) . '><option value="">' . esc_html__( 'Choose…', 'wwb-seo-master' ) . '</option>';
					foreach ( $field['choices'] as $choice => $label ) {
						echo '<option value="' . esc_attr( $choice ) . '" ' . selected( $value, $choice, false ) . '>' . esc_html( $label ) . '</option>';}
					echo '</select>';
				} else {
					$isCoordinate = in_array( $key, array( 'latitude', 'longitude' ), true );
					$inputType    = $isCoordinate ? 'text' : ( in_array( $field['type'], array( 'url', 'email', 'number', 'datetime-local' ), true ) ? $field['type'] : 'text' );
					echo '<span class="wwb-schema-control"><input class="widefat" type="' . esc_attr( $inputType ) . '" name="wwb_schema[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"';
					if ( $field['type'] === 'number' ) {
						echo $isCoordinate ? ' inputmode="decimal" autocomplete="off"' : ' step="any"';
					}
					echo ( isset( $field['maxlength'] ) ? ' maxlength="' . esc_attr( (string) $field['maxlength'] ) . '"' : '' ) . ( isset( $field['placeholder'] ) ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '' ) . esc_attr( $disabled ) . '>';
					if ( in_array( $key, array( 'image', 'logo', 'thumbnail_url' ), true ) ) {
						echo '<button type="button" class="button wwb-schema-media"' . ( $active ? '' : ' disabled' ) . '>' . esc_html__( 'Choose image', 'wwb-seo-master' ) . '</button>';}
					echo '</span>';
				}
				echo '</label><p class="description">' . esc_html( $field['description'] ) . '</p>';
				if ( $defaultText !== '' ) {
					echo '<p class="description wwb-schema-default-value"><strong>' . esc_html__( 'Site default:', 'wwb-seo-master' ) . '</strong> ' . esc_html( str_replace( "\n", ', ', $defaultText ) ) . '</p>';
				}
				echo '<small class="wwb-schema-counter"></small><div class="wwb-schema-error"></div></div>';
			}
			echo '</fieldset>';
		}
		$canonical = $this->meta->get( $post->ID, 'canonical', get_permalink( $post ) );
		$preview   = $this->schemaBuilder->node( $post->ID, $current, $data, $canonical, $this->meta->get( $post->ID, 'title', get_the_title( $post ) ), $this->meta->get( $post->ID, 'description' ) );
		echo '<details class="wwb-schema-preview"><summary>' . esc_html__( 'Generated schema node preview', 'wwb-seo-master' ) . '</summary><p class="description">' . esc_html__( 'This preview shows the saved main node. Save the page after editing fields to refresh it. The public graph also connects the site, organization, page and breadcrumbs.', 'wwb-seo-master' ) . '</p><pre>' . esc_html( (string) wp_json_encode( $preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) . '</pre></details>';
		echo '<details class="wwb-schema-advanced"><summary>' . esc_html__( 'Advanced: custom JSON-LD override', 'wwb-seo-master' ) . '</summary><p class="description">' . esc_html__( 'Experts only. Valid custom JSON-LD replaces the complete generated graph for this page. Leave empty to use the guided builder.', 'wwb-seo-master' ) . '</p>';
		$this->textarea( $post, 'schema_json', __( 'Custom JSON-LD', 'wwb-seo-master' ), array( 'rows' => '8' ) );
		echo '</details><p><a href="https://search.google.com/test/rich-results" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open Google Rich Results Test', 'wwb-seo-master' ) . ' <span aria-hidden="true">↗</span></a></p></section>';
	}

	private function renderLinkSuggestions( \WP_Post $post ): void {
		$outbound = $this->internalLinks->suggestions( $post, 6 );
		$inbound  = $this->internalLinks->inboundSuggestions( $post, 6 );
		echo '<section class="wwb-link-suggestions"><div class="wwb-link-heading"><div><span class="wwb-link-kicker">' . esc_html__( 'Local recommendations', 'wwb-seo-master' ) . '</span><h3>' . esc_html__( 'Smart internal links', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Build useful paths between related pages. WWB excludes existing links, noindex content, redirected URLs and pages with an external canonical.', 'wwb-seo-master' ) . '</p></div><span class="wwb-link-count">' . esc_html( (string) ( count( $outbound ) + count( $inbound ) ) ) . ' ' . esc_html__( 'suggestions', 'wwb-seo-master' ) . '</span></div>';
		echo '<div class="wwb-link-direction"><h4><span class="dashicons dashicons-redo"></span>' . esc_html__( 'Link from this page', 'wwb-seo-master' ) . '</h4><p class="description">' . esc_html__( 'Destinations that fit the topic of the page you are editing.', 'wwb-seo-master' ) . '</p>';
		$this->renderLinkList( $outbound, false );
		echo '</div><div class="wwb-link-direction"><h4><span class="dashicons dashicons-undo"></span>' . esc_html__( 'Find pages that can link here', 'wwb-seo-master' ) . '</h4><p class="description">' . esc_html__( 'Relevant source pages you can edit to create a contextual link back to this page.', 'wwb-seo-master' ) . '</p>';
		$this->renderLinkList( $inbound, true );
		echo '</div><p class="description wwb-link-safety">' . esc_html__( 'Nothing is inserted automatically. Review the context, then copy the URL or ready-made link and place it where it genuinely helps the reader.', 'wwb-seo-master' ) . '</p></section>';
	}

	private function renderLinkList( array $suggestions, bool $inbound ): void {
		if ( $suggestions === array() ) {
			echo '<div class="wwb-link-empty">' . esc_html__( 'No strong unused suggestions found yet.', 'wwb-seo-master' ) . '</div>';
			return;
		}
		echo '<ul>';
		foreach ( $suggestions as $suggestion ) {
			$linkHtml = '<a href="' . esc_url( $suggestion['url'] ) . '">' . esc_html( $suggestion['anchor'] ) . '</a>';
			echo '<li><div class="wwb-link-copy"><strong>' . esc_html( $suggestion['title'] ) . '</strong><small>' . esc_html( $suggestion['reason'] ) . '</small><span>' . esc_html__( 'Suggested anchor:', 'wwb-seo-master' ) . ' <code>' . esc_html( $suggestion['anchor'] ) . '</code></span></div><div class="wwb-link-actions">';
			echo '<button type="button" class="button button-small" data-wwb-copy-text="' . esc_attr( $suggestion['url'] ) . '">' . esc_html__( 'Copy URL', 'wwb-seo-master' ) . '</button><button type="button" class="button button-small" data-wwb-copy-text="' . esc_attr( $linkHtml ) . '">' . esc_html__( 'Copy link', 'wwb-seo-master' ) . '</button>';
			if ( $inbound && $suggestion['edit_url'] !== '' ) {
				echo '<a class="button button-small button-primary" href="' . esc_url( $suggestion['edit_url'] ) . '">' . esc_html__( 'Edit source', 'wwb-seo-master' ) . '</a>';
			} else {
				echo '<a class="button button-small" href="' . esc_url( $suggestion['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View', 'wwb-seo-master' ) . '</a>';
			}
			echo '</div></li>';
		}
		echo '</ul>';
	}
}
