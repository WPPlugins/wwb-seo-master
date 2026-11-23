<?php
/**
 * Practical, beginner-friendly SEO guide.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;

final class SeoGuidePage {
	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'How to use WWB SEO Master', 'wwb-seo-master' ), __( 'SEO Guide', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-guide', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook !== 'wwb-seo_page_wwb-seo-guide' ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-guide', plugins_url( 'assets/admin-seo-guide.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}

		echo '<div class="wrap wwb-guide"><section class="wwb-guide-hero"><div><span>' . esc_html__( 'WWB SEO MASTER · PRACTICAL GUIDE', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'A clear path to stronger SEO', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Set the foundation, build a reliable baseline, mark the pages that matter to the business and work through one prioritized action at a time.', 'wwb-seo-master' ) . '</p></div><a class="button button-primary" href="#wwb-guide-workflow">' . esc_html__( 'Start the guide', 'wwb-seo-master' ) . '</a></section>';

		echo '<section class="wwb-guide-note"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><div><h2>' . esc_html__( 'Use the score as guidance—not as a promise', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'A higher score means that more controllable checks are complete. It cannot guarantee rankings. Relevance, helpful content, competition and search-engine decisions still matter.', 'wwb-seo-master' ) . '</p></div></section>';

		WorkflowHelp::journey( 'guide' );
		echo '<section class="wwb-guide-workflow" aria-labelledby="wwb-guide-map-title"><header><span class="wwb-guide-label">' . esc_html__( 'SPECIALIST TOOLS', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-map-title">' . esc_html__( 'Four workspaces when you need to go deeper', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Use Next actions for everyday work. Open a workspace when you need a specific report, setting or specialist tool.', 'wwb-seo-master' ) . '</p></header><div class="wwb-guide-columns">';
		$this->workspace( __( 'Content', 'wwb-seo-master' ), __( 'Improve content quality, intent, internal links, topical coverage and refresh priorities.', 'wwb-seo-master' ), 'wwb-seo-work-content' );
		$this->workspace( __( 'Technical SEO', 'wwb-seo-master' ), __( 'Review audits, indexing, schema, sitemaps, redirects, 404 requests and release safety.', 'wwb-seo-master' ), 'wwb-seo-work-technical' );
		$this->workspace( __( 'Search & AI', 'wwb-seo-master' ), __( 'Use optional Search Console evidence, AI visibility checks, crawler eligibility and assisted workflows.', 'wwb-seo-master' ), 'wwb-seo-work-search-ai' );
		$this->workspace( __( 'Settings', 'wwb-seo-master' ), __( 'Manage global behavior, metadata templates, reusable business schema details, access and migration.', 'wwb-seo-master' ), 'wwb-seo-work-settings' );
		echo '</div></section>';

		echo '<section id="wwb-guide-workflow" class="wwb-guide-workflow" aria-labelledby="wwb-guide-workflow-title"><header><span class="wwb-guide-label">' . esc_html__( 'RECOMMENDED WORKFLOW', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-workflow-title">' . esc_html__( 'Do the important work in the right order', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Set safe foundations once, build a current evidence baseline and then improve one valuable page or issue at a time.', 'wwb-seo-master' ) . '</p></header><div class="wwb-guide-steps">';
		$this->step( 1, __( 'Set the foundation', 'wwb-seo-master' ), __( 'Essential', 'wwb-seo-master' ), 'essential', __( 'Open the Settings workspace. Confirm public identity, core modules, archive indexing, metadata templates and access. Make sure a public site is not globally discouraging search engines.', 'wwb-seo-master' ), __( 'Consistent defaults support metadata, schema and indexing across the whole site.', 'wwb-seo-master' ), 'wwb-seo-work-settings', __( 'Open Settings workspace', 'wwb-seo-master' ) );
		$this->step( 2, __( 'Build the evidence baseline', 'wwb-seo-master' ), __( 'Essential', 'wwb-seo-master' ), 'essential', __( 'Run the Technical SEO scan and Content Portfolio analysis. WWB waits for real local findings before presenting site health and priorities.', 'wwb-seo-master' ), __( 'A current baseline prevents arbitrary scores and recommendations based on incomplete coverage.', 'wwb-seo-master' ), 'wwb-seo-work-technical', __( 'Open Technical SEO workspace', 'wwb-seo-master' ) );
		$this->step( 3, __( 'Mark the pages that matter most', 'wwb-seo-master' ), __( 'Recommended', 'wwb-seo-master' ), 'recommended', __( 'Set Business value in the page editor. Use 4 for an important lead or service page and 5 for a critical revenue or conversion page.', 'wwb-seo-master' ), __( 'A modest issue on an important page can matter more than a large optional improvement on supporting content.', 'wwb-seo-master' ), 'wwb-seo-content', __( 'Open Content portfolio', 'wwb-seo-master' ) );
		$this->step( 4, __( 'Choose one next action', 'wwb-seo-master' ), __( 'Ongoing', 'wwb-seo-master' ), 'essential', __( 'Open Next actions and start one of the focused missions. Complete, snooze or ignore items so the plan remains useful.', 'wwb-seo-master' ), __( 'A short plan helps you spend time where evidence and business value suggest the greatest practical benefit.', 'wwb-seo-master' ), 'wwb-seo-opportunities', __( 'Open Next actions', 'wwb-seo-master' ) );
		$this->step( 5, __( 'Use Autopilot for safe preparation', 'wwb-seo-master' ), __( 'When useful', 'wwb-seo-master' ), 'recommended', __( 'Ask Autopilot to scan for metadata gaps. Preview the before-and-after values and approve only fields that accurately describe the page.', 'wwb-seo-master' ), __( 'Autopilot saves time without silently rewriting content. Every accepted change remains reviewable and reversible.', 'wwb-seo-master' ), 'wwb-seo-autopilot', __( 'Open SEO Autopilot', 'wwb-seo-master' ) );
		$this->step( 6, __( 'Measure important changes', 'wwb-seo-master' ), __( 'When useful', 'wwb-seo-master' ), 'recommended', __( 'For a meaningful content or metadata change, use Impact Lab to define one outcome and compare equal Search Console periods.', 'wwb-seo-master' ), __( 'A score checks implementation. Impact Lab helps you learn whether a specific change was followed by a useful real-world outcome.', 'wwb-seo-master' ), 'wwb-seo-impact-lab', __( 'Open SEO Impact Lab', 'wwb-seo-master' ) );
		$this->step( 7, __( 'Add Google or AI evidence only when needed', 'wwb-seo-master' ), __( 'Optional', 'wwb-seo-master' ), 'optional', __( 'Use Search & AI for optional read-only Search Console evidence, individual URL inspection, AI visibility, crawler eligibility and controlled assistance.', 'wwb-seo-master' ), __( 'Local checks work without an account. External evidence is useful for specific questions, not a requirement for everyday SEO.', 'wwb-seo-master' ), 'wwb-seo-work-search-ai', __( 'Open Search & AI workspace', 'wwb-seo-master' ) );
		echo '</div></section>';

		echo '<section class="wwb-guide-workflow" aria-labelledby="wwb-guide-priority-title"><header><span class="wwb-guide-label">' . esc_html__( 'UNDERSTAND PRIORITY', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-priority-title">' . esc_html__( 'Why one action appears before another', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'The Evidence Priority Engine combines five understandable factors. The number orders the work; it does not predict rankings.', 'wwb-seo-master' ) . '</p></header><div class="wwb-guide-columns">';
		$this->concept( __( 'Estimated impact', 'wwb-seo-master' ), __( 'How much the verified issue could affect discoverability, presentation or the visitor path.', 'wwb-seo-master' ) );
		$this->concept( __( 'Page value', 'wwb-seo-master' ), __( 'How important the page is to the organization, from supporting content to critical conversion content.', 'wwb-seo-master' ) );
		$this->concept( __( 'Evidence confidence', 'wwb-seo-master' ), __( 'How directly WWB observed the issue. Local verification and connected Google evidence can increase confidence.', 'wwb-seo-master' ) );
		$this->concept( __( 'Ease', 'wwb-seo-master' ), __( 'How practical the recommendation is to complete with the available information.', 'wwb-seo-master' ) );
		$this->concept( __( 'Change safety', 'wwb-seo-master' ), __( 'How safely the change can be reviewed, applied and reversed without unintended effects.', 'wwb-seo-master' ) );
		echo '</div></section>';

		echo '<div class="wwb-guide-columns"><section class="wwb-guide-card" aria-labelledby="wwb-guide-score-title"><span class="wwb-guide-label">' . esc_html__( 'UNDERSTAND THE AUDIT', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-score-title">' . esc_html__( 'What the colors mean', 'wwb-seo-master' ) . '</h2><ul class="wwb-guide-signals"><li class="is-red"><strong>' . esc_html__( 'Red · needs attention', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'A verified problem or missing essential that can affect the page.', 'wwb-seo-master' ) . '</span></li><li class="is-amber"><strong>' . esc_html__( 'Amber · review it', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'Context matters. Check the recommendation and decide whether it fits this page.', 'wwb-seo-master' ) . '</span></li><li class="is-blue"><strong>' . esc_html__( 'Blue · optional opportunity', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'An enhancement to consider. Advisory items do not reduce the SEO score.', 'wwb-seo-master' ) . '</span></li></ul><p class="wwb-guide-muted">' . esc_html__( 'A page does not need every optional feature, every schema type or a perfect score.', 'wwb-seo-master' ) . '</p></section>';

		echo '<section class="wwb-guide-card" aria-labelledby="wwb-guide-checklist-title"><span class="wwb-guide-label">' . esc_html__( 'BEFORE YOU PUBLISH', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-checklist-title">' . esc_html__( 'A simple page checklist', 'wwb-seo-master' ) . '</h2><ul class="wwb-guide-checklist"><li>' . esc_html__( 'The page has one clear purpose and satisfies the visitor’s likely need.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'The title and main heading describe the page accurately.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'The description is useful and specific rather than stuffed with keywords.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Indexing, canonical and sitemap choices are intentional.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Important images have meaningful alternative text; decorative images do not.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Relevant pages link to and from this page naturally.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Schema matches content people can actually see on the page.', 'wwb-seo-master' ) . '</li></ul></section></div>';

		echo '<section class="wwb-guide-mistakes"><header><span class="wwb-guide-label">' . esc_html__( 'AVOID COMMON TRAPS', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Good SEO is not a numbers game', 'wwb-seo-master' ) . '</h2></header><div><article><h3>' . esc_html__( 'Do not force length', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'There is no preferred article word count or fixed meta-description length that guarantees better rankings. Be complete, specific and concise.', 'wwb-seo-master' ) . '</p></article><article><h3>' . esc_html__( 'Do not force keywords', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Use the words your audience understands, but write naturally. Repetition does not make an unhelpful page more useful.', 'wwb-seo-master' ) . '</p></article><article><h3>' . esc_html__( 'Do not add unrelated schema', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Structured data should describe the visible content. It can make a page eligible for features, but does not guarantee that they appear.', 'wwb-seo-master' ) . '</p></article></div></section>';

		echo '<section class="wwb-guide-next"><div><span class="wwb-guide-label">' . esc_html__( 'READY FOR A HEALTH CHECK?', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Return to Overview and choose the next action', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Overview summarizes what matters now. Use Next actions for the detailed priority queue instead of trying to fix everything at once.', 'wwb-seo-master' ) . '</p></div><a class="button button-primary button-hero" href="' . esc_url( $this->adminUrl( 'wwb-seo-v4-overview' ) ) . '">' . esc_html__( 'Open Overview', 'wwb-seo-master' ) . '</a></section>';

		echo '<footer class="wwb-guide-sources"><strong>' . esc_html__( 'Learn from primary guidance:', 'wwb-seo-master' ) . '</strong> <a href="https://developers.google.com/search/docs/fundamentals/seo-starter-guide" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Google SEO Starter Guide', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a><a href="https://developers.google.com/search/docs/fundamentals/creating-helpful-content" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Creating helpful content', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a><a href="https://developers.google.com/search/docs/appearance/snippet" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Snippets and descriptions', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a></footer></div>';
	}

	private function step( int $number, string $title, string $badge, string $badgeClass, string $action, string $reason, string $page, string $button ): void {
		echo '<article class="wwb-guide-step"><div class="wwb-guide-number" aria-hidden="true">' . esc_html( (string) $number ) . '</div><div class="wwb-guide-step-body"><header><h3>' . esc_html( $title ) . '</h3><span class="wwb-guide-badge is-' . esc_attr( $badgeClass ) . '">' . esc_html( $badge ) . '</span></header><p>' . esc_html( $action ) . '</p><div class="wwb-guide-why"><strong>' . esc_html__( 'Why it matters:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $reason ) . '</div><a class="button" href="' . esc_url( $this->adminUrl( $page ) ) . '">' . esc_html( $button ) . '<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a></div></article>';
	}

	private function workspace( string $title, string $description, string $page ): void {
		echo '<article class="wwb-guide-card"><h3>' . esc_html( $title ) . '</h3><p class="wwb-guide-muted">' . esc_html( $description ) . '</p><p><a class="button" href="' . esc_url( $this->adminUrl( $page ) ) . '">' . esc_html__( 'Open workspace', 'wwb-seo-master' ) . '<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a></p></article>';
	}

	private function concept( string $title, string $description ): void {
		echo '<article class="wwb-guide-card"><h3>' . esc_html( $title ) . '</h3><p class="wwb-guide-muted">' . esc_html( $description ) . '</p></article>';
	}

	private function adminUrl( string $page ): string {
		return add_query_arg( 'page', $page, admin_url( 'admin.php' ) );
	}
}
