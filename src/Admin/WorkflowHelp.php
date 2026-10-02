<?php
/** Shared, contextual workflow help for the primary SEO screens. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

final class WorkflowHelp {
	/** Show where the current screen belongs in the everyday workflow. */
	public static function journey( string $current ): void {
		$steps = array(
			'overview' => array( __( 'Overview', 'wwb-seo-master' ), __( 'See the current state and what deserves attention.', 'wwb-seo-master' ), 'wwb-seo-v4-overview' ),
			'actions'  => array( __( 'Next actions', 'wwb-seo-master' ), __( 'Choose the most valuable task to work on now.', 'wwb-seo-master' ), 'wwb-seo-opportunities' ),
			'autopilot'=> array( __( 'Autopilot', 'wwb-seo-master' ), __( 'Prepare safe improvements and approve every change.', 'wwb-seo-master' ), 'wwb-seo-autopilot' ),
			'impact'   => array( __( 'Impact Lab', 'wwb-seo-master' ), __( 'Measure an important change and remember the result.', 'wwb-seo-master' ), 'wwb-seo-impact-lab' ),
		);

		echo '<section class="wwb-help-journey" aria-labelledby="wwb-help-journey-title"><header><div><span>' . esc_html__( 'YOUR SEO WORKFLOW', 'wwb-seo-master' ) . '</span><h2 id="wwb-help-journey-title">' . esc_html__( 'Know where you are and what comes next', 'wwb-seo-master' ) . '</h2></div><a href="' . esc_url( self::url( 'wwb-seo-guide' ) ) . '">' . esc_html__( 'Open the complete SEO Guide', 'wwb-seo-master' ) . '</a></header><ol>';
		foreach ( $steps as $key => $step ) {
			$isCurrent = $key === $current;
			echo '<li class="' . esc_attr( $isCurrent ? 'is-current' : '' ) . '"><a href="' . esc_url( self::url( $step[2] ) ) . '"' . ( $isCurrent ? ' aria-current="step"' : '' ) . '><span>' . esc_html( (string) ( array_search( $key, array_keys( $steps ), true ) + 1 ) ) . '</span><strong>' . esc_html( $step[0] ) . '</strong><small>' . esc_html( $step[1] ) . '</small></a></li>';
		}
		echo '</ol></section>';
	}

	/** Plain-language help that is available without leaving the current screen. */
	public static function explainer( string $title, string $purpose, string $automatic, string $human, string $next ): void {
		echo '<details class="wwb-context-help"><summary><span class="dashicons dashicons-editor-help" aria-hidden="true"></span><span><strong>' . esc_html( $title ) . '</strong><small>' . esc_html__( 'What this page does, what stays under your control and what to do next', 'wwb-seo-master' ) . '</small></span></summary><div><section><h3>' . esc_html__( 'Use this page when', 'wwb-seo-master' ) . '</h3><p>' . esc_html( $purpose ) . '</p></section><section><h3>' . esc_html__( 'WWB does', 'wwb-seo-master' ) . '</h3><p>' . esc_html( $automatic ) . '</p></section><section><h3>' . esc_html__( 'You decide', 'wwb-seo-master' ) . '</h3><p>' . esc_html( $human ) . '</p></section><section><h3>' . esc_html__( 'Recommended next step', 'wwb-seo-master' ) . '</h3><p>' . esc_html( $next ) . '</p></section></div></details>';
	}

	private static function url( string $page ): string {
		return add_query_arg( 'page', $page, admin_url( 'admin.php' ) );
	}
}
