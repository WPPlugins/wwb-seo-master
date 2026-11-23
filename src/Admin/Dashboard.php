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

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only setup completion notice; saveSetup() verifies capability and nonce.

use WildWebBuilder\SEOMaster\Core\Environment;
use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\NotFoundMonitor;
use WildWebBuilder\SEOMaster\Analysis\OpportunityCenter;
use WildWebBuilder\SEOMaster\Analysis\CannibalizationCenter;
use WildWebBuilder\SEOMaster\Analysis\GrowthCenter;
use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;
use WildWebBuilder\SEOMaster\Analysis\CommandHealth;

final class Dashboard {
	public function __construct( private Options $options, private Environment $environment, private Meta $meta, private OpportunityCenter $opportunities, private CannibalizationCenter $cannibalization, private GrowthCenter $growth, private TechnicalScanner $scanner, private NotFoundMonitor $monitor ) {}

	public function menu(): void {
		remove_submenu_page( 'wwb-seo-v4', 'wwb-seo-v4' );
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Command Center', 'wwb-seo-master' ), __( 'Command Center', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-v4-overview', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( in_array( $hook, array( 'toplevel_page_wwb-seo-v4', 'wwb-seo_page_wwb-seo-v4-overview' ), true ) ) {
			wp_enqueue_style( 'wwb-seo-command-center', plugins_url( 'assets/admin-command-center.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) && ! current_user_can( 'manage_options' ) ) {
			return;}
		$values = $this->options->all();
		echo '<div class="wrap">';
		if ( empty( $values['setup_complete'] ) ) {
			echo '<h1>' . esc_html__( 'WWB SEO setup', 'wwb-seo-master' ) . '</h1>';
			$this->wizard( $values );
			echo '</div>';
			return;}
		$this->commandCenter();
		echo '</div>';
	}

	public function saveSetup(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		check_admin_referer( 'wwb_seo_setup' );
		$current                      = $this->options->all();
		$current['setup_complete']    = 1;
		$current['site_type']         = in_array( $_POST['site_type'] ?? 'organization', array( 'organization', 'person' ), true ) ? sanitize_key( wp_unslash( $_POST['site_type'] ) ) : 'organization';
		$current['organization_name'] = sanitize_text_field( wp_unslash( $_POST['organization_name'] ?? '' ) );
		$current['organization_logo'] = esc_url_raw( wp_unslash( $_POST['organization_logo'] ?? '' ) );
		$current['site_kit_mode']     = empty( $_POST['site_kit_mode'] ) ? 0 : 1;
		$current['search_console']    = empty( $_POST['direct_search_console'] ) ? 0 : 1;
		update_option( Options::KEY, $this->options->sanitize( $current ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-v4-overview&setup=complete' ) );
		exit;
	}

	public function indexability(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;}
		$postId = absint( $_GET['post_id'] ?? 0 );
		echo '<div class="wrap"><h1>' . esc_html__( 'Indexability inspector', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Check whether WWB SEO is giving search engines consistent permission, canonical and sitemap signals for a published page. Use this before requesting indexing or when a page is missing from search results.', 'wwb-seo-master' ) . '</p>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'What this result means:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( '“Indexable” means WWB SEO found no local blocking signal. It does not confirm that Google or Bing has crawled, indexed or ranked the page.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="get"><input type="hidden" name="page" value="wwb-seo-v4-indexability"><select name="post_id"><option value="">' . esc_html__( 'Choose a published page', 'wwb-seo-master' ) . '</option>';
		$posts = get_posts(
			array(
				'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		foreach ( $posts as $post ) {
			$post_title = get_the_title( $post );
			echo '<option value="' . esc_attr( (string) $post->ID ) . '" ' . selected( $postId, $post->ID, false ) . '>' . esc_html( $post_title ? $post_title : __( 'Untitled', 'wwb-seo-master' ) ) . '</option>';}
		echo '</select> ';
		submit_button( __( 'Inspect', 'wwb-seo-master' ), 'primary', 'submit', false );
		echo '</form>';
		if ( $postId > 0 ) {
			$this->inspection( $postId );}
		echo '</div>';
	}

	private function wizard( array $values ): void {
		$siteKit = $this->environment->siteKit();
		echo '<div class="postbox" style="max-width:850px;padding:24px"><h2>' . esc_html__( 'Quick setup', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Choose the essentials. Recommended technical settings are already enabled and can be changed later.', 'wwb-seo-master' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_save_setup">';
		wp_nonce_field( 'wwb_seo_setup' );
		echo '<table class="form-table"><tbody><tr><th>' . esc_html__( 'This website represents', 'wwb-seo-master' ) . '</th><td><label><input type="radio" name="site_type" value="organization" checked> ' . esc_html__( 'An organization or business', 'wwb-seo-master' ) . '</label><br><label><input type="radio" name="site_type" value="person"> ' . esc_html__( 'A person', 'wwb-seo-master' ) . '</label></td></tr>';
		echo '<tr><th><label for="wwb-name">' . esc_html__( 'Name', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" id="wwb-name" name="organization_name" value="' . esc_attr( $values['organization_name'] ) . '" required><p class="description">' . esc_html__( 'Use the public name visitors recognize.', 'wwb-seo-master' ) . '</p></td></tr>';
		echo '<tr><th><label for="wwb-logo">' . esc_html__( 'Logo URL', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" type="url" id="wwb-logo" name="organization_logo" value="' . esc_attr( $values['organization_logo'] ) . '"><p class="description">' . esc_html__( 'Recommended: a square, crawlable image of at least 112 × 112 pixels.', 'wwb-seo-master' ) . '</p></td></tr>';
		if ( $siteKit['active'] ) {
			echo '<tr><th>' . esc_html__( 'Google Site Kit', 'wwb-seo-master' ) . '</th><td><label><input type="checkbox" name="site_kit_mode" value="1" checked> ' . esc_html__( 'Use Site Kit companion mode', 'wwb-seo-master' ) . '</label><p class="description">' . esc_html__( 'Recommended. Site Kit keeps its own Google connection; WWB SEO will not ask you to duplicate basic reporting.', 'wwb-seo-master' ) . '</p></td></tr>';}
		echo '<tr><th>' . esc_html__( 'Advanced Google insights', 'wwb-seo-master' ) . '</th><td><label><input type="checkbox" name="direct_search_console" value="1"> ' . esc_html__( 'Enable optional direct Search Console integration', 'wwb-seo-master' ) . '</label><p class="description">' . esc_html__( 'Leave this off when Site Kit is enough. It can be enabled later for WWB-specific query opportunities and URL inspection.', 'wwb-seo-master' ) . '</p></td></tr></tbody></table>';
		submit_button( __( 'Finish setup', 'wwb-seo-master' ) );
		echo '</form></div>';
	}

	private function commandCenter(): void {
		$data  = $this->commandData();
		$health = $data['health'];
		$score  = $health['score'];
		echo '<div class="wwb-command"><section class="wwb-command-hero"><div><span class="wwb-command-eyebrow">WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'SEO Command Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'One focused workspace that shows what matters, why it matters and where to act next.', 'wwb-seo-master' ) . '</p></div>';
		if ( ! empty( $health['ready'] ) ) {
			echo '<div class="wwb-health" style="--score:' . esc_attr( (string) $score ) . '"><div><strong>' . esc_html( (string) $score ) . '</strong><small>' . esc_html__( 'SEO health', 'wwb-seo-master' ) . '</small></div></div>';
		} else {
			/* translators: %d: Percentage of published pages analyzed. */
			echo '<a class="wwb-health is-pending" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ) . '"><div><strong>—</strong><small>' . esc_html( $health['state'] === 'running' ? sprintf( __( '%d%% analyzed', 'wwb-seo-master' ), absint( $health['coverage'] ) ) : __( 'Run analysis', 'wwb-seo-master' ) ) . '</small></div></a>';
		}
		echo '</section>';
		WorkflowHelp::journey( 'overview' );
		$this->startChecklist( $health, $data );
		WorkflowHelp::explainer( __( 'How to use Overview', 'wwb-seo-master' ), __( 'Start here when you want to know whether the site needs attention and where to go next.', 'wwb-seo-master' ), __( 'WWB summarizes the latest completed scans and ranks verified findings.', 'wwb-seo-master' ), __( 'You choose which recommendation fits the page and the business. A score is guidance, not a ranking promise.', 'wwb-seo-master' ), __( 'Open the first useful item under Your best next actions. Do not try to complete every optional recommendation.', 'wwb-seo-master' ) );
		$this->healthBreakdown( $health );
		echo '<section class="wwb-command-summary"><div><span class="dashicons dashicons-warning"></span><strong>' . esc_html( (string) $data['urgent'] ) . '</strong><small>' . esc_html__( 'urgent', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-chart-line"></span><strong>' . esc_html( (string) $data['opportunities'] ) . '</strong><small>' . esc_html__( 'open opportunities', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-randomize"></span><strong>' . esc_html( (string) $data['cannibalization'] ) . '</strong><small>' . esc_html__( 'content conflicts', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-admin-links"></span><strong>' . esc_html( (string) $data['not_found'] ) . '</strong><small>' . esc_html__( '404 requests', 'wwb-seo-master' ) . '</small></div></section>';
		echo '<div class="wwb-command-layout"><main><div class="wwb-command-heading"><div><span>' . esc_html__( 'Priority queue', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Your best next actions', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'Ranked by likely impact and effort. WWB shows a focused list instead of overwhelming you with every possible warning.', 'wwb-seo-master' ) . '</p></div><div class="wwb-command-tasks">';
		if ( $data['tasks'] === array() ) {
			echo '<div class="wwb-command-empty"><span class="dashicons dashicons-yes-alt"></span><h3>' . esc_html__( 'Nothing urgent is waiting', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Run the source analyses from the coverage panel to look for new opportunities.', 'wwb-seo-master' ) . '</p></div>';
		}
		foreach ( array_slice( $data['tasks'], 0, 8 ) as $index => $task ) { $this->commandTask( $task, $index + 1 ); }
		echo '</div></main><aside><section class="wwb-command-panel"><span class="wwb-panel-label">' . esc_html__( 'Coverage', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Keep insights current', 'wwb-seo-master' ) . '</h2>';
		foreach ( $data['coverage'] as $item ) {
			echo '<a class="wwb-coverage ' . esc_attr( $item['ready'] ? 'is-ready' : 'needs-run' ) . '" href="' . esc_url( $item['url'] ) . '"><span class="dashicons ' . esc_attr( $item['icon'] ) . '"></span><span><strong>' . esc_html( $item['label'] ) . '</strong><small>' . esc_html( $item['status'] ) . '</small></span><span class="dashicons dashicons-arrow-right-alt2"></span></a>';
		}
		echo '</section><section class="wwb-command-panel"><span class="wwb-panel-label">' . esc_html__( 'How the score works', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Evidence, not task volume', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'SEO health uses the latest completed technical scan. Verified errors and warnings reduce the relevant component; optional recommendations do not.', 'wwb-seo-master' ) . '</p><ul><li>' . esc_html__( 'Normalized by the number of analyzed pages', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'The same page-level finding is counted once', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Opportunities, content conflicts and traffic changes remain separate decisions', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Run the technical scan again after meaningful improvements', 'wwb-seo-master' ) . '</li></ul></section></aside></div></div>';
	}

	private function startChecklist( array $health, array $data ): void {
		$hasActions = ! empty( $data['tasks'] );
		$valuedPages = get_posts(
			array(
				'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => Meta::PREFIX . 'business_value', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One bounded onboarding lookup on an admin screen.
				'meta_value'     => 4, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Finds whether onboarding has been completed for at least one important page.
				'meta_compare'   => '>=',
				'no_found_rows'  => true,
			)
		);
		echo '<section class="wwb-start-checklist"><header><div><span>' . esc_html__( 'START HERE', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Your simple setup and improvement path', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'Complete the foundation once, then work from one prioritized action at a time.', 'wwb-seo-master' ) . '</p></header><ol>';
		$this->checklistItem( true, __( 'Foundation saved', 'wwb-seo-master' ), __( 'Your public identity and core defaults are available.', 'wwb-seo-master' ), 'wwb-seo-work-settings', __( 'Review settings', 'wwb-seo-master' ) );
		$this->checklistItem( ! empty( $health['ready'] ), __( 'Build a reliable baseline', 'wwb-seo-master' ), __( 'Run the technical scan so health and priorities use current evidence.', 'wwb-seo-master' ), 'wwb-seo-v4-technical', __( 'Open technical scan', 'wwb-seo-master' ) );
		$this->checklistItem( $valuedPages !== array(), __( 'Mark your most important pages', 'wwb-seo-master' ), __( 'Set Business value in the page editor so revenue, service and lead pages can rise in the queue.', 'wwb-seo-master' ), 'wwb-seo-content', __( 'Open Content portfolio', 'wwb-seo-master' ) );
		$this->checklistItem( $hasActions, __( 'Choose one next action', 'wwb-seo-master' ), __( 'Start with the highest useful mission; optional ideas can wait.', 'wwb-seo-master' ), 'wwb-seo-opportunities', __( 'Open Next actions', 'wwb-seo-master' ) );
		echo '</ol></section>';
	}

	private function checklistItem( bool $complete, string $title, string $text, string $page, string $button ): void {
		echo '<li class="' . esc_attr( $complete ? 'is-complete' : '' ) . '"><span class="dashicons ' . esc_attr( $complete ? 'dashicons-yes-alt' : 'dashicons-marker' ) . '" aria-hidden="true"></span><div><strong>' . esc_html( $title ) . '</strong><small>' . esc_html( $text ) . '</small></div><a href="' . esc_url( add_query_arg( 'page', $page, admin_url( 'admin.php' ) ) ) . '">' . esc_html( $button ) . '</a></li>';
	}

	private function healthBreakdown( array $health ): void {
		if ( empty( $health['ready'] ) ) {
			$title = $health['state'] === 'running' ? __( 'Analysis in progress', 'wwb-seo-master' ) : __( 'Build your SEO health baseline', 'wwb-seo-master' );
			/* translators: 1: Number of analyzed published pages. 2: Total number of published pages. */
			$text  = $health['state'] === 'running' ? sprintf( __( '%1$d of %2$d published pages have been analyzed. The health score appears when the scan is complete.', 'wwb-seo-master' ), absint( $health['processed'] ), absint( $health['total'] ) ) : __( 'Run the local technical scan before WWB shows a number. This avoids presenting an arbitrary score without enough evidence.', 'wwb-seo-master' );
			echo '<section class="wwb-health-baseline"><div><span class="dashicons dashicons-chart-area"></span><div><strong>' . esc_html( $title ) . '</strong><p>' . esc_html( $text ) . '</p></div></div><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ) . '">' . esc_html__( 'Open technical scan', 'wwb-seo-master' ) . '</a></section>';
			return;
		}

		$labels = array(
			'technical'    => __( 'Technical foundation', 'wwb-seo-master' ),
			'indexability' => __( 'Indexability', 'wwb-seo-master' ),
			'metadata'     => __( 'Search metadata', 'wwb-seo-master' ),
			'schema'       => __( 'Structured data', 'wwb-seo-master' ),
			'content'      => __( 'Content & links', 'wwb-seo-master' ),
		);
		/* translators: %s: Localized date and time of the last completed scan. */
		$completed = $health['updated'] !== '' ? ' · ' . sprintf( __( 'last completed %s', 'wwb-seo-master' ), $health['updated'] ) : '';
		/* translators: 1: Number of analyzed published pages. 2: Optional last-completed text. */
		$coverage = sprintf( __( '%1$d published pages analyzed%2$s', 'wwb-seo-master' ), absint( $health['processed'] ), $completed );
		echo '<section class="wwb-health-details"><header><div><span>' . esc_html__( 'Explainable site health', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'What shapes this score', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html( $coverage ) . '</p></header><div class="wwb-health-components">';
		foreach ( $labels as $key => $label ) {
			$component = $health['components'][ $key ];
			$state     = $component['score'] >= 80 ? 'good' : ( $component['score'] >= 50 ? 'review' : 'attention' );
			/* translators: %d: Number of verified findings in a health component. */
			echo '<a class="is-' . esc_attr( $state ) . '" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ) . '"><span><strong>' . esc_html( (string) $component['score'] ) . '</strong><small>/100</small></span><div><b>' . esc_html( $label ) . '</b><small>' . esc_html( $component['affected'] > 0 ? sprintf( _n( '%d verified finding', '%d verified findings', $component['affected'], 'wwb-seo-master' ), $component['affected'] ) : __( 'No scored findings', 'wwb-seo-master' ) ) . '</small></div><i><b style="width:' . esc_attr( (string) $component['score'] ) . '%"></b></i></a>';
		}
		echo '</div><footer><span class="dashicons dashicons-info-outline"></span><p>' . esc_html__( 'This is a local implementation-health score, not a ranking prediction. Relevance, usefulness, competition and search-engine decisions still matter.', 'wwb-seo-master' ) . '</p><a href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ) . '">' . esc_html__( 'Refresh evidence', 'wwb-seo-master' ) . '</a></footer></section>';
	}

	private function commandTask( array $task, int $position ): void {
		$impact = in_array( $task['impact'], array( 'high', 'medium', 'low' ), true ) ? $task['impact'] : 'low';
		$contextLabel  = (string) ( $task['context_label'] ?? __( 'Site-wide', 'wwb-seo-master' ) );
		$contextDetail = (string) ( $task['context_detail'] ?? home_url( '/' ) );
		echo '<article class="wwb-command-task impact-' . esc_attr( $impact ) . '"><div class="wwb-task-rank">' . esc_html( (string) $position ) . '</div><div class="wwb-task-body"><div class="wwb-task-tags"><span>' . esc_html( ucfirst( $impact ) . ' ' . __( 'impact', 'wwb-seo-master' ) ) . '</span><span>' . esc_html( $task['effort'] ) . '</span><span>' . esc_html( $task['category'] ) . '</span></div><div class="wwb-task-context"><span class="dashicons dashicons-location"></span><strong>' . esc_html( $contextLabel ) . '</strong><span title="' . esc_attr( $contextDetail ) . '">' . esc_html( $contextDetail ) . '</span></div><h3>' . esc_html( $task['title'] ) . '</h3><p>' . esc_html( $task['reason'] ) . '</p>';
		if ( ! empty( $task['evidence'] ) ) {
			echo '<p class="wwb-task-evidence"><span class="dashicons dashicons-visibility"></span><strong>' . esc_html__( 'Evidence:', 'wwb-seo-master' ) . '</strong> ' . esc_html( (string) $task['evidence'] ) . '</p>';
		}
		if ( ! empty( $task['factors'] ) && is_array( $task['factors'] ) ) {
			$factorLabels = array( 'impact' => __( 'Impact', 'wwb-seo-master' ), 'business_value' => __( 'Page value', 'wwb-seo-master' ), 'confidence' => __( 'Confidence', 'wwb-seo-master' ), 'ease' => __( 'Ease', 'wwb-seo-master' ), 'safety' => __( 'Safety', 'wwb-seo-master' ) );
			echo '<div class="wwb-priority-factors" aria-label="' . esc_attr__( 'Priority score factors', 'wwb-seo-master' ) . '">';
			foreach ( $factorLabels as $key => $label ) { echo '<span><small>' . esc_html( $label ) . '</small><b>' . esc_html( (string) absint( $task['factors'][ $key ] ?? 0 ) ) . '</b></span>'; }
			echo '</div>';
		}
		echo '<small><strong>' . esc_html__( 'Recommended:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $task['recommendation'] ) . '</small></div><div class="wwb-task-action"><b>' . esc_html( (string) $task['score'] ) . '</b><small>' . esc_html__( 'priority / 100', 'wwb-seo-master' ) . '</small><a class="button ' . ( $impact === 'high' ? 'button-primary' : '' ) . '" href="' . esc_url( $task['url'] ) . '">' . esc_html( $task['button'] ) . '</a></div></article>';
	}

	private function commandData(): array {
		$tasks       = array();
		$urgent      = 0;
		foreach ( $this->environment->checks() as $check ) {
			if ( ! empty( $check['ok'] ) || ! empty( $check['advisory'] ) ) { continue; }
			++$urgent;
			$tasks[] = $this->commandItem( 96, 'high', __( 'Quick check', 'wwb-seo-master' ), __( 'Technical setup', 'wwb-seo-master' ), (string) $check['label'], (string) $check['help'], __( 'Review this system requirement before relying on SEO output.', 'wwb-seo-master' ), admin_url( 'admin.php?page=wwb-seo-settings' ), __( 'Review settings', 'wwb-seo-master' ) );
		}
		$opportunityTasks = array_values( array_filter( $this->opportunities->tasks(), static fn( $task ) => ( $task['status'] ?? 'open' ) === 'open' ) );
		foreach ( $opportunityTasks as $task ) {
			$impact = (string) ( $task['priority'] ?? 'low' );
			if ( $impact === 'high' ) { ++$urgent; }
			$context = $this->opportunityContext( $task );
			$factors = is_array( $task['factors'] ?? null ) ? $task['factors'] : array();
			$ease = absint( $factors['ease'] ?? 50 );
			$effort = $ease >= 75 ? __( 'Low effort', 'wwb-seo-master' ) : ( $ease >= 50 ? __( 'Medium effort', 'wwb-seo-master' ) : __( 'Higher effort', 'wwb-seo-master' ) );
			$storedScore = absint( $task['score'] ?? 0 );
			$taskScore = $storedScore > 100 ? ( $impact === 'high' ? 78 : ( $impact === 'medium' ? 58 : 38 ) ) : max( 1, $storedScore );
			$item = $this->commandItem( $taskScore, $impact, $effort, $this->categoryLabel( (string) ( $task['category'] ?? '' ) ), (string) ( $task['title'] ?? '' ), (string) ( $task['reason'] ?? '' ), (string) ( $task['recommendation'] ?? '' ), (string) ( $task['url'] ?? '' ), (string) ( $task['action_label'] ?? __( 'Open', 'wwb-seo-master' ) ), $context['label'], $context['detail'] );
			$item['factors'] = $factors;
			$item['evidence'] = (string) ( $task['evidence'] ?? '' );
			$tasks[] = $item;
		}
		$cannibalCases = array_values( array_filter( $this->cannibalization->cases(), static fn( $case ) => ( $case['status'] ?? 'open' ) === 'open' ) );
		foreach ( $cannibalCases as $case ) {
			$score = min( 94, max( 55, (int) ( $case['opportunity_score'] ?? 55 ) ) );
			if ( $score >= 75 ) { ++$urgent; }
			/* translators: %s: Search query with competing pages. */
			$tasks[] = $this->commandItem( $score, $score >= 75 ? 'high' : 'medium', __( 'Needs review', 'wwb-seo-master' ), __( 'Cannibalization', 'wwb-seo-master' ), sprintf( __( 'Review “%s”', 'wwb-seo-master' ), (string) ( $case['query'] ?? '' ) ), (string) ( $case['reason'] ?? '' ), (string) ( $case['decision']['label'] ?? __( 'Compare the competing pages and choose a primary page.', 'wwb-seo-master' ) ), admin_url( 'admin.php?page=wwb-seo-cannibalization' ), __( 'Open decision', 'wwb-seo-master' ), __( 'Search query', 'wwb-seo-master' ), (string) ( $case['query'] ?? '' ) );
		}
		$notFound = $this->monitor->all();
		$notFoundHits = array_sum( array_map( static fn( $item ) => absint( $item['hits'] ?? 0 ), $notFound ) );
		if ( $notFoundHits > 0 ) {
			/* translators: %d: Number of recorded requests for missing URLs. */
			$tasks[] = $this->commandItem( min( 82, 55 + count( $notFound ) ), count( $notFound ) >= 5 ? 'high' : 'medium', __( 'Quick win', 'wwb-seo-master' ), __( '404 recovery', 'wwb-seo-master' ), __( 'Recover requested missing URLs', 'wwb-seo-master' ), sprintf( _n( '%d recorded request points to a missing URL.', '%d recorded requests point to missing URLs.', $notFoundHits, 'wwb-seo-master' ), $notFoundHits ), __( 'Redirect valuable requests to the closest relevant destination and dismiss harmless noise.', 'wwb-seo-master' ), admin_url( 'admin.php?page=wwb-seo-v4-404' ), __( 'Review 404s', 'wwb-seo-master' ) );
		}
		if ( $this->options->get( 'organization_name', '' ) === '' ) {
			$tasks[] = $this->commandItem( 58, 'medium', __( 'Quick win', 'wwb-seo-master' ), __( 'Knowledge graph', 'wwb-seo-master' ), __( 'Complete your public identity', 'wwb-seo-master' ), __( 'The site-wide schema graph is missing a recognizable organization or person name.', 'wwb-seo-master' ), __( 'Add the public name and logo visitors associate with this website.', 'wwb-seo-master' ), admin_url( 'admin.php?page=wwb-seo-settings' ), __( 'Add identity', 'wwb-seo-master' ) );
		}
		$technical = $this->scanner->report();
		$technicalReady = ( $technical['status'] ?? '' ) === 'complete';
		$cannibalData = $this->cannibalization->report();
		$opportunityData = $this->opportunities->data();
		$growthData = $this->growth->report();
		foreach ( array_slice( $growthData['decay'], 0, 3 ) as $decay ) {
			$score  = max( 55, min( 92, absint( $decay['priority'] ?? 55 ) ) );
			$impact = $score >= 75 ? 'high' : 'medium';
			if ( $impact === 'high' ) { ++$urgent; }
			/* translators: %s: Title of a page with declining organic clicks. */
			$tasks[] = $this->commandItem( $score, $impact, __( 'Needs review', 'wwb-seo-master' ), __( 'Content growth', 'wwb-seo-master' ), sprintf( __( 'Refresh “%s”', 'wwb-seo-master' ), (string) ( $decay['title'] ?? '' ) ), sprintf( __( 'Organic clicks declined by %s compared with the preceding equal period.', 'wwb-seo-master' ), number_format_i18n( (float) ( $decay['drop'] ?? 0 ) * 100, 0 ) . '%' ), __( 'Check accuracy, search intent and relevant internal links before changing content that still works.', 'wwb-seo-master' ), admin_url( 'admin.php?page=wwb-seo-growth' ), __( 'Review evidence', 'wwb-seo-master' ) );
		}
		if ( ! $technicalReady ) { $tasks[] = $this->commandItem( 72, 'medium', __( 'About 1 minute', 'wwb-seo-master' ), __( 'Technical SEO', 'wwb-seo-master' ), __( 'Build your technical baseline', 'wwb-seo-master' ), __( 'No completed technical scan is available yet.', 'wwb-seo-master' ), __( 'Run the local scan so Command Center can prioritize page-level issues.', 'wwb-seo-master' ), admin_url( 'admin.php?page=wwb-seo-v4-technical' ), __( 'Run scan', 'wwb-seo-master' ) ); }
		// A report may be visible to editors while its recommended destination is
		// restricted to administrators. Never render an action the current user
		// cannot open; otherwise WordPress correctly returns an access error.
		$tasks  = array_values( array_filter( $tasks, fn( array $task ): bool => $this->canAccessTask( $task ) ) );
		$urgent = count( array_filter( $tasks, static fn( array $task ): bool => ( $task['impact'] ?? '' ) === 'high' ) );
		usort( $tasks, static fn( $a, $b ) => ( $b['score'] <=> $a['score'] ) ?: strcmp( $a['title'], $b['title'] ) );
		$health = ( new CommandHealth() )->calculate( $technical, $this->environment->checks() );
		return array(
			'score' => $health['score'], 'health' => $health, 'urgent' => $urgent,
			'opportunities' => count( $opportunityTasks ), 'cannibalization' => count( $cannibalCases ), 'not_found' => $notFoundHits, 'tasks' => $tasks,
			'coverage' => array(
				/* translators: %d: Number of pages included in the latest technical scan. */
				array( 'label' => __( 'Technical scan', 'wwb-seo-master' ), 'status' => $technicalReady ? sprintf( __( '%d pages checked', 'wwb-seo-master' ), absint( $technical['processed'] ?? 0 ) ) : __( 'Run your first scan', 'wwb-seo-master' ), 'ready' => $technicalReady, 'icon' => 'dashicons-admin-tools', 'url' => admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ),
				array( 'label' => __( 'Opportunity Center', 'wwb-seo-master' ), 'status' => ! empty( $opportunityData['generated'] ) ? __( 'Action list available', 'wwb-seo-master' ) : __( 'Needs analysis', 'wwb-seo-master' ), 'ready' => ! empty( $opportunityData['generated'] ), 'icon' => 'dashicons-chart-area', 'url' => admin_url( 'admin.php?page=wwb-seo-opportunities' ) ),
				array( 'label' => __( 'Cannibalization', 'wwb-seo-master' ), 'status' => ! empty( $cannibalData['generated'] ) ? __( 'Conflicts reviewed locally', 'wwb-seo-master' ) : __( 'Needs analysis', 'wwb-seo-master' ), 'ready' => ! empty( $cannibalData['generated'] ), 'icon' => 'dashicons-randomize', 'url' => admin_url( 'admin.php?page=wwb-seo-cannibalization' ) ),
				array( 'label' => __( 'Content Refresh', 'wwb-seo-master' ), 'status' => ! empty( $growthData['generated'] ) ? __( 'Refresh opportunities prioritized', 'wwb-seo-master' ) : __( 'Needs Search Console data', 'wwb-seo-master' ), 'ready' => ! empty( $growthData['generated'] ), 'icon' => 'dashicons-chart-line', 'url' => admin_url( 'admin.php?page=wwb-seo-growth' ) ),
			),
		);
	}

	private function commandItem( int $score, string $impact, string $effort, string $category, string $title, string $reason, string $recommendation, string $url, string $button, string $contextLabel = '', string $contextDetail = '' ): array {
		$contextLabel  = $contextLabel !== '' ? $contextLabel : __( 'Site-wide', 'wwb-seo-master' );
		$contextDetail = $contextDetail !== '' ? $contextDetail : home_url( '/' );
		return compact( 'score', 'impact', 'effort', 'category', 'title', 'reason', 'recommendation', 'url', 'button' ) + array( 'context_label' => $contextLabel, 'context_detail' => $contextDetail );
	}

	private function canAccessTask( array $task ): bool {
		$url   = (string) ( $task['url'] ?? '' );
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( ! is_string( $query ) || $query === '' ) {
			return true;
		}
		parse_str( $query, $args );
		$page = sanitize_key( (string) ( $args['page'] ?? '' ) );
		$capabilities = array(
			'wwb-seo-settings'          => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-access'            => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-templates'         => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-sitemap'           => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-schema-defaults'   => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-v4-migration'      => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-v4-search-console' => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-ai'                => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-abilities'         => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-release-guard'     => Capabilities::MANAGE_SETTINGS,
			'wwb-seo-v4-redirects'      => Capabilities::MANAGE_REDIRECTS,
			'wwb-seo-v4-404'            => Capabilities::MANAGE_REDIRECTS,
		);
		return ! isset( $capabilities[ $page ] ) || current_user_can( $capabilities[ $page ] );
	}

	private function opportunityContext( array $task ): array {
		$postId = absint( $task['post_id'] ?? 0 );
		if ( $postId > 0 ) {
			$post = get_post( $postId );
			if ( $post instanceof \WP_Post ) {
				$type      = get_post_type_object( $post->post_type );
				$title     = get_the_title( $postId );
				$permalink = get_permalink( $postId );
				return array(
					'label'  => ( $type ? $type->labels->singular_name . ': ' : '' ) . ( $title !== '' ? $title : __( 'Untitled', 'wwb-seo-master' ) ),
					'detail' => is_string( $permalink ) ? $permalink : sprintf( 'ID %d', $postId ),
				);
			}
		}
		if ( 'search' === ( $task['category'] ?? '' ) ) {
			return array( 'label' => __( 'Google Search Console', 'wwb-seo-master' ), 'detail' => (string) ( $task['title'] ?? __( 'Search performance data', 'wwb-seo-master' ) ) );
		}
		$target = (string) ( $task['url'] ?? '' );
		$targetPath = (string) wp_parse_url( $target, PHP_URL_PATH );
		if ( str_contains( $targetPath, '/wp-admin/' ) ) {
			return array( 'label' => __( 'Site-wide', 'wwb-seo-master' ), 'detail' => home_url( '/' ) );
		}
		return array( 'label' => __( 'Site-wide or detected URL', 'wwb-seo-master' ), 'detail' => $target !== '' ? $target : home_url( '/' ) );
	}

	private function categoryLabel( string $category ): string {
		return array( 'technical' => __( 'Technical SEO', 'wwb-seo-master' ), 'links' => __( 'Internal links', 'wwb-seo-master' ), 'content' => __( 'Content', 'wwb-seo-master' ), 'search' => __( 'Search performance', 'wwb-seo-master' ) )[ $category ] ?? __( 'SEO improvement', 'wwb-seo-master' );
	}

	private function actions(): array {
		$items     = array();
		$settings  = admin_url( 'admin.php?page=wwb-seo-settings' );
		$siteKit   = $this->environment->siteKit();
		$conflicts = $this->environment->conflicts();
		foreach ( $this->environment->checks() as $check ) {
			if ( ! $check['ok'] || ! empty( $check['advisory'] ) ) {
				$items[] = array(
					'priority' => ! empty( $check['advisory'] ) ? __( 'Security update', 'wwb-seo-master' ) : 'Fix first',
					'color'    => ! empty( $check['advisory'] ) ? '#b26200' : '#b32d2e',
					'title'    => $check['label'],
					'help'     => $check['help'],
					'url'      => $settings,
					'button'   => __( 'Review settings', 'wwb-seo-master' ),
				);}
		}
		if ( $conflicts !== array() ) {
			/* translators: %s: Comma-separated list of other active SEO plugins. */
			$conflictHelp = sprintf( __( 'Also active: %s. Duplicate metadata is automatically suppressed, but migrate and keep only one SEO plugin.', 'wwb-seo-master' ), implode( ', ', $conflicts ) );
			$items[]      = array(
				'priority' => 'Fix first',
				'color'    => '#b32d2e',
				'title'    => __( 'SEO plugin conflict detected', 'wwb-seo-master' ),
				'help'     => $conflictHelp,
				'url'      => admin_url( 'plugins.php' ),
				'button'   => __( 'Review plugins', 'wwb-seo-master' ),
			);
		}
		if ( $this->options->get( 'organization_name', '' ) === '' ) {
			$items[] = array(
				'priority' => 'Quick win',
				'color'    => '#dba617',
				'title'    => __( 'Add your public identity', 'wwb-seo-master' ),
				'help'     => __( 'An organization or person name helps complete the site-wide schema graph.', 'wwb-seo-master' ),
				'url'      => $settings,
				'button'   => __( 'Add name and logo', 'wwb-seo-master' ),
			);}
		if ( $siteKit['active'] && ! $this->options->get( 'site_kit_mode', 0 ) ) {
			$items[] = array(
				'priority' => 'Quick win',
				'color'    => '#2271b1',
				'title'    => __( 'Enable Site Kit companion mode', 'wwb-seo-master' ),
				'help'     => __( 'Avoid duplicate Google setup while keeping Site Kit responsible for its own account connection.', 'wwb-seo-master' ),
				'url'      => $settings,
				'button'   => __( 'Open settings', 'wwb-seo-master' ),
			);}
		$items[] = array(
			'priority' => 'Monitor',
			'color'    => '#2271b1',
			'title'    => __( 'Run a technical scan', 'wwb-seo-master' ),
			'help'     => __( 'Find indexability, metadata, schema, image and internal-link issues across published content.', 'wwb-seo-master' ),
			'url'      => admin_url( 'admin.php?page=wwb-seo-v4-technical' ),
			'button'   => __( 'Open technical SEO', 'wwb-seo-master' ),
		);
		$items[] = array(
			'priority' => 'Monitor',
			'color'    => '#16833b',
			'title'    => __( 'Inspect an important page', 'wwb-seo-master' ),
			'help'     => __( 'Review canonical, robots and sitemap signals together before asking search engines to index it.', 'wwb-seo-master' ),
			'url'      => admin_url( 'admin.php?page=wwb-seo-v4-indexability' ),
			'button'   => __( 'Open inspector', 'wwb-seo-master' ),
		);
		return $items;
	}

	private function health(): void {
		echo '<h2>' . esc_html__( 'System health', 'wwb-seo-master' ) . '</h2><table class="widefat striped" style="max-width:900px"><tbody>';
		foreach ( $this->environment->checks() as $check ) {
			$warning = ! empty( $check['advisory'] ) || ! $check['ok'];
			echo '<tr><td style="width:28px"><span class="dashicons ' . ( $warning ? 'dashicons-warning' : 'dashicons-yes-alt' ) . '" style="color:' . ( $warning ? ( ! empty( $check['advisory'] ) ? '#b26200' : '#b32d2e' ) : '#16833b' ) . '"></span></td><th>' . esc_html( $check['label'] ) . '</th><td>' . esc_html( $check['value'] ) . '</td><td>' . esc_html( $check['help'] ) . '</td></tr>';}
		echo '</tbody></table>';
	}

	private function inspection( int $postId ): void {
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post || $post->post_status !== 'publish' ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The selected content is not published.', 'wwb-seo-master' ) . '</p></div>';
			return;}
		$url            = get_permalink( $postId );
		$canonical      = $this->meta->get( $postId, 'canonical', $url );
		$robots         = $this->meta->get( $postId, 'robots', 'index,follow,max-image-preview:large' );
		$indexable      = ! str_contains( strtolower( $robots ), 'noindex' );
		$canonicalLocal = strcasecmp( (string) wp_parse_url( $canonical, PHP_URL_HOST ), (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) === 0;
		$sitemap        = $this->options->enabled( 'sitemap' ) && $indexable && $canonicalLocal;
		$verdictGood = $indexable && $canonicalLocal && $sitemap;
		echo '<div class="postbox" style="max-width:900px;padding:20px;margin-top:18px"><h2 style="margin-top:0">' . esc_html( get_the_title( $post ) ) . '</h2>';
		echo '<p><strong>' . esc_html__( 'Result:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $verdictGood ? __( 'No local indexability problem detected.', 'wwb-seo-master' ) : __( 'One or more local signals need review.', 'wwb-seo-master' ) ) . '</p><table class="widefat striped"><tbody>';
		foreach ( array(
			__( 'Published URL', 'wwb-seo-master' )        => array( $url, true, __( 'The public address inspected by this local check.', 'wwb-seo-master' ) ),
			__( 'Robots directive', 'wwb-seo-master' )     => array( $robots, $indexable, $indexable ? __( 'The page is not blocked by a WWB noindex directive.', 'wwb-seo-master' ) : __( 'Change Robots in the WWB SEO panel if this page should appear in search.', 'wwb-seo-master' ) ),
			__( 'Canonical URL', 'wwb-seo-master' )        => array( $canonical, $canonicalLocal, $canonicalLocal ? __( 'The preferred URL is on this website.', 'wwb-seo-master' ) : __( 'The page points search engines to another website as the preferred version. Confirm that this is intentional.', 'wwb-seo-master' ) ),
			__( 'Eligible for sitemap', 'wwb-seo-master' ) => array( $sitemap ? __( 'Yes', 'wwb-seo-master' ) : __( 'No', 'wwb-seo-master' ), $sitemap, $sitemap ? __( 'WWB can include this page in the WordPress XML sitemap.', 'wwb-seo-master' ) : __( 'Enable the sitemap module and resolve robots or canonical warnings if this page belongs in the sitemap.', 'wwb-seo-master' ) ),
			__( 'Local indexability verdict', 'wwb-seo-master' ) => array( $indexable && $canonicalLocal ? __( 'Indexable', 'wwb-seo-master' ) : __( 'Needs review', 'wwb-seo-master' ), $indexable && $canonicalLocal, __( 'This verdict checks local configuration only; search engines make the final indexing decision.', 'wwb-seo-master' ) ),
		) as $label => $row ) {
			echo '<tr><th style="width:220px">' . esc_html( $label ) . '</th><td><span class="dashicons ' . ( $row[1] ? 'dashicons-yes-alt' : 'dashicons-warning' ) . '" style="color:' . ( $row[1] ? '#16833b' : '#b32d2e' ) . '"></span> <strong>' . esc_html( $row[0] ) . '</strong><br><small>' . esc_html( $row[2] ) . '</small></td></tr>';}
		$editUrl = get_edit_post_link( $postId, 'raw' );
		$editUrl = is_string( $editUrl ) ? $editUrl . '#wwb_seo_v4' : '';
		echo '</tbody></table><p><a class="button button-primary" href="' . esc_url( $editUrl ) . '">' . esc_html__( 'Open this page’s WWB SEO panel', 'wwb-seo-master' ) . '</a> <a class="button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View published page', 'wwb-seo-master' ) . '</a></p></div>';
	}
}
