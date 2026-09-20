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

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only pagination/filter query arguments; rebuild writes verify capability and nonce.

use WildWebBuilder\SEOMaster\Analysis\Analyzer;

final class Audit {
	public function __construct( private Analyzer $analyzer ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Audit', 'wwb-seo-master' ), __( 'SEO Audit', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-audit', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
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
		echo '<div class="wrap"><h1>' . esc_html__( 'WWB SEO Audit', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Review core SEO checks and optional recommendations. A recommendation does not mean an article is badly written, and no score guarantees rankings.', 'wwb-seo-master' ) . '</p>';
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Red items need attention, amber items should be reviewed, and blue items are optional opportunities. Advisory items do not reduce the SEO score.', 'wwb-seo-master' ) . '</p></div>';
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
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Content', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Core score', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Core checks passed', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'What to review first', 'wwb-seo-master' ) . '</th><th></th></tr></thead><tbody>';
		while ( $query->have_posts() ) {
			$query->the_post();
			$post     = get_post();
			$checks   = $this->analyzer->analyze( $post );
			$score    = $this->analyzer->score( $checks );
			$coreChecks = array_values( array_filter( $checks, static fn( $check ) => $check['severity'] !== 'info' ) );
			$passed     = count( array_filter( $coreChecks, static fn( $check ) => $check['passed'] ) );
			$problems = array_values( array_filter( $checks, static fn( $check )=> ! $check['passed'] ) );
			usort( $problems, static fn( $a, $b ) => ( array( 'error' => 0, 'warning' => 1, 'info' => 2 )[ $a['severity'] ] ?? 2 ) <=> ( array( 'error' => 0, 'warning' => 1, 'info' => 2 )[ $b['severity'] ] ?? 2 ) );
			echo '<tr><td><strong>' . esc_html( get_the_title() ) . '</strong><br><small>' . esc_url( get_permalink() ) . '</small></td><td><strong>' . esc_html( $score . '/100' ) . '</strong></td><td>' . esc_html( $passed . ' / ' . count( $coreChecks ) ) . '</td><td>';
			foreach ( array_slice( $problems, 0, 3 ) as $problem ) {
				$status = match ( $problem['severity'] ) {
					'error'   => __( 'Needs attention', 'wwb-seo-master' ),
					'warning' => __( 'Review', 'wwb-seo-master' ),
					default   => __( 'Optional', 'wwb-seo-master' ),
				};
				echo '<div><strong>' . esc_html( $status ) . ':</strong> ' . esc_html( $problem['label'] ) . ' — ' . esc_html( $problem['recommendation'] ) . '</div>';}
			$editUrl = get_edit_post_link( get_the_ID(), 'raw' );
			$editUrl = is_string( $editUrl ) ? $editUrl . '#wwb_seo_v4' : '';
			echo '</td><td><a class="button" href="' . esc_url( $editUrl ) . '">' . esc_html__( 'Open WWB SEO panel', 'wwb-seo-master' ) . '</a></td></tr>';
		}
		wp_reset_postdata();
		echo '</tbody></table>';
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
		if ( ! current_user_can( 'manage_options' ) ) {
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
