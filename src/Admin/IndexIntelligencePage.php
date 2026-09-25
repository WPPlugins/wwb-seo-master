<?php
/** Index Intelligence Center admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Mutating handlers call authorize(), which verifies capability and nonce before reading form data.

use WildWebBuilder\SEOMaster\Analysis\IndexIntelligence;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class IndexIntelligencePage {
	public function __construct( private IndexIntelligence $center ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Index Intelligence Center', 'wwb-seo-master' ), __( 'Index Intelligence', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-v4-indexability', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-v4-indexability' ) {
			wp_enqueue_style( 'wwb-seo-index-intelligence', plugins_url( 'assets/admin-index-intelligence.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function scan(): void {
		$this->authorize( 'wwb_seo_index_scan' );
		$this->center->scan();
		$this->redirect( 'scanned' );
	}

	public function inspect(): void {
		$this->authorize( 'wwb_seo_index_inspect' );
		$postId = absint( $_POST['post_id'] ?? 0 );
		$result = $this->center->inspect( $postId );
		$this->redirect( is_wp_error( $result ) ? 'inspection_error' : 'inspected' );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		$report = $this->center->report();
		$items  = $report['items'];
		$localBlocked = count( array_filter( $items, static fn( $item ) => $item['local'] === 'blocked' ) );
		$notInSitemap = count( array_filter( $items, static fn( $item ) => ! $item['sitemap'] ) );
		$googleIssues = 0;
		foreach ( $report['inspections'] as $inspection ) { if ( ( $inspection['verdict'] ?? '' ) !== 'pass' ) { ++$googleIssues; } }
		echo '<div class="wrap wwb-index"><section class="wwb-index-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'Index Intelligence Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Follow every important URL from its WordPress settings to the signals Google reports—without confusing “indexable” with “indexed”.', 'wwb-seo-master' ) . '</p></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_index_scan">';
		wp_nonce_field( 'wwb_seo_index_scan' );
		echo '<button class="button button-primary">' . esc_html__( 'Scan local signals', 'wwb-seo-master' ) . '</button></form></section>';
		$this->notices();
		if ( $report['generated'] === '' ) { $this->emptyState(); echo '</div>'; return; }
		/* translators: %s: UTC date and time of the local indexability scan. */
		echo '<p class="description wwb-index-updated">' . esc_html( sprintf( __( 'Local signals scanned: %s UTC', 'wwb-seo-master' ), $report['generated'] ) ) . '</p><section class="wwb-index-stats"><div><strong>' . esc_html( (string) count( $items ) ) . '</strong><span>' . esc_html__( 'published URLs', 'wwb-seo-master' ) . '</span></div><div class="is-warning"><strong>' . esc_html( (string) $localBlocked ) . '</strong><span>' . esc_html__( 'locally blocked', 'wwb-seo-master' ) . '</span></div><div class="is-warning"><strong>' . esc_html( (string) $notInSitemap ) . '</strong><span>' . esc_html__( 'outside sitemap', 'wwb-seo-master' ) . '</span></div><div class="is-danger"><strong>' . esc_html( (string) $googleIssues ) . '</strong><span>' . esc_html__( 'Google issues', 'wwb-seo-master' ) . '</span></div></section>';
		if ( ! $this->center->connected() ) { echo '<div class="wwb-index-connect"><span class="dashicons dashicons-google"></span><div><h2>' . esc_html__( 'Add Google evidence when you need it', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Local checks work without an account. Connect the optional read-only Search Console integration to inspect individual URLs and compare Google’s selected canonical.', 'wwb-seo-master' ) . '</p></div><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-search-console' ) ) . '">' . esc_html__( 'Open Search Console setup', 'wwb-seo-master' ) . '</a></div>'; }
		echo '<section class="wwb-index-guide"><div><b>1</b><span><strong>' . esc_html__( 'Published', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'The URL exists publicly.', 'wwb-seo-master' ) . '</small></span></div><i></i><div><b>2</b><span><strong>' . esc_html__( 'Allowed', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Robots and canonical agree.', 'wwb-seo-master' ) . '</small></span></div><i></i><div><b>3</b><span><strong>' . esc_html__( 'Discoverable', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'The sitemap can include it.', 'wwb-seo-master' ) . '</small></span></div><i></i><div><b>4</b><span><strong>' . esc_html__( 'Google evidence', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Inspection confirms the outcome.', 'wwb-seo-master' ) . '</small></span></div></section>';
		echo '<section class="wwb-index-table-wrap"><table class="wwb-index-table"><thead><tr><th>' . esc_html__( 'Content', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Local permission', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Canonical', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Sitemap', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Google evidence', 'wwb-seo-master' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'Actions', 'wwb-seo-master' ) . '</span></th></tr></thead><tbody>';
		foreach ( $items as $item ) { $this->row( $item, $report['inspections'][ $item['post_id'] ] ?? array() ); }
		echo '</tbody></table></section></div>';
	}

	private function row( array $item, array $google ): void {
		$localGood = $item['local'] === 'indexable';
		$googleKnown = $google !== array();
		$googleGood = ( $google['verdict'] ?? '' ) === 'pass';
		$canonicalMatch = ! $googleKnown || empty( $google['googleCanonical'] ) || $this->sameUrl( $item['canonical'], (string) $google['googleCanonical'] );
		echo '<tr><td><strong>' . esc_html( $item['title'] ) . '</strong><small>' . esc_html( $item['post_type'] ) . ' · ' . esc_html( wp_parse_url( $item['url'], PHP_URL_PATH ) ?: '/' ) . '</small>';
		if ( $item['issues'] !== array() ) { echo '<details><summary>' . esc_html__( 'Why this needs review', 'wwb-seo-master' ) . '</summary><ul>'; foreach ( $item['issues'] as $issue ) { echo '<li>' . esc_html( $issue ) . '</li>'; } echo '</ul></details>'; }
		echo '</td><td>' . wp_kses_post( $this->badge( $localGood, $localGood ? __( 'Indexable', 'wwb-seo-master' ) : __( 'Blocked', 'wwb-seo-master' ) ) ) . '<small>' . esc_html( $item['robots'] ) . '</small></td><td>' . wp_kses_post( $this->badge( $canonicalMatch, $canonicalMatch ? __( 'Aligned', 'wwb-seo-master' ) : __( 'Mismatch', 'wwb-seo-master' ) ) ) . '<small title="' . esc_attr( $item['canonical'] ) . '">' . esc_html( wp_parse_url( $item['canonical'], PHP_URL_PATH ) ?: '/' ) . '</small></td><td>' . wp_kses_post( $this->badge( (bool) $item['sitemap'], $item['sitemap'] ? __( 'Included', 'wwb-seo-master' ) : __( 'Excluded', 'wwb-seo-master' ) ) ) . '</td><td>';
		if ( $googleKnown ) {
			/* translators: %s: Date when Google last crawled the URL. */
			$lastCrawl = $google['lastCrawlTime'] ? sprintf( __( 'Last crawl: %s', 'wwb-seo-master' ), mysql2date( get_option( 'date_format' ), $google['lastCrawlTime'] ) ) : __( 'No crawl date', 'wwb-seo-master' );
			echo wp_kses_post( $this->badge( $googleGood, $googleGood ? __( 'Pass', 'wwb-seo-master' ) : __( 'Review', 'wwb-seo-master' ) ) ) . '<small>' . esc_html( $google['coverageState'] ?: __( 'No coverage detail', 'wwb-seo-master' ) ) . '</small><small>' . esc_html( $lastCrawl ) . '</small>';
		}
		else { echo '<span class="wwb-index-unknown">' . esc_html__( 'Not inspected', 'wwb-seo-master' ) . '</span>'; }
		echo '</td><td><a class="button" href="' . esc_url( ( get_edit_post_link( $item['post_id'], 'raw' ) ?: '' ) . '#wwb_seo_v4' ) . '">' . esc_html__( 'Fix settings', 'wwb-seo-master' ) . '</a>';
		if ( $this->center->connected() ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_index_inspect"><input type="hidden" name="post_id" value="' . esc_attr( (string) $item['post_id'] ) . '">'; wp_nonce_field( 'wwb_seo_index_inspect' ); echo '<button class="button-link">' . esc_html( $googleKnown ? __( 'Refresh Google data', 'wwb-seo-master' ) : __( 'Inspect with Google', 'wwb-seo-master' ) ) . '</button></form>'; }
		echo '</td></tr>';
	}

	private function badge( bool $good, string $label ): string { return '<span class="wwb-index-badge ' . esc_attr( $good ? 'is-good' : 'is-bad' ) . '"><i></i>' . esc_html( $label ) . '</span>'; }
	private function emptyState(): void { echo '<section class="wwb-index-empty"><span class="dashicons dashicons-search"></span><h2>' . esc_html__( 'See the complete indexability chain', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Run a local scan to find conflicting robots, canonical and sitemap signals across published content. Nothing is changed automatically.', 'wwb-seo-master' ) . '</p></section>'; }
	private function notices(): void { if ( isset( $_GET['scanned'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Local indexability signals scanned.', 'wwb-seo-master' ) . '</p></div>'; } if ( isset( $_GET['inspected'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Google inspection evidence updated.', 'wwb-seo-master' ) . '</p></div>'; } if ( isset( $_GET['inspection_error'] ) ) { echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Google could not inspect this URL. Check the selected property and connection.', 'wwb-seo-master' ) . '</p></div>'; } } // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notices after nonce-protected redirects.
	private function authorize( string $nonce ): void { if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } check_admin_referer( $nonce ); }
	private function redirect( string $notice ): void { wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-v4-indexability', $notice => 1 ), admin_url( 'admin.php' ) ) ); exit; }
	private function sameUrl( string $left, string $right ): bool { return untrailingslashit( strtolower( $left ) ) === untrailingslashit( strtolower( $right ) ); }
}
