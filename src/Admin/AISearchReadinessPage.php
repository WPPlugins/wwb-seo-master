<?php
/** AI visibility and search-readiness admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Analysis\AISearchReadiness;
use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\SearchConsole;

final class AISearchReadinessPage {
	public function __construct( private AISearchReadiness $center, private SearchConsole $searchConsole, private Options $options ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'AI Visibility Center', 'wwb-seo-master' ), __( 'AI Visibility', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-ai-readiness', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-ai-readiness' ) {
			wp_enqueue_style( 'wwb-seo-ai-readiness', plugins_url( 'assets/admin-ai-readiness.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function refresh(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wwb_seo_ai_readiness_refresh' );
		$this->center->refresh();
		if ( current_user_can( Capabilities::MANAGE_SETTINGS ) && $this->searchConsole->connected() ) {
			$this->searchConsole->clearCache();
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-ai-readiness', 'refreshed' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$report = $this->center->report();
		echo '<div class="wrap wwb-ai-ready">';
		$this->hero();
		if ( isset( $_GET['refreshed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'AI visibility evidence and local readiness were refreshed.', 'wwb-seo-master' ) . '</p></div>';
		}
		$this->legend();
		$this->visibility();
		$this->googleAIReports();
		$this->eligibility();
		$this->bingPreferences();
		if ( $report['generated'] === '' ) {
			echo '<section class="wwb-ai-ready-empty"><span class="dashicons dashicons-search"></span><h2>' . esc_html__( 'Build local evidence before measuring readiness', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Run the analysis to review entity clarity, content structure, evidence and crawler access locally. No prompts or content leave WordPress.', 'wwb-seo-master' ) . '</p></section></div>';
			return;
		}
		$this->score( $report );
		$this->foundations( $report );
		$this->pages( $report );
		echo '<p class="description">' . esc_html__( 'Local readiness analyzes up to 500 recently modified published pages. Measured Google evidence, local checks and recommendations are kept separate so estimates are never presented as traffic data.', 'wwb-seo-master' ) . '</p></div>';
	}

	private function hero(): void {
		echo '<section class="wwb-ai-ready-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'AI Visibility Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Understand measured search discovery, confirm eligibility for AI search and improve content that machines can verify and cite—without pretending that a score guarantees visibility.', 'wwb-seo-master' ) . '</p></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_ai_readiness_refresh">';
		wp_nonce_field( 'wwb_seo_ai_readiness_refresh' );
		echo '<button class="button button-primary">' . esc_html__( 'Refresh visibility evidence', 'wwb-seo-master' ) . '</button></form></section>';
	}

	private function legend(): void {
		echo '<section class="wwb-ai-evidence-legend"><div><span class="wwb-ai-evidence-badge is-measured">' . esc_html__( 'Measured', 'wwb-seo-master' ) . '</span><p>' . esc_html__( 'Read-only data returned by Google Search Console.', 'wwb-seo-master' ) . '</p></div><div><span class="wwb-ai-evidence-badge is-local">' . esc_html__( 'Verified locally', 'wwb-seo-master' ) . '</span><p>' . esc_html__( 'Observable settings, crawler access, metadata and content signals.', 'wwb-seo-master' ) . '</p></div><div><span class="wwb-ai-evidence-badge is-guidance">' . esc_html__( 'Guidance', 'wwb-seo-master' ) . '</span><p>' . esc_html__( 'A prioritized recommendation—not measured traffic or a ranking promise.', 'wwb-seo-master' ) . '</p></div></section>';
	}

	private function visibility(): void {
		echo '<section class="wwb-ai-visibility"><header><div><span>' . esc_html__( 'Measured Google evidence', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'How people discover this website', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'The latest finalized 28-day window available through the read-only Search Console API.', 'wwb-seo-master' ) . '</p></header>';
		if ( ! $this->searchConsole->connected() || $this->searchConsole->property() === '' ) {
			echo '<div class="wwb-ai-connect"><span class="dashicons dashicons-chart-area"></span><div><h3>' . esc_html__( 'Connect optional Google evidence', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Local readiness works without an account. Connect Search Console when you want measured branded and visual-search evidence.', 'wwb-seo-master' ) . '</p></div>';
			if ( current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
				echo '<a class="button button-primary" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-v4-search-console', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Open Search Console setup', 'wwb-seo-master' ) . '</a>';
			}
			echo '</div></section>';
			return;
		}
		$reports = $this->searchConsole->discoveryReports( 28 );
		if ( is_wp_error( $reports ) ) {
			echo '<div class="wwb-ai-connect is-warning"><span class="dashicons dashicons-warning"></span><div><h3>' . esc_html__( 'Google evidence could not be refreshed', 'wwb-seo-master' ) . '</h3><p>' . esc_html( $reports->get_error_message() ) . '</p></div>';
			if ( current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
				echo '<a class="button" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-v4-search-console', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Review connection', 'wwb-seo-master' ) . '</a>';
			}
			echo '</div></section>';
			return;
		}
		echo '<div class="wwb-ai-metrics">';
		$this->metric( __( 'Branded discovery', 'wwb-seo-master' ), $reports['branded'] ?? array(), __( 'Google classifies searches only for eligible properties with sufficient data.', 'wwb-seo-master' ) );
		$this->metric( __( 'Visual and multimodal search', 'wwb-seo-master' ), $reports['multimodal'] ?? array(), __( 'Discovery from Google Lens, Circle to Search and image uploads.', 'wwb-seo-master' ) );
		echo '</div></section>';
	}

	private function googleAIReports(): void {
		echo '<section class="wwb-ai-visibility"><header><div><span>' . esc_html__( 'Google report', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Generative AI visibility', 'wwb-seo-master' ) . '</h2></div></header>';
		echo '<div class="wwb-ai-connect"><span class="dashicons dashicons-chart-area" aria-hidden="true"></span><div><h3>' . esc_html__( 'Find questions your website could answer better', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'In Search Console, use AI query groups in Insights to spot questions worth answering with first-hand examples or original research. Use the generative AI performance report to review clicks and click-through rate where Google provides them.', 'wwb-seo-master' ) . '</p><p>' . esc_html__( 'View these reports in your Google account. The read-only connection in WWB currently covers other Search Console reports, including branded and visual search.', 'wwb-seo-master' ) . '</p></div><a class="button" href="https://search.google.com/search-console">' . esc_html__( 'Open Google Search Console', 'wwb-seo-master' ) . '</a></div></section>';
	}

	private function metric( string $title, array $report, string $description ): void {
		$available = ( $report['status'] ?? '' ) === 'available';
		$totals    = is_array( $report['totals'] ?? null ) ? $report['totals'] : array();
		echo '<article class="wwb-ai-metric ' . ( $available ? 'is-available' : 'is-unavailable' ) . '"><span class="wwb-ai-evidence-badge is-measured">' . esc_html__( 'Measured', 'wwb-seo-master' ) . '</span><h3>' . esc_html( $title ) . '</h3>';
		if ( $available ) {
			echo '<strong>' . esc_html( number_format_i18n( (float) ( $totals['clicks'] ?? 0 ), 0 ) ) . '</strong><small>' . esc_html__( 'clicks', 'wwb-seo-master' ) . '</small><dl><div><dt>' . esc_html__( 'Impressions', 'wwb-seo-master' ) . '</dt><dd>' . esc_html( number_format_i18n( (float) ( $totals['impressions'] ?? 0 ), 0 ) ) . '</dd></div><div><dt>' . esc_html__( 'CTR', 'wwb-seo-master' ) . '</dt><dd>' . esc_html( number_format_i18n( (float) ( $totals['ctr'] ?? 0 ) * 100, 1 ) ) . '%</dd></div></dl>';
		} else {
			echo '<strong class="wwb-ai-unavailable">' . esc_html__( 'Not available', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'Google did not return this report. This does not mean zero traffic.', 'wwb-seo-master' ) . '</p>';
		}
		echo '<p>' . esc_html( $description ) . '</p></article>';
	}

	private function bingPreferences(): void {
		echo '<section class="wwb-ai-visibility"><header><div><span>' . esc_html__( 'Microsoft Bing', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Review Bing AI preferences', 'wwb-seo-master' ) . '</h2></div></header>';
		echo '<div class="wwb-ai-connect"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><div><h3>' . esc_html__( 'Check existing NoArchive and NoCache directives', 'wwb-seo-master' ) . '</h3><p>' . esc_html__( 'Check your theme, SEO plugins and server headers for these older directives before adopting the new Bing preferences. Microsoft treats AI training and use as a source in AI answers as separate choices. Restricting use in AI answers can reduce visibility in those answers while keeping pages eligible for ordinary Bing search.', 'wwb-seo-master' ) . '</p></div><a class="button" href="https://blogs.bing.com/search/2026/10/your-content-your-choice-clearer-preferences-for-training-and-grounding/">' . esc_html__( 'Read Microsoft’s transition guidance', 'wwb-seo-master' ) . '</a></div></section>';
	}

	private function eligibility(): void {
		$controls = $this->options->enabled( 'crawler_controls' );
		$checks = array(
			array( get_option( 'blog_public', '1' ) === '1' ? 'pass' : 'fail', __( 'Public search visibility', 'wwb-seo-master' ), get_option( 'blog_public', '1' ) === '1' ? __( 'WordPress allows search engines to index the website.', 'wwb-seo-master' ) : __( 'WordPress is asking search engines not to index the website.', 'wwb-seo-master' ) ),
			array( ! $controls || $this->options->get( 'ai_search', 'allow' ) === 'allow' ? 'pass' : 'fail', __( 'AI search crawlers', 'wwb-seo-master' ), ! $controls || $this->options->get( 'ai_search', 'allow' ) === 'allow' ? __( 'WWB does not block supported AI search crawlers.', 'wwb-seo-master' ) : __( 'WWB blocks AI search crawlers, which can reduce visibility in AI answers.', 'wwb-seo-master' ) ),
			array( ! $controls || $this->options->get( 'ai_user', 'allow' ) === 'allow' ? 'pass' : 'review', __( 'User-requested retrieval', 'wwb-seo-master' ), ! $controls || $this->options->get( 'ai_user', 'allow' ) === 'allow' ? __( 'WWB allows supported tools to retrieve pages when a user asks.', 'wwb-seo-master' ) : __( 'User-requested AI retrieval is blocked by the current crawler policy.', 'wwb-seo-master' ) ),
			array( 'neutral', __( 'Model training preference', 'wwb-seo-master' ), $this->options->get( 'ai_training', 'allow' ) === 'allow' ? __( 'Model-training crawlers are allowed. This is separate from search visibility.', 'wwb-seo-master' ) : __( 'Model-training crawlers are blocked. This does not automatically block AI search visibility.', 'wwb-seo-master' ) ),
		);
		echo '<section class="wwb-ai-eligibility"><header><div><span>' . esc_html__( 'Eligibility and crawler controls', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Can AI search systems access the website?', 'wwb-seo-master' ) . '</h2></div>';
		if ( current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			echo '<a href="' . esc_url( add_query_arg( 'page', 'wwb-seo-settings', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Review crawler policy', 'wwb-seo-master' ) . '</a>';
		}
		echo '</header><div>';
		foreach ( $checks as $check ) {
			$icon = $check[0] === 'pass' ? 'dashicons-yes-alt' : ( $check[0] === 'neutral' ? 'dashicons-info-outline' : 'dashicons-warning' );
			echo '<article class="is-' . esc_attr( $check[0] ) . '"><span class="dashicons ' . esc_attr( $icon ) . '"></span><div><strong>' . esc_html( $check[1] ) . '</strong><p>' . esc_html( $check[2] ) . '</p></div></article>';
		}
		echo '</div><aside><strong>' . esc_html__( 'Google AI visibility control', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'Google manages inclusion in generative Search features inside Search Console. Its read-only API cannot verify or change that setting.', 'wwb-seo-master' ) . '</p><a target="_blank" rel="noopener noreferrer" href="https://search.google.com/search-console">' . esc_html__( 'Check the setting in Google Search Console', 'wwb-seo-master' ) . ' ↗</a></aside></section>';
	}

	private function score( array $report ): void {
		$summary = $report['summary'];
		echo '<section class="wwb-ai-score"><div class="wwb-ai-ring" style="--score:' . esc_attr( (string) $report['score'] ) . '"><strong>' . esc_html( (string) $report['score'] ) . '</strong><small>/100</small></div><div><span>' . esc_html__( 'Local readiness—not visibility', 'wwb-seo-master' ) . '</span><h2>' . esc_html( $report['score'] >= 75 ? __( 'Strong foundation', 'wwb-seo-master' ) : ( $report['score'] >= 50 ? __( 'Useful foundation with gaps', 'wwb-seo-master' ) : __( 'Important foundations are missing', 'wwb-seo-master' ) ) ) . '</h2><p>' . esc_html__( 'This score reflects observable local signals only. It never claims that an AI system displayed, cited or ranked the website.', 'wwb-seo-master' ) . '</p></div><div class="wwb-ai-counts"><b>' . esc_html( (string) $summary['strong'] ) . '</b> ' . esc_html__( 'strong', 'wwb-seo-master' ) . '<b>' . esc_html( (string) $summary['review'] ) . '</b> ' . esc_html__( 'review', 'wwb-seo-master' ) . '<b>' . esc_html( (string) $summary['weak'] ) . '</b> ' . esc_html__( 'weak', 'wwb-seo-master' ) . '</div></section>';
	}

	private function foundations( array $report ): void {
		echo '<section class="wwb-ai-site"><h2>' . esc_html__( 'Site-wide AI discovery foundations', 'wwb-seo-master' ) . '</h2><div>';
		foreach ( $report['site'] as $check ) {
			echo '<article class="' . ( $check['passed'] ? 'is-pass' : 'is-gap' ) . '"><span class="dashicons ' . ( $check['passed'] ? 'dashicons-yes-alt' : 'dashicons-marker' ) . '"></span><div><strong>' . esc_html( $check['label'] ) . '</strong><p>' . esc_html( $check['passed'] ? __( 'Verified locally.', 'wwb-seo-master' ) : $check['action'] ) . '</p></div><b>' . esc_html( (string) $check['points'] ) . '/' . esc_html( (string) $check['max'] ) . '</b></article>';
		}
		echo '</div></section>';
	}

	private function pages( array $report ): void {
		echo '<section class="wwb-ai-pages"><header><div><span>' . esc_html__( 'Page readiness', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Where to improve first', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'Lowest-scoring published pages appear first. Suggestions are review-first and never change content automatically.', 'wwb-seo-master' ) . '</p></header><div class="wwb-ai-page-list">';
		foreach ( array_slice( $report['items'], 0, 100 ) as $item ) {
			$gaps = array_values( array_filter( $item['checks'], static fn( $check ) => ! $check['passed'] ) );
			echo '<article class="is-' . esc_attr( $item['status'] ) . '"><div class="wwb-ai-page-score"><strong>' . esc_html( (string) $item['score'] ) . '</strong><small>' . esc_html__( 'readiness', 'wwb-seo-master' ) . '</small></div><div><h3>' . esc_html( $item['title'] ) . '</h3><p class="wwb-ai-meta">' . esc_html( sprintf( /* translators: 1: Word count. 2: Days since the page was updated. */ __( '%1$d words · updated %2$d days ago', 'wwb-seo-master' ), $item['words'], $item['age'] ) ) . '</p><ul>';
			foreach ( array_slice( $gaps, 0, 3 ) as $gap ) {
				echo '<li><strong>' . esc_html( $gap['label'] ) . ':</strong> ' . esc_html( $gap['action'] ) . '</li>';
			}
			echo '</ul></div><div class="wwb-ai-actions"><a class="button button-primary" href="' . esc_url( $item['edit_url'] . '#wwb_seo_v4' ) . '">' . esc_html__( 'Improve content', 'wwb-seo-master' ) . '</a><a class="button" target="_blank" rel="noopener noreferrer" href="' . esc_url( $item['url'] ) . '">' . esc_html__( 'View page', 'wwb-seo-master' ) . '</a></div></article>';
		}
		echo '</div></section>';
	}
}
