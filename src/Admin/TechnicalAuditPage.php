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

use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;

final class TechnicalAuditPage {
	public function __construct( private TechnicalScanner $scanner ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Technical SEO', 'wwb-seo-master' ), __( 'Technical SEO', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-technical', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;}
		$report = $this->scanner->report();
		echo '<div class="wrap"><h1>' . esc_html__( 'Technical SEO scan', 'wwb-seo-master' ) . '</h1>';
		echo '<p>' . esc_html__( 'Scan published content for metadata, indexing, schema, images, duplicate values and internal-link issues. The scan runs locally in small batches and does not send content to an external service.', 'wwb-seo-master' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_technical_scan"><input type="hidden" name="offset" value="0">';
		wp_nonce_field( 'wwb_seo_technical_scan' );
		submit_button( __( 'Start new scan', 'wwb-seo-master' ), 'primary', 'submit', false );
		echo '</form>';
		if ( ( $report['status'] ?? '' ) === 'running' ) {
			$processed = absint( $report['processed'] ?? 0 );
			$total     = absint( $report['total'] ?? 0 );
			/* translators: 1: Number of pages scanned, 2: Total number of pages to scan. */
			$progressLabel = sprintf( __( 'Scanned %1$d of %2$d pages.', 'wwb-seo-master' ), $processed, $total );
			echo '<div class="notice notice-info inline"><p><strong>' . esc_html( $progressLabel ) . '</strong> ' . esc_html__( 'Continue until the scan is complete.', 'wwb-seo-master' ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_technical_scan"><input type="hidden" name="offset" value="' . esc_attr( (string) $processed ) . '">';
			wp_nonce_field( 'wwb_seo_technical_scan' );
			submit_button( __( 'Continue scan', 'wwb-seo-master' ), 'secondary', 'submit', false );
			echo '</form></div>';
		}
		if ( ( $report['status'] ?? '' ) === 'complete' ) {
			$this->results( $report );
		} elseif ( $report === array() ) {
			echo '<p>' . esc_html__( 'No scan has been run yet.', 'wwb-seo-master' ) . '</p>';}
		echo '</div>';
	}

	public function scan(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		check_admin_referer( 'wwb_seo_technical_scan' );
		$offset = absint( $_POST['offset'] ?? 0 );
		$result = $this->scanner->scanBatch( $offset, 25 );
		$url    = admin_url( 'admin.php?page=wwb-seo-v4-technical' );
		if ( ! $result['done'] ) {
			$url = add_query_arg( 'wwb_scan_continue', '1', $url );}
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
		echo '<hr><h2>' . esc_html__( 'Scan results', 'wwb-seo-master' ) . '</h2><p>' . esc_html( $completionLabel ) . '</p>';
		echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin:16px 0">';
		foreach ( array(
			__( 'Errors', 'wwb-seo-master' )        => array( 'error', '#c62828' ),
			__( 'Warnings', 'wwb-seo-master' )      => array( 'warning', '#b26200' ),
			__( 'Opportunities', 'wwb-seo-master' ) => array( 'info', '#2271b1' ),
		) as $label => $config ) {
			echo '<div class="postbox" style="min-width:150px;padding:16px;border-left:5px solid ' . esc_attr( $config[1] ) . '"><small>' . esc_html( $label ) . '</small><strong style="display:block;font-size:26px">' . esc_html( (string) absint( $counts[ $config[0] ] ?? 0 ) ) . '</strong></div>';}
		echo '</div>';
		$issues = array_values( is_array( $report['issues'] ?? null ) ? $report['issues'] : array() );
		usort(
			$issues,
			static fn( $a, $b )=>( array(
				'error'   => 0,
				'warning' => 1,
				'info'    => 2,
			)[ $a['severity'] ?? 'info' ] ?? 2 ) <=> ( array(
				'error'   => 0,
				'warning' => 1,
				'info'    => 2,
			)[ $b['severity'] ?? 'info' ] ?? 2 )
		);
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Priority', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Page', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Finding', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'How to improve', 'wwb-seo-master' ) . '</th><th></th></tr></thead><tbody>';
		if ( $issues === array() ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No technical SEO issues were found by this scan.', 'wwb-seo-master' ) . '</td></tr>';}
		foreach ( array_slice( $issues, 0, 500 ) as $issue ) {
			$postId = absint( $issue['postId'] ?? 0 );
			$title  = get_the_title( $postId );
			echo '<tr><td><strong>' . esc_html( ucfirst( (string) $issue['severity'] ) ) . '</strong></td><td><a href="' . esc_url( (string) $issue['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $title ? $title : __( 'Untitled', 'wwb-seo-master' ) ) . '</a></td><td><strong>' . esc_html( (string) $issue['type'] ) . '</strong><br>' . esc_html( (string) $issue['message'] ) . '</td><td>' . esc_html( (string) $issue['recommendation'] ) . '</td><td><a class="button" href="' . esc_url( get_edit_post_link( $postId ) ) . '">' . esc_html__( 'Edit', 'wwb-seo-master' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
		if ( count( $issues ) > 500 ) {
			/* translators: %d: Total number of findings in the technical SEO scan. */
			$findingsLabel = sprintf( __( 'Showing the first 500 of %d findings. Fix high-priority items and run the scan again.', 'wwb-seo-master' ), count( $issues ) );
			echo '<p class="description">' . esc_html( $findingsLabel ) . '</p>';
		}
		echo '<p class="description">' . esc_html__( '“Potential broken link” and “No contextual inbound link found” are advisory checks. Verify them before changing content because menus, custom routes and external links are not fully represented in post content.', 'wwb-seo-master' ) . '</p>';
	}
}
