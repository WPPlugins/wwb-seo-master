<?php
/**
 * A respectful review request shown only inside WWB SEO admin pages.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Admin;

final class ReviewPrompt {
	private const DISMISSED_META = 'wwb_seo_review_prompt_dismissed';
	private const REVIEW_URL     = 'https://wordpress.org/support/plugin/wwb-seo-master/reviews/#new-post';
	private const ACTIVATED_AT   = 'wwb_seo_activated_at';
	private const MILESTONE      = 'wwb_seo_review_milestone';

	public function assets(): void {
		if ( ! $this->isEligible() ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-review-prompt', plugins_url( 'assets/admin-review-prompt.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
	}

	public function render(): void {
		if ( ! $this->isEligible() || ! current_user_can( 'read' ) ) {
			return;
		}

		$redirect = wp_get_referer();
		if ( ! is_string( $redirect ) || $redirect === '' ) {
			$redirect = admin_url( 'admin.php?page=wwb-seo-v4' );
		}

		echo '<aside class="wwb-review-prompt" aria-labelledby="wwb-review-title">';
		echo '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><div class="wwb-review-copy">';
		echo '<strong id="wwb-review-title">' . esc_html__( 'Enjoying WWB SEO Master?', 'wwb-seo-master' ) . '</strong>';
		echo '<p>' . esc_html__( 'A short WordPress.org review helps this independent plugin grow and supports the time spent improving it.', 'wwb-seo-master' ) . '</p></div>';
		echo '<div class="wwb-review-actions"><a class="button button-primary" href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Leave a review', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_dismiss_review"><input type="hidden" name="mode" value="later"><input type="hidden" name="redirect_to" value="' . esc_attr( $redirect ) . '">';
		wp_nonce_field( 'wwb_seo_dismiss_review' );
		echo '<button class="button-link" type="submit">' . esc_html__( 'Remind me later', 'wwb-seo-master' ) . '</button></form>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_dismiss_review"><input type="hidden" name="mode" value="never"><input type="hidden" name="redirect_to" value="' . esc_attr( $redirect ) . '">';
		wp_nonce_field( 'wwb_seo_dismiss_review' );
		echo '<button class="button-link" type="submit">' . esc_html__( 'Do not show again', 'wwb-seo-master' ) . '</button></form></div></aside>';
	}

	public function dismiss(): void {
		check_admin_referer( 'wwb_seo_dismiss_review' );
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'never';
		update_user_meta( get_current_user_id(), self::DISMISSED_META, $mode === 'later' ? time() + ( 30 * DAY_IN_SECONDS ) : 1 );
		$redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
		$redirect = is_string( $redirect ) ? wp_validate_redirect( $redirect, admin_url( 'admin.php?page=wwb-seo-v4' ) ) : admin_url( 'admin.php?page=wwb-seo-v4' );
		wp_safe_redirect( $redirect );
		exit;
	}

	private function isDismissed(): bool {
		$value = absint( get_user_meta( get_current_user_id(), self::DISMISSED_META, true ) );
		return $value === 1 || $value > time();
	}

	private function isEligible(): bool {
		if ( ! $this->isPluginPage() || $this->isDismissed() ) {
			return false;
		}
		$activated = absint( get_option( self::ACTIVATED_AT, 0 ) );
		if ( $activated < 1 ) {
			add_option( self::ACTIVATED_AT, time(), '', false );
			return false;
		}
		return (bool) get_option( self::MILESTONE, false ) && $activated <= time() - ( 14 * DAY_IN_SECONDS );
	}

	private function isPluginPage(): bool {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $page === 'wwb-seo-v4' || $page === 'wwb-seo-v4-overview';
	}
}
