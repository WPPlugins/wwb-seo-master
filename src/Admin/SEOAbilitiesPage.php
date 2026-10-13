<?php
/** Abilities API controls. @package WWBSEOMA */
namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\SEOAbilities;

final class SEOAbilitiesPage {
	public function __construct( private SEOAbilities $abilities ) {}
	public function menu(): void { add_submenu_page( 'wwb-seo-v4', __( 'SEO Abilities', 'wwb-seo-master' ), __( 'SEO Abilities', 'wwb-seo-master' ), Capabilities::MANAGE_SETTINGS, 'wwb-seo-abilities', array( $this, 'page' ) ); }
	public function assets( string $hook ): void { if ( $hook === 'wwb-seo_page_wwb-seo-abilities' ) { wp_enqueue_style( 'wwb-seo-intelligence', plugins_url( 'assets/admin-intelligence.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION ); } }
	public function save(): void { if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'wwb_seo_abilities_save' ); $values = isset( $_POST['abilities'] ) && is_array( $_POST['abilities'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['abilities'] ) ) : array(); $this->abilities->save( array_fill_keys( $values, true ) ); wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-abilities', 'saved' => 1 ), admin_url( 'admin.php' ) ) ); exit; }
	public function page(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } $settings = $this->abilities->settings(); $available = function_exists( 'wp_register_ability' );
		echo '<div class="wrap wwb-intel"><section class="wwb-intel-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'SEO Abilities', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Choose which read-only SEO evidence authorized WordPress clients and AI agents may request.', 'wwb-seo-master' ) . '</p></div><span class="wwb-intel-availability ' . ( $available ? 'is-ready' : '' ) . '">' . esc_html( $available ? __( 'Abilities API ready', 'wwb-seo-master' ) : __( 'Requires WordPress 6.9+', 'wwb-seo-master' ) ) . '</span></section>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice.
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'SEO ability controls saved.', 'wwb-seo-master' ) . '</p></div>'; }
		echo '<section class="wwb-intel-callout"><strong>' . esc_html__( 'Private by permission, transparent by design', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'These abilities never publish, edit, delete or start a scan. WordPress checks the current user’s WWB report permission for every request.', 'wwb-seo-master' ) . '</p></section><form class="wwb-ability-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_abilities_save">'; wp_nonce_field( 'wwb_seo_abilities_save' );
		$items = array( 'site-summary' => array( __( 'Site SEO summary', 'wwb-seo-master' ), __( 'Latest technical, link and taxonomy-language evidence counts.', 'wwb-seo-master' ) ), 'page-seo' => array( __( 'Page SEO evidence', 'wwb-seo-master' ), __( 'Saved metadata and index controls for one post the user can edit.', 'wwb-seo-master' ) ), 'link-intelligence' => array( __( 'Link intelligence report', 'wwb-seo-master' ), __( 'Latest prioritized link findings without triggering network requests.', 'wwb-seo-master' ) ), 'taxonomy-language' => array( __( 'Taxonomy and language report', 'wwb-seo-master' ), __( 'Latest archive and multilingual consistency findings.', 'wwb-seo-master' ) ) );
		foreach ( $items as $key => $item ) { echo '<label class="wwb-ability-card"><input type="checkbox" name="abilities[]" value="' . esc_attr( $key ) . '" ' . checked( ! empty( $settings[ $key ] ), true, false ) . '><span><strong>' . esc_html( $item[0] ) . '</strong><small><code>wwb-seo/' . esc_html( $key ) . '</code></small><p>' . esc_html( $item[1] ) . '</p></span><b>' . esc_html__( 'Read only', 'wwb-seo-master' ) . '</b></label>'; }
		echo '<div class="wwb-ability-save"><button class="button button-primary button-hero">' . esc_html__( 'Save ability controls', 'wwb-seo-master' ) . '</button><p>' . esc_html__( 'Disabled abilities disappear from WordPress discovery after the next request.', 'wwb-seo-master' ) . '</p></div></form></div>';
	}
}
