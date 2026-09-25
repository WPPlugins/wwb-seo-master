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

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only pagination/filter query arguments; rebuild writes verify capability and nonce.

use WildWebBuilder\SEOMaster\Analysis\Analyzer;

final class Audit {
	public function __construct( private Analyzer $analyzer ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Audit', 'wwb-seo-master' ), __( 'SEO Audit', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-v4-audit', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook === 'wwb-seo_page_wwb-seo-v4-audit' ) {
			wp_enqueue_style( 'wwb-seo-audit', plugins_url( 'assets/admin-audit.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		}
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;}
		$paged = max( 1, absint( isset( $_GET['paged'] ) ? wp_unslash( $_GET['paged'] ) : 1 ) );
		$query = new \WP_Query(
			array(
				'post_type'              => get_post_types( array( 'public' => true ), 'names' ),
				'post_status'            => 'publish',
				'posts_per_page'         => 50,
				'paged'                  => $paged,
				'update_post_term_cache' => false,
			)
		);
		echo '<div class="wrap wwb-audit"><section class="wwb-audit-hero"><span>WWB SEO MASTER</span><h1>' . esc_html__( 'WWB SEO Audit', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Review core SEO checks and optional recommendations. A recommendation does not mean an article is badly written, and no score guarantees rankings.', 'wwb-seo-master' ) . '</p></section>';
		echo '<section class="wwb-audit-legend" aria-label="' . esc_attr__( 'Audit severity legend', 'wwb-seo-master' ) . '"><div class="is-red"><i></i><span><strong>' . esc_html__( 'Needs attention', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Core issue that reduces the SEO score', 'wwb-seo-master' ) . '</small></span></div><div class="is-amber"><i></i><span><strong>' . esc_html__( 'Review', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Core signal that should be checked', 'wwb-seo-master' ) . '</small></span></div><div class="is-blue"><i></i><span><strong>' . esc_html__( 'Optional opportunity', 'wwb-seo-master' ) . '</strong><small>' . esc_html__( 'Advisory only and does not reduce the score', 'wwb-seo-master' ) . '</small></span></div></section>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_rebuild_audit"><input type="hidden" name="offset" value="0">';
		wp_nonce_field( 'wwb_seo_rebuild_audit' );
		submit_button( __( 'Rebuild audit cache', 'wwb-seo-master' ), 'secondary', 'submit', false );
		echo '</form>';
		if ( isset( $_GET['rebuild_offset'] ) ) {
			$offset = absint( wp_unslash( $_GET['rebuild_offset'] ) );
			echo '<div class="notice notice-info"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><p>' . esc_html__( 'More content remains.', 'wwb-seo-master' ) . ' <input type="hidden" name="action" value="wwb_seo_rebuild_audit"><input type="hidden" name="offset" value="' . esc_attr( $offset ) . '">';
			wp_nonce_field( 'wwb_seo_rebuild_audit' );
			submit_button( __( 'Continue rebuilding', 'wwb-seo-master' ), 'primary', 'submit', false );
			echo '</p></form></div>';}
		echo '<div class="wwb-audit-table-wrap"><table class="widefat striped wwb-audit-table"><thead><tr><th>' . esc_html__( 'Content', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Core score', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Core checks passed', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'What to review first', 'wwb-seo-master' ) . '</th><th></th></tr></thead><tbody>';
		while ( $query->have_posts() ) {
			$query->the_post();
			$post     = get_post();
			$checks   = $this->analyzer->analyze( $post );
			$score    = $this->analyzer->score( $checks );
			$coreChecks = array_values( array_filter( $checks, static fn( $check ) => $check['severity'] !== 'info' ) );
			$passed     = count( array_filter( $coreChecks, static fn( $check ) => $check['passed'] ) );
			$problems = array_values( array_filter( $checks, static fn( $check )=> ! $check['passed'] ) );
			usort( $problems, static fn( $a, $b ) => ( array( 'error' => 0, 'warning' => 1, 'info' => 2 )[ $a['severity'] ] ?? 2 ) <=> ( array( 'error' => 0, 'warning' => 1, 'info' => 2 )[ $b['severity'] ] ?? 2 ) );
			$scoreClass = $score >= 80 ? 'is-good' : ( $score >= 50 ? 'is-review' : 'is-poor' );
			echo '<tr><td><strong>' . esc_html( get_the_title() ) . '</strong><br><small>' . esc_url( get_permalink() ) . '</small></td><td><span class="wwb-audit-score ' . esc_attr( $scoreClass ) . '">' . esc_html( $score . '/100' ) . '</span></td><td><strong>' . esc_html( $passed . ' / ' . count( $coreChecks ) ) . '</strong></td><td>';
			foreach ( array_slice( $problems, 0, 3 ) as $problem ) {
				$status = match ( $problem['severity'] ) {
					'error'   => __( 'Needs attention', 'wwb-seo-master' ),
					'warning' => __( 'Review', 'wwb-seo-master' ),
					default   => __( 'Optional', 'wwb-seo-master' ),
				};
				$severityClass = in_array( $problem['severity'], array( 'error', 'warning', 'info' ), true ) ? $problem['severity'] : 'info';
				echo '<div class="wwb-audit-issue severity-' . esc_attr( $severityClass ) . '"><span>' . esc_html( $status ) . '</span><p><strong>' . esc_html( $problem['label'] ) . '</strong> — ' . esc_html( $problem['recommendation'] ) . '</p></div>';}
			if ( $problems === array() ) { echo '<div class="wwb-audit-clear"><span class="dashicons dashicons-yes-alt"></span> ' . esc_html__( 'All core checks passed.', 'wwb-seo-master' ) . '</div>'; }
			$editUrl = get_edit_post_link( get_the_ID(), 'raw' );
			$editUrl = is_string( $editUrl ) ? $editUrl . '#wwb_seo_v4' : '';
			echo '</td><td><a class="button" href="' . esc_url( $editUrl ) . '">' . esc_html__( 'Open WWB SEO panel', 'wwb-seo-master' ) . '</a></td></tr>';
		}
		wp_reset_postdata();
		echo '</tbody></table></div>';
		if ( $query->max_num_pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'current' => $paged,
						'total'   => $query->max_num_pages,
					)
				)
			) . '</div></div>';}
		echo '</div>';
	}

	public function rebuild(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		check_admin_referer( 'wwb_seo_rebuild_audit' );
		$offset = absint( $_POST['offset'] ?? 0 );
		$posts  = get_posts(
			array(
				'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'offset'         => $offset,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( $posts as $post ) {
			$this->analyzer->invalidate( $post->ID );
			$this->analyzer->analyze( $post );}
		$url = admin_url( 'admin.php?page=wwb-seo-v4-audit' );
		if ( count( $posts ) === 50 ) {
			$url = add_query_arg( array( 'rebuild_offset' => $offset + 50 ), $url );}
		wp_safe_redirect( $url );
		exit;
	}
}
