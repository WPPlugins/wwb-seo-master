<?php
/** Streamlined, role-aware admin navigation. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\Options;

final class Navigation {
	private const PARENT = 'wwb-seo-v4';
	public function __construct( private Options $options ) {}

	/** Register the four workspace landing pages. */
	public function menu(): void {
		add_submenu_page( self::PARENT, __( 'Content workspace', 'wwb-seo-master' ), __( 'Content', 'wwb-seo-master' ), Capabilities::ACCESS_MENU, 'wwb-seo-work-content', array( $this, 'content' ) );
		add_submenu_page( self::PARENT, __( 'Technical SEO workspace', 'wwb-seo-master' ), __( 'Technical SEO', 'wwb-seo-master' ), Capabilities::ACCESS_MENU, 'wwb-seo-work-technical', array( $this, 'technical' ) );
		add_submenu_page( self::PARENT, __( 'Search and AI workspace', 'wwb-seo-master' ), __( 'Search & AI', 'wwb-seo-master' ), Capabilities::ACCESS_MENU, 'wwb-seo-work-search-ai', array( $this, 'searchAi' ) );
		add_submenu_page( self::PARENT, __( 'SEO settings workspace', 'wwb-seo-master' ), __( 'Settings', 'wwb-seo-master' ), Capabilities::ACCESS_MENU, 'wwb-seo-work-settings', array( $this, 'settings' ) );
	}

	/** Keep the WordPress sidebar short while leaving every registered screen reachable. */
	public function organize(): void {
		global $submenu;
		if ( empty( $submenu[ self::PARENT ] ) || ! is_array( $submenu[ self::PARENT ] ) ) {
			return;
		}

		$registered = array();
		foreach ( $submenu[ self::PARENT ] as $item ) {
			if ( isset( $item[2] ) ) {
				$registered[ (string) $item[2] ] = $item;
			}
		}

		$visible = array(
			'wwb-seo-v4-overview'       => __( 'Overview', 'wwb-seo-master' ),
			'wwb-seo-opportunities'     => __( 'Next actions', 'wwb-seo-master' ),
			'wwb-seo-autopilot'         => __( 'SEO Autopilot', 'wwb-seo-master' ),
			'wwb-seo-impact-lab'        => __( 'Impact Lab', 'wwb-seo-master' ),
			'wwb-seo-work-content'      => __( 'Content', 'wwb-seo-master' ),
			'wwb-seo-work-technical'    => __( 'Technical SEO', 'wwb-seo-master' ),
			'wwb-seo-work-search-ai'    => __( 'Search & AI', 'wwb-seo-master' ),
			'wwb-seo-work-settings'     => __( 'Settings', 'wwb-seo-master' ),
			'wwb-seo-guide'             => __( 'SEO Guide', 'wwb-seo-master' ),
			'wwb-seo-about'             => __( 'About', 'wwb-seo-master' ),
		);

		$ordered = array();
		foreach ( $visible as $slug => $label ) {
			if ( ! isset( $registered[ $slug ] ) ) {
				continue;
			}
			$registered[ $slug ][0] = $label;
			$ordered[] = $registered[ $slug ];
			unset( $registered[ $slug ] );
		}
		// WordPress also uses the submenu registry to authorize admin.php?page=...
		// requests. Keep specialist screens registered after the visible entries;
		// admin-navigation.css hides their links without making the pages inaccessible.
		foreach ( $registered as $item ) {
			$ordered[] = $item;
		}
		$submenu[ self::PARENT ] = $ordered; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress exposes this array for menu organization.
	}

	/** Highlight the relevant workspace when one of its existing tools is open. */
	public function activeWorkspace( ?string $submenuFile ): ?string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only menu state.
		// Primary destinations must highlight themselves even when they also appear inside a workspace.
		if ( in_array( $page, array( 'wwb-seo-v4-overview', 'wwb-seo-autopilot', 'wwb-seo-opportunities', 'wwb-seo-impact-lab', 'wwb-seo-guide', 'wwb-seo-about' ), true ) ) {
			return $page;
		}
		foreach ( $this->groups() as $workspace => $group ) {
			foreach ( $group['items'] as $item ) {
				if ( $page === $item['slug'] ) {
					return $workspace;
				}
			}
		}
		return $submenuFile;
	}

	public function assets( string $hook ): void {
		wp_enqueue_style( 'wwb-seo-navigation', plugins_url( 'assets/admin-navigation.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		if ( str_contains( $hook, 'wwb-seo' ) ) {
			wp_enqueue_style( 'wwb-seo-design-system', plugins_url( 'assets/admin-design-system.css', WWBSEOMA_FILE ), array( 'wwb-seo-navigation' ), WWBSEOMA_VERSION );
			wp_enqueue_style( 'wwb-seo-help', plugins_url( 'assets/admin-help.css', WWBSEOMA_FILE ), array( 'wwb-seo-navigation' ), WWBSEOMA_VERSION );
		}
		if ( str_starts_with( $hook, 'wwb-seo_page_wwb-seo-work-' ) ) {
			wp_enqueue_style( 'wwb-seo-workspaces', plugins_url( 'assets/admin-workspaces.css', WWBSEOMA_FILE ), array( 'wwb-seo-navigation' ), WWBSEOMA_VERSION );
		}
	}

	/** Add native WordPress help that follows users across every WWB SEO screen. */
	public function contextualHelp( \WP_Screen $screen ): void {
		if ( ! str_contains( (string) $screen->id, 'wwb-seo' ) ) {
			return;
		}
		$screen->add_help_tab(
			array(
				'id'      => 'wwb-seo-help-workflow',
				'title'   => __( 'WWB workflow', 'wwb-seo-master' ),
				'content' => '<h2>' . esc_html__( 'A simple everyday workflow', 'wwb-seo-master' ) . '</h2><ol><li>' . esc_html__( 'Use Overview to understand the current state.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Choose one useful mission in Next actions.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Use Autopilot only when a safe improvement can be prepared for review.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Use Impact Lab for important changes you want to measure.', 'wwb-seo-master' ) . '</li></ol><p><a href="' . esc_url( $this->url( 'wwb-seo-guide' ) ) . '">' . esc_html__( 'Open the complete SEO Guide', 'wwb-seo-master' ) . '</a></p>',
			)
		);
		$screen->add_help_tab(
			array(
				'id'      => 'wwb-seo-help-language',
				'title'   => __( 'SEO terms', 'wwb-seo-master' ),
				'content' => '<h2>' . esc_html__( 'Common terms in plain language', 'wwb-seo-master' ) . '</h2><dl><dt><strong>' . esc_html__( 'Indexability', 'wwb-seo-master' ) . '</strong></dt><dd>' . esc_html__( 'Whether the page is allowed and technically prepared to appear in search. It does not confirm that Google has indexed it.', 'wwb-seo-master' ) . '</dd><dt><strong>' . esc_html__( 'Canonical URL', 'wwb-seo-master' ) . '</strong></dt><dd>' . esc_html__( 'The preferred address when the same or very similar content can be reached through more than one URL.', 'wwb-seo-master' ) . '</dd><dt><strong>' . esc_html__( 'Structured data (schema)', 'wwb-seo-master' ) . '</strong></dt><dd>' . esc_html__( 'Machine-readable facts that describe visible page content to compatible services.', 'wwb-seo-master' ) . '</dd><dt><strong>' . esc_html__( 'Content competition (cannibalization)', 'wwb-seo-master' ) . '</strong></dt><dd>' . esc_html__( 'Two or more pages may be trying to answer the same search need.', 'wwb-seo-master' ) . '</dd><dt><strong>' . esc_html__( 'AEO and GEO', 'wwb-seo-master' ) . '</strong></dt><dd>' . esc_html__( 'Ways of making clear, accurate content easier for answer engines and AI-assisted search to understand. They do not guarantee inclusion.', 'wwb-seo-master' ) . '</dd></dl>',
			)
		);
		$screen->set_help_sidebar( '<p><strong>' . esc_html__( 'Remember', 'wwb-seo-master' ) . '</strong></p><p>' . esc_html__( 'WWB reports evidence and recommendations. You remain in control, and no score can guarantee rankings.', 'wwb-seo-master' ) . '</p>' );
	}

	public function content(): void {
		$this->render( 'wwb-seo-work-content' );
	}

	public function technical(): void {
		$this->render( 'wwb-seo-work-technical' );
	}

	public function searchAi(): void {
		$this->render( 'wwb-seo-work-search-ai' );
	}

	public function settings(): void {
		$this->render( 'wwb-seo-work-settings' );
	}

	private function render( string $workspace ): void {
		if ( ! current_user_can( Capabilities::ACCESS_MENU ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$groups = $this->groups();
		if ( ! isset( $groups[ $workspace ] ) ) {
			return;
		}
		$group = $groups[ $workspace ];
		$showAll = isset( $_GET['view'] ) && sanitize_key( wp_unslash( $_GET['view'] ) ) === 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display preference.
		echo '<div class="wrap wwb-workspace"><header class="wwb-workspace-hero"><span class="wwb-workspace-kicker">WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html( $group['title'] ) . '</h1><p>' . esc_html( $group['description'] ) . '</p></header>';
		WorkflowHelp::explainer( sprintf( /* translators: %s: Workspace name. */ __( 'How to use %s', 'wwb-seo-master' ), $group['short'] ), $group['description'], __( 'WWB keeps related reports and controls together without changing content automatically.', 'wwb-seo-master' ), __( 'Choose the tool that answers your current question. You never need to use every tool.', 'wwb-seo-master' ), __( 'For everyday work, return to Next actions and start with the highest useful mission.', 'wwb-seo-master' ) );
		echo '<nav class="wwb-workspace-switcher" aria-label="' . esc_attr__( 'SEO workspaces', 'wwb-seo-master' ) . '">';
		foreach ( $groups as $slug => $candidate ) {
			$class = $slug === $workspace ? ' is-current' : '';
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $this->url( $slug ) ) . '"' . ( $slug === $workspace ? ' aria-current="page"' : '' ) . '>' . esc_html( $candidate['short'] ) . '</a>';
		}
		echo '</nav><div class="wwb-workspace-view"><div><strong>' . esc_html__( 'Choose your view', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Essentials keeps the workspace focused. All tools reveals specialist controls.', 'wwb-seo-master' ) . '</small></div><nav aria-label="' . esc_attr__( 'Workspace detail level', 'wwb-seo-master' ) . '"><a class="' . esc_attr( $showAll ? '' : 'is-current' ) . '" href="' . esc_url( $this->url( $workspace ) ) . '">' . esc_html__( 'Essentials', 'wwb-seo-master' ) . '</a><a class="' . esc_attr( $showAll ? 'is-current' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => $workspace, 'view' => 'all' ), admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'All tools', 'wwb-seo-master' ) . '</a></nav></div><div class="wwb-workspace-grid">';
		$shown = 0;
		foreach ( $group['items'] as $item ) {
			if ( ! current_user_can( $item['capability'] ) ) {
				continue;
			}
			if ( ! $showAll && ! empty( $item['advanced'] ) ) {
				continue;
			}
			++$shown;
			echo '<a class="wwb-workspace-card" href="' . esc_url( $this->url( $item['slug'] ) ) . '"><span class="dashicons ' . esc_attr( $item['icon'] ) . '" aria-hidden="true"></span><span><strong>' . esc_html( $item['title'] ) . '</strong><small>' . esc_html( $item['description'] ) . '</small></span><span class="dashicons dashicons-arrow-right-alt2 wwb-workspace-arrow" aria-hidden="true"></span></a>';
		}
		if ( $shown === 0 ) {
			echo '<div class="wwb-workspace-empty"><strong>' . esc_html__( 'No tools are available for your role', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'Ask an administrator to review your WWB SEO access permissions.', 'wwb-seo-master' ) . '</p></div>';
		}
		echo '</div></div>';
	}

	private function url( string $page ): string {
		return add_query_arg( 'page', $page, admin_url( 'admin.php' ) );
	}

	private function groups(): array {
		return array(
			'wwb-seo-work-content' => array(
				'short' => __( 'Content', 'wwb-seo-master' ),
				'title' => __( 'Content workspace', 'wwb-seo-master' ),
				'description' => __( 'Plan, improve and connect content from one focused workspace.', 'wwb-seo-master' ),
				'items' => array(
					...( $this->options->enabled( 'woocommerce' ) && function_exists( 'wc_get_products' ) ? array( array( 'slug' => 'wwb-seo-woocommerce', 'title' => __( 'WooCommerce SEO', 'wwb-seo-master' ), 'description' => __( 'Review product readiness, variants and product structured data.', 'wwb-seo-master' ), 'icon' => 'dashicons-cart', 'capability' => Capabilities::VIEW_REPORTS ) ) : array() ),
					array( 'slug' => 'wwb-seo-content', 'title' => __( 'Content portfolio', 'wwb-seo-master' ), 'description' => __( 'See content health, importance and internal-link coverage.', 'wwb-seo-master' ), 'icon' => 'dashicons-portfolio', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-content-quality', 'title' => __( 'Content quality', 'wwb-seo-master' ), 'description' => __( 'Review relevance, helpfulness and evidence-based improvements.', 'wwb-seo-master' ), 'icon' => 'dashicons-editor-spellcheck', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-keyword-map', 'title' => __( 'Keyword map', 'wwb-seo-master' ), 'description' => __( 'Give every important search intent a clear destination.', 'wwb-seo-master' ), 'icon' => 'dashicons-location-alt', 'capability' => Capabilities::EDIT_CONTENT ),
					array( 'slug' => 'wwb-seo-cannibalization', 'title' => __( 'Cannibalization', 'wwb-seo-master' ), 'description' => __( 'Find pages competing for the same search intent.', 'wwb-seo-master' ), 'icon' => 'dashicons-randomize', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-topical-authority', 'title' => __( 'Topical authority', 'wwb-seo-master' ), 'description' => __( 'Build stronger topic clusters and identify missing coverage.', 'wwb-seo-master' ), 'icon' => 'dashicons-networking', 'capability' => Capabilities::EDIT_CONTENT, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-link-graph', 'title' => __( 'Internal link graph', 'wwb-seo-master' ), 'description' => __( 'Understand how authority and navigation flow between pages.', 'wwb-seo-master' ), 'icon' => 'dashicons-share', 'capability' => Capabilities::EDIT_CONTENT, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-growth', 'title' => __( 'Content refresh', 'wwb-seo-master' ), 'description' => __( 'Prioritize older content with realistic growth potential.', 'wwb-seo-master' ), 'icon' => 'dashicons-update', 'capability' => Capabilities::VIEW_REPORTS, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-backlinks', 'title' => __( 'Backlink Center', 'wwb-seo-master' ), 'description' => __( 'Plan and review link-building opportunities.', 'wwb-seo-master' ), 'icon' => 'dashicons-admin-links', 'capability' => Capabilities::EDIT_CONTENT, 'advanced' => true ),
				),
			),
			'wwb-seo-work-technical' => array(
				'short' => __( 'Technical', 'wwb-seo-master' ),
				'title' => __( 'Technical SEO workspace', 'wwb-seo-master' ),
				'description' => __( 'Inspect crawling, indexing, schema and URL health without hunting through the menu.', 'wwb-seo-master' ),
				'items' => array(
					array( 'slug' => 'wwb-seo-v4-audit', 'title' => __( 'SEO Audit', 'wwb-seo-master' ), 'description' => __( 'Review core on-page checks and optional recommendations.', 'wwb-seo-master' ), 'icon' => 'dashicons-yes-alt', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-v4-technical', 'title' => __( 'Technical SEO', 'wwb-seo-master' ), 'description' => __( 'Scan published content for technical problems.', 'wwb-seo-master' ), 'icon' => 'dashicons-admin-tools', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-v4-indexability', 'title' => __( 'Index Intelligence', 'wwb-seo-master' ), 'description' => __( 'Compare local index, canonical and sitemap signals.', 'wwb-seo-master' ), 'icon' => 'dashicons-search', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-taxonomy-language', 'title' => __( 'Taxonomy & languages', 'wwb-seo-master' ), 'description' => __( 'Review archive metadata and multilingual SEO consistency.', 'wwb-seo-master' ), 'icon' => 'dashicons-translation', 'capability' => Capabilities::VIEW_REPORTS, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-schema-health', 'title' => __( 'Schema health', 'wwb-seo-master' ), 'description' => __( 'Find incomplete or conflicting structured data.', 'wwb-seo-master' ), 'icon' => 'dashicons-editor-code', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-sitemap', 'title' => __( 'XML sitemap', 'wwb-seo-master' ), 'description' => __( 'Control which public content appears in the sitemap.', 'wwb-seo-master' ), 'icon' => 'dashicons-media-code', 'capability' => Capabilities::MANAGE_SETTINGS, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-v4-redirects', 'title' => __( 'Redirects', 'wwb-seo-master' ), 'description' => __( 'Create and manage safe URL redirects.', 'wwb-seo-master' ), 'icon' => 'dashicons-redo', 'capability' => Capabilities::MANAGE_REDIRECTS, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-v4-404', 'title' => __( '404 Monitor', 'wwb-seo-master' ), 'description' => __( 'Find broken requests and turn real demand into fixes.', 'wwb-seo-master' ), 'icon' => 'dashicons-warning', 'capability' => Capabilities::MANAGE_REDIRECTS, 'advanced' => true ),
					array( 'slug' => 'wwb-seo-link-intelligence', 'title' => __( 'Link Intelligence', 'wwb-seo-master' ), 'description' => __( 'Find broken destinations and the exact content, menu, term or profile that contains them.', 'wwb-seo-master' ), 'icon' => 'dashicons-admin-links', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-release-guard', 'title' => __( 'Release Guard', 'wwb-seo-master' ), 'description' => __( 'Catch SEO regressions before important content changes go live.', 'wwb-seo-master' ), 'icon' => 'dashicons-shield-alt', 'capability' => Capabilities::MANAGE_SETTINGS, 'advanced' => true ),
				),
			),
			'wwb-seo-work-search-ai' => array(
				'short' => __( 'Search & AI', 'wwb-seo-master' ),
				'title' => __( 'Search and AI workspace', 'wwb-seo-master' ),
				'description' => __( 'Manage measured search evidence, AI visibility, crawler eligibility and assisted workflows.', 'wwb-seo-master' ),
				'items' => array(
					array( 'slug' => 'wwb-seo-v4-search-console', 'title' => __( 'Search Console', 'wwb-seo-master' ), 'description' => __( 'Connect optional read-only Google evidence and inspect URLs.', 'wwb-seo-master' ), 'icon' => 'dashicons-chart-area', 'capability' => Capabilities::MANAGE_SETTINGS ),
					array( 'slug' => 'wwb-seo-ai-readiness', 'title' => __( 'AI Visibility', 'wwb-seo-master' ), 'description' => __( 'Separate measured Google discovery from local readiness and crawler eligibility.', 'wwb-seo-master' ), 'icon' => 'dashicons-visibility', 'capability' => Capabilities::VIEW_REPORTS ),
					array( 'slug' => 'wwb-seo-ai', 'title' => __( 'AI Assistant', 'wwb-seo-master' ), 'description' => __( 'Configure optional AI help and its privacy controls.', 'wwb-seo-master' ), 'icon' => 'dashicons-superhero-alt', 'capability' => Capabilities::MANAGE_SETTINGS ),
					array( 'slug' => 'wwb-seo-abilities', 'title' => __( 'AI & agent access', 'wwb-seo-master' ), 'description' => __( 'Control permission-aware, read-only SEO abilities for compatible tools.', 'wwb-seo-master' ), 'icon' => 'dashicons-lock', 'capability' => Capabilities::MANAGE_SETTINGS ),
				),
			),
			'wwb-seo-work-settings' => array(
				'short' => __( 'Settings', 'wwb-seo-master' ),
				'title' => __( 'Settings and administration', 'wwb-seo-master' ),
				'description' => __( 'Configure global behavior, templates, access and data transfer.', 'wwb-seo-master' ),
				'items' => array(
					array( 'slug' => 'wwb-seo-settings', 'title' => __( 'General settings', 'wwb-seo-master' ), 'description' => __( 'Control core modules, site identity and integrations.', 'wwb-seo-master' ), 'icon' => 'dashicons-admin-generic', 'capability' => Capabilities::MANAGE_SETTINGS ),
					array( 'slug' => 'wwb-seo-templates', 'title' => __( 'SEO templates', 'wwb-seo-master' ), 'description' => __( 'Set consistent metadata defaults by content type.', 'wwb-seo-master' ), 'icon' => 'dashicons-layout', 'capability' => Capabilities::MANAGE_SETTINGS ),
					array( 'slug' => 'wwb-seo-schema-defaults', 'title' => __( 'Schema defaults', 'wwb-seo-master' ), 'description' => __( 'Choose safe structured-data defaults for the site.', 'wwb-seo-master' ), 'icon' => 'dashicons-editor-code', 'capability' => Capabilities::MANAGE_SETTINGS ),
					array( 'slug' => 'wwb-seo-access', 'title' => __( 'Access', 'wwb-seo-master' ), 'description' => __( 'Decide which WordPress roles can use each SEO workflow.', 'wwb-seo-master' ), 'icon' => 'dashicons-groups', 'capability' => Capabilities::MANAGE_SETTINGS ),
					array( 'slug' => 'wwb-seo-v4-migration', 'title' => __( 'Migration', 'wwb-seo-master' ), 'description' => __( 'Import existing metadata from another SEO plugin.', 'wwb-seo-master' ), 'icon' => 'dashicons-migrate', 'capability' => Capabilities::MANAGE_SETTINGS ),
				),
			),
		);
	}
}
