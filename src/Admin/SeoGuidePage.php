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

		echo '<div class="wrap wwb-guide"><section class="wwb-guide-hero"><div><span>' . esc_html__( 'WWB SEO MASTER · PRACTICAL GUIDE', 'wwb-seo-master' ) . '</span><h1>' . esc_html__( 'A clear path to stronger SEO', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Follow these steps in order when setting up a site or improving existing content. Each step explains what to do, why it matters and where to do it.', 'wwb-seo-master' ) . '</p></div><a class="button button-primary" href="#wwb-guide-workflow">' . esc_html__( 'Start the guide', 'wwb-seo-master' ) . '</a></section>';

		echo '<section class="wwb-guide-note"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><div><h2>' . esc_html__( 'Use the score as guidance—not as a promise', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'A higher score means that more controllable checks are complete. It cannot guarantee rankings. Relevance, helpful content, competition and search-engine decisions still matter.', 'wwb-seo-master' ) . '</p></div></section>';

		echo '<section id="wwb-guide-workflow" class="wwb-guide-workflow" aria-labelledby="wwb-guide-workflow-title"><header><span class="wwb-guide-label">' . esc_html__( 'RECOMMENDED WORKFLOW', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-workflow-title">' . esc_html__( 'Do the important work in the right order', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Start with access and indexability, then improve individual pages and finally monitor the result.', 'wwb-seo-master' ) . '</p></header><div class="wwb-guide-steps">';
		$this->step( 1, __( 'Set the foundation', 'wwb-seo-master' ), __( 'Essential', 'wwb-seo-master' ), 'essential', __( 'Check the public identity, core modules and archive settings. Make sure the site is not globally discouraging search engines while it is meant to be public.', 'wwb-seo-master' ), __( 'Consistent site information supports metadata and schema. A blocked site cannot benefit from otherwise excellent optimization.', 'wwb-seo-master' ), 'wwb-seo-settings', __( 'Open Settings', 'wwb-seo-master' ) );
		$this->step( 2, __( 'Review titles and descriptions', 'wwb-seo-master' ), __( 'Essential', 'wwb-seo-master' ), 'essential', __( 'Give important pages clear, accurate and distinct titles. Add a concise description that summarizes the page for people deciding whether to visit.', 'wwb-seo-master' ), __( 'Titles help users and search engines understand a result. Google may use your description or choose a more relevant passage from the page.', 'wwb-seo-master' ), 'wwb-seo-content', __( 'Open Content Portfolio', 'wwb-seo-master' ) );
		$this->step( 3, __( 'Confirm indexing and canonical URLs', 'wwb-seo-master' ), __( 'Essential', 'wwb-seo-master' ), 'essential', __( 'Use noindex only when a page should stay out of search. Confirm that the canonical URL represents the preferred version and that important pages can appear in the sitemap.', 'wwb-seo-master' ), __( 'Canonical signals consolidate duplicate URLs. A sitemap helps discovery, but neither a sitemap nor a canonical tag forces Google to index a URL.', 'wwb-seo-master' ), 'wwb-seo-v4-indexability', __( 'Open Index Intelligence', 'wwb-seo-master' ) );
		$this->step( 4, __( 'Improve the page for its reader', 'wwb-seo-master' ), __( 'Recommended', 'wwb-seo-master' ), 'recommended', __( 'Use one clear main heading, answer the search intent directly, add original value and describe meaningful images. Choose schema only when it accurately describes the visible page.', 'wwb-seo-master' ), __( 'Helpful, trustworthy content is more valuable than repeating keywords or reaching an arbitrary word count.', 'wwb-seo-master' ), 'wwb-seo-v4-audit', __( 'Run SEO Audit', 'wwb-seo-master' ) );
		$this->step( 5, __( 'Build useful internal paths', 'wwb-seo-master' ), __( 'Recommended', 'wwb-seo-master' ), 'recommended', __( 'Link related pages with descriptive link text. Give important pages relevant incoming links and review pages that have no clear place in the site structure.', 'wwb-seo-master' ), __( 'Internal links help visitors navigate and help search engines discover pages and understand how your topics relate.', 'wwb-seo-master' ), 'wwb-seo-link-graph', __( 'Open Link Graph', 'wwb-seo-master' ) );
		$this->step( 6, __( 'Validate, publish and monitor', 'wwb-seo-master' ), __( 'Ongoing', 'wwb-seo-master' ), 'optional', __( 'Resolve genuine technical blockers, publish when the page is useful, then use optional read-only Search Console data to compare local checks with Google evidence.', 'wwb-seo-master' ), __( 'SEO changes take time. Monitoring helps you improve from evidence instead of repeatedly changing pages based only on a local score.', 'wwb-seo-master' ), 'wwb-seo-v4-search-console', __( 'Open Search Console', 'wwb-seo-master' ) );
		echo '</div></section>';

		echo '<div class="wwb-guide-columns"><section class="wwb-guide-card" aria-labelledby="wwb-guide-score-title"><span class="wwb-guide-label">' . esc_html__( 'UNDERSTAND THE AUDIT', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-score-title">' . esc_html__( 'What the colors mean', 'wwb-seo-master' ) . '</h2><ul class="wwb-guide-signals"><li class="is-red"><strong>' . esc_html__( 'Red · needs attention', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'A verified problem or missing essential that can affect the page.', 'wwb-seo-master' ) . '</span></li><li class="is-amber"><strong>' . esc_html__( 'Amber · review it', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'Context matters. Check the recommendation and decide whether it fits this page.', 'wwb-seo-master' ) . '</span></li><li class="is-blue"><strong>' . esc_html__( 'Blue · optional opportunity', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'An enhancement to consider. Advisory items do not reduce the SEO score.', 'wwb-seo-master' ) . '</span></li></ul><p class="wwb-guide-muted">' . esc_html__( 'A page does not need every optional feature, every schema type or a perfect score.', 'wwb-seo-master' ) . '</p></section>';

		echo '<section class="wwb-guide-card" aria-labelledby="wwb-guide-checklist-title"><span class="wwb-guide-label">' . esc_html__( 'BEFORE YOU PUBLISH', 'wwb-seo-master' ) . '</span><h2 id="wwb-guide-checklist-title">' . esc_html__( 'A simple page checklist', 'wwb-seo-master' ) . '</h2><ul class="wwb-guide-checklist"><li>' . esc_html__( 'The page has one clear purpose and satisfies the visitor’s likely need.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'The title and main heading describe the page accurately.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'The description is useful and specific rather than stuffed with keywords.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Indexing, canonical and sitemap choices are intentional.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Important images have meaningful alternative text; decorative images do not.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Relevant pages link to and from this page naturally.', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Schema matches content people can actually see on the page.', 'wwb-seo-master' ) . '</li></ul></section></div>';

		echo '<section class="wwb-guide-mistakes"><header><span class="wwb-guide-label">' . esc_html__( 'AVOID COMMON TRAPS', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Good SEO is not a numbers game', 'wwb-seo-master' ) . '</h2></header><div><article><h3>' . esc_html__( 'Do not force length', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'There is no preferred article word count or fixed meta-description length that guarantees better rankings. Be complete, specific and concise.', 'wwb-seo-master' ) . '</p></article><article><h3>' . esc_html__( 'Do not force keywords', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Use the words your audience understands, but write naturally. Repetition does not make an unhelpful page more useful.', 'wwb-seo-master' ) . '</p></article><article><h3>' . esc_html__( 'Do not add unrelated schema', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Structured data should describe the visible content. It can make a page eligible for features, but does not guarantee that they appear.', 'wwb-seo-master' ) . '</p></article></div></section>';

		echo '<section class="wwb-guide-next"><div><span class="wwb-guide-label">' . esc_html__( 'READY FOR A HEALTH CHECK?', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Let the Command Center choose the next action', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'After completing the foundations, use the prioritized queue instead of trying to fix everything at once.', 'wwb-seo-master' ) . '</p></div><a class="button button-primary button-hero" href="' . esc_url( $this->adminUrl( 'wwb-seo-v4-overview' ) ) . '">' . esc_html__( 'Open Command Center', 'wwb-seo-master' ) . '</a></section>';

		echo '<footer class="wwb-guide-sources"><strong>' . esc_html__( 'Learn from primary guidance:', 'wwb-seo-master' ) . '</strong> <a href="https://developers.google.com/search/docs/fundamentals/seo-starter-guide" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Google SEO Starter Guide', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a><a href="https://developers.google.com/search/docs/fundamentals/creating-helpful-content" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Creating helpful content', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a><a href="https://developers.google.com/search/docs/appearance/snippet" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Snippets and descriptions', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a></footer></div>';
	}

	private function step( int $number, string $title, string $badge, string $badgeClass, string $action, string $reason, string $page, string $button ): void {
		echo '<article class="wwb-guide-step"><div class="wwb-guide-number" aria-hidden="true">' . esc_html( (string) $number ) . '</div><div class="wwb-guide-step-body"><header><h3>' . esc_html( $title ) . '</h3><span class="wwb-guide-badge is-' . esc_attr( $badgeClass ) . '">' . esc_html( $badge ) . '</span></header><p>' . esc_html( $action ) . '</p><div class="wwb-guide-why"><strong>' . esc_html__( 'Why it matters:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $reason ) . '</div><a class="button" href="' . esc_url( $this->adminUrl( $page ) ) . '">' . esc_html( $button ) . '<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a></div></article>';
	}

	private function adminUrl( string $page ): string {
		return add_query_arg( 'page', $page, admin_url( 'admin.php' ) );
	}
}
