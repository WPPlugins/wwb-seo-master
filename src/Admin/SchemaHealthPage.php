<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class SchemaHealthPage {
	public function __construct( private TechnicalScanner $scanner ) {}

	public function menu(): void {
		// Keep the entry unique if another admin integration triggers menu registration twice.
		while ( remove_submenu_page( 'wwb-seo-v4', 'wwb-seo-schema-health' ) ) {
			// Remove every stale copy before registering the canonical entry.
		}
		add_submenu_page( 'wwb-seo-v4', __( 'Schema health', 'wwb-seo-master' ), __( 'Schema health', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-schema-health', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$report = $this->scanner->report();
		echo '<div class="wrap"><h1>' . esc_html__( 'Schema Health Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'See whether published pages have complete guided schema, basic WebPage markup or a custom JSON-LD override. Results come from the local technical scan.', 'wwb-seo-master' ) . '</p>';
		if ( ( $report['status'] ?? '' ) !== 'complete' || ! isset( $report['schema_summary'] ) ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Run a new technical scan to build the schema health report.', 'wwb-seo-master' ) . ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ) . '">' . esc_html__( 'Open technical scan', 'wwb-seo-master' ) . '</a></p></div></div>';
			return;
		}
		$summary = wp_parse_args( $report['schema_summary'], array( 'valid' => 0, 'incomplete' => 0, 'basic' => 0, 'custom' => 0 ) );
		/* translators: 1: Technical scan completion time, 2: Number of published pages scanned. */
		echo '<p>' . esc_html( sprintf( __( 'Last scan: %1$s — %2$d published pages.', 'wwb-seo-master' ), (string) ( $report['completed'] ?? '' ), absint( $report['processed'] ?? 0 ) ) ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-v4-technical' ) ) . '">' . esc_html__( 'Run again', 'wwb-seo-master' ) . '</a></p><div class="wwb-schema-health-cards">';
		foreach ( array( 'valid' => __( 'Complete guided schema', 'wwb-seo-master' ), 'incomplete' => __( 'Needs required fields', 'wwb-seo-master' ), 'basic' => __( 'Basic WebPage', 'wwb-seo-master' ), 'custom' => __( 'Custom JSON-LD', 'wwb-seo-master' ) ) as $key => $label ) {
			echo '<div class="postbox is-' . esc_attr( $key ) . '"><small>' . esc_html( $label ) . '</small><strong>' . esc_html( (string) absint( $summary[ $key ] ) ) . '</strong></div>';
		}
		echo '</div><h2>' . esc_html__( 'Pages needing schema work', 'wwb-seo-master' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Page', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Missing requirements', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Action', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		$found = 0;
		foreach ( (array) ( $report['issues'] ?? array() ) as $issue ) {
			if ( ( $issue['type'] ?? '' ) !== 'Incomplete guided schema' ) {
				continue;
			}
			++$found;
			$postId = absint( $issue['postId'] ?? 0 );
			$edit   = get_edit_post_link( $postId, 'raw' );
			echo '<tr><td><a href="' . esc_url( (string) $issue['url'] ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $postId ) ?: __( 'Untitled', 'wwb-seo-master' ) ) . '</a></td><td>' . esc_html( (string) $issue['message'] ) . '</td><td><a class="button" href="' . esc_url( is_string( $edit ) ? $edit . '#wwb-seo-guided-schema' : '' ) . '">' . esc_html__( 'Complete schema', 'wwb-seo-master' ) . '</a></td></tr>';
		}
		if ( $found === 0 ) {
			echo '<tr><td colspan="3">' . esc_html__( 'No incomplete guided schema was found in the last scan.', 'wwb-seo-master' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
