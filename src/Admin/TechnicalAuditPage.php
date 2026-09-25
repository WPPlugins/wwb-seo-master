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

use WildWebBuilder\SEOMaster\Core\Capabilities;

use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;

final class TechnicalAuditPage {
	public function __construct( private TechnicalScanner $scanner ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Technical SEO', 'wwb-seo-master' ), __( 'Technical SEO', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-v4-technical', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-v4-technical' ) {
			wp_enqueue_style( 'wwb-seo-rendered-inspector', plugins_url( 'assets/admin-rendered-inspector.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;}
		$report = $this->scanner->report();
		echo '<div class="wrap wwb-technical"><section class="wwb-technical-hero"><div><span class="wwb-technical-eyebrow">WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'Technical SEO & Rendered Inspector', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Inspect what visitors and crawlers actually receive—not only what is stored in the editor. Find hidden headings, duplicate output and template-level conflicts with clear source hints.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_technical_scan"><input type="hidden" name="offset" value="0">';
		wp_nonce_field( 'wwb_seo_technical_scan' );
		submit_button( __( 'Inspect published pages', 'wwb-seo-master' ), 'primary', 'submit', false );
		echo '</form></section><section class="wwb-rendered-trust"><div><span class="dashicons dashicons-visibility"></span><strong>' . esc_html__( 'Final HTML', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Sees theme and plugin output missed by editor-only checks.', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-admin-site-alt3"></span><strong>' . esc_html__( 'Same-site only', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Only published URLs belonging to this WordPress site are requested.', 'wwb-seo-master' ) . '</small></div><div><span class="dashicons dashicons-shield-alt"></span><strong>' . esc_html__( 'Private by design', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'HTML stays inside WordPress and is never sent to WWB.', 'wwb-seo-master' ) . '</small></div></section>';
		if ( ( $report['status'] ?? '' ) === 'running' ) {
			$processed = absint( $report['processed'] ?? 0 );
			$total     = absint( $report['total'] ?? 0 );
			/* translators: 1: Number of pages scanned, 2: Total number of pages to scan. */
			$progressLabel = sprintf( __( 'Scanned %1$d of %2$d pages.', 'wwb-seo-master' ), $processed, $total );
			$percent = $total > 0 ? min( 100, (int) round( ( $processed / $total ) * 100 ) ) : 0;
			echo '<div class="notice notice-info inline"><p><strong>' . esc_html( $progressLabel ) . '</strong> ' . esc_html__( 'The next batch starts automatically. You can leave this page to pause the scan.', 'wwb-seo-master' ) . '</p><progress max="100" value="' . esc_attr( (string) $percent ) . '" style="width:100%;max-width:600px">' . esc_html( (string) $percent ) . '%</progress>';
			$autoContinue = '0';
			if ( isset( $_GET['wwb_scan_continue'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wwb_scan_continue'] ) ), 'wwb_seo_scan_continue' ) ) {
				$autoContinue = '1';
			}
			echo '<form id="wwb-seo-scan-continue" data-auto-continue="' . esc_attr( $autoContinue ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_technical_scan"><input type="hidden" name="offset" value="' . esc_attr( (string) $processed ) . '">';
			wp_nonce_field( 'wwb_seo_technical_scan' );
			submit_button( __( 'Continue now', 'wwb-seo-master' ), 'secondary', 'submit', false );
			echo '</form></div>';
		}
		if ( ( $report['status'] ?? '' ) === 'complete' ) {
			$this->results( $report );
		} elseif ( $report === array() ) {
			echo '<p>' . esc_html__( 'No scan has been run yet.', 'wwb-seo-master' ) . '</p>';}
		echo '</div>';
	}

	public function scan(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		check_admin_referer( 'wwb_seo_technical_scan' );
		$offset = absint( $_POST['offset'] ?? 0 );
		$result = $this->scanner->scanBatch( $offset, 5 );
		$url    = admin_url( 'admin.php?page=wwb-seo-v4-technical' );
		if ( ! $result['done'] ) {
			$url = add_query_arg( 'wwb_scan_continue', wp_create_nonce( 'wwb_seo_scan_continue' ), $url );}
		wp_safe_redirect( $url );
		exit;
	}

	private function results( array $report ): void {
		$counts = wp_parse_args(
			$report['counts'] ?? array(),
			array(
				'error'   => 0,
				'warning' => 0,
				'info'    => 0,
			)
		);
		/* translators: 1: Scan completion date/time, 2: Number of published pages scanned. */
		$completionLabel = sprintf( __( 'Completed %1$s — %2$d published pages scanned.', 'wwb-seo-master' ), (string) ( $report['completed'] ?? '' ), absint( $report['processed'] ?? 0 ) );
		echo '<section class="wwb-technical-results"><h2>' . esc_html__( 'Scan results', 'wwb-seo-master' ) . '</h2><p>' . esc_html( $completionLabel ) . '</p>';
		echo '<p>' . esc_html__( 'Counts are individual signals, not a count of broken pages. Start with red errors, then amber warnings. Blue opportunities are optional and may be valid as-is.', 'wwb-seo-master' ) . '</p>';
		echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin:16px 0">';
		foreach ( array(
			__( 'Errors', 'wwb-seo-master' )        => array( 'error', '#c62828' ),
			__( 'Warnings', 'wwb-seo-master' )      => array( 'warning', '#b26200' ),
			__( 'Opportunities', 'wwb-seo-master' ) => array( 'info', '#2271b1' ),
		) as $label => $config ) {
			echo '<div class="postbox" style="min-width:150px;padding:16px;border-left:5px solid ' . esc_attr( $config[1] ) . '"><small>' . esc_html( $label ) . '</small><strong style="display:block;font-size:26px">' . esc_html( (string) absint( $counts[ $config[0] ] ?? 0 ) ) . '</strong></div>';}
		echo '</div>';
		$rendered = wp_parse_args( $report['rendered_summary'] ?? array(), array( 'inspected' => 0, 'failed' => 0, 'multiple_h1' => 0, 'hidden_h1' => 0, 'conflicts' => 0 ) );
		echo '<section class="wwb-rendered-summary"><header><h2>' . esc_html__( 'Rendered HTML coverage', 'wwb-seo-master' ) . '</h2><span>' . esc_html__( 'Local inspection', 'wwb-seo-master' ) . '</span></header><div class="wwb-rendered-metrics"><div><strong>' . esc_html( (string) absint( $rendered['inspected'] ) ) . '</strong><small>' . esc_html__( 'pages inspected', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( (string) absint( $rendered['multiple_h1'] ) ) . '</strong><small>' . esc_html__( 'multiple H1 pages', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( (string) absint( $rendered['hidden_h1'] ) ) . '</strong><small>' . esc_html__( 'hidden H1 pages', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( (string) absint( $rendered['conflicts'] ) ) . '</strong><small>' . esc_html__( 'output conflicts', 'wwb-seo-master' ) . '</small></div><div><strong>' . esc_html( (string) absint( $rendered['failed'] ) ) . '</strong><small>' . esc_html__( 'unavailable pages', 'wwb-seo-master' ) . '</small></div></div></section>';
		$issues = array_values( is_array( $report['issues'] ?? null ) ? $report['issues'] : array() );
		$groups = array();
		foreach ( $issues as $issue ) {
			$type = (string) ( $issue['type'] ?? __( 'Other', 'wwb-seo-master' ) );
			if ( ! isset( $groups[ $type ] ) ) {
				$groups[ $type ] = array(
					'severity'       => (string) ( $issue['severity'] ?? 'info' ),
					'recommendation' => (string) ( $issue['recommendation'] ?? '' ),
					'issues'         => array(),
					'posts'          => array(),
				);
			}
			$groups[ $type ]['issues'][]                         = $issue;
			$groups[ $type ]['posts'][ absint( $issue['postId'] ?? 0 ) ] = true;
		}
		$priority = array( 'error' => 0, 'warning' => 1, 'info' => 2 );
		uasort(
			$groups,
			static function ( array $a, array $b ) use ( $priority ): int {
				$severity = ( $priority[ $a['severity'] ] ?? 2 ) <=> ( $priority[ $b['severity'] ] ?? 2 );
				return $severity !== 0 ? $severity : count( $b['posts'] ) <=> count( $a['posts'] );
			}
		);
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Priority', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Finding type', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Affected pages', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'What to do', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		if ( $issues === array() ) {
			echo '<tr><td colspan="4">' . esc_html__( 'No technical SEO issues were found by this scan.', 'wwb-seo-master' ) . '</td></tr>';}
		foreach ( $groups as $type => $group ) {
			$status = match ( $group['severity'] ) {
				'error'   => __( 'Fix first', 'wwb-seo-master' ),
				'warning' => __( 'Review', 'wwb-seo-master' ),
				default   => __( 'Optional', 'wwb-seo-master' ),
			};
			echo '<tr><td><strong>' . esc_html( $status ) . '</strong></td><td><strong>' . esc_html( $type ) . '</strong></td><td>' . esc_html( (string) count( $group['posts'] ) ) . '</td><td>' . esc_html( $group['recommendation'] ) . '<details><summary>' . esc_html__( 'Show affected pages and details', 'wwb-seo-master' ) . '</summary><ul>';
			foreach ( array_slice( $group['issues'], 0, 50 ) as $issue ) {
				$postId  = absint( $issue['postId'] ?? 0 );
				$title   = get_the_title( $postId );
				$editUrl = get_edit_post_link( $postId, 'raw' );
				$anchor  = $type === 'Incomplete guided schema' ? '#wwb-seo-guided-schema' : '#wwb_seo_v4';
				$editUrl = is_string( $editUrl ) ? $editUrl . $anchor : '';
				echo '<li><a href="' . esc_url( (string) $issue['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $title ? $title : __( 'Untitled', 'wwb-seo-master' ) ) . '</a> — ' . esc_html( (string) $issue['message'] ) . ' <a href="' . esc_url( $editUrl ) . '">' . esc_html__( 'Edit', 'wwb-seo-master' ) . '</a></li>';
			}
			if ( count( $group['issues'] ) > 50 ) {
				/* translators: %d: Number of additional findings hidden in this group. */
				echo '<li>' . esc_html( sprintf( __( '%d additional findings are hidden in this summary.', 'wwb-seo-master' ), count( $group['issues'] ) - 50 ) ) . '</li>';
			}
			echo '</ul></details></td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Rendered findings describe the final HTML response. CSS loaded after the document, scripts and consent-dependent content can still change what a browser displays, so verify recommendations before editing templates.', 'wwb-seo-master' ) . '</p></section>';
	}
}
