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

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only setup completion notice; saveSetup() verifies capability and nonce.

use WildWebBuilder\SEOMaster\Core\Environment;
use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Options;

final class Dashboard {
	public function __construct( private Options $options, private Environment $environment, private Meta $meta ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'SEO Overview', 'wwb-seo-master' ), __( 'Overview', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-overview', array( $this, 'page' ) );
		add_submenu_page( 'wwb-seo-v4', __( 'Indexability', 'wwb-seo-master' ), __( 'Indexability', 'wwb-seo-master' ), 'manage_options', 'wwb-seo-v4-indexability', array( $this, 'indexability' ) );
	}

	public function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;}
		$values = $this->options->all();
		echo '<div class="wrap"><h1>' . esc_html__( 'WWB SEO Overview', 'wwb-seo-master' ) . '</h1>';
		if ( empty( $values['setup_complete'] ) ) {
			$this->wizard( $values );
			echo '</div>';
			return;}
		$actions = $this->actions();
		echo '<p>' . esc_html__( 'A short, prioritized list of the most useful things to do next. WWB SEO intentionally shows no more than five actions.', 'wwb-seo-master' ) . '</p>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;max-width:1100px;margin:18px 0">';
		foreach ( array_slice( $actions, 0, 5 ) as $action ) {
			echo '<div class="postbox" style="padding:18px;border-left:5px solid ' . esc_attr( $action['color'] ) . '"><small>' . esc_html( $action['priority'] ) . '</small><h2 style="margin:6px 0">' . esc_html( $action['title'] ) . '</h2><p>' . esc_html( $action['help'] ) . '</p><a class="button ' . ( $action['priority'] === 'Fix first' ? 'button-primary' : '' ) . '" href="' . esc_url( $action['url'] ) . '">' . esc_html( $action['button'] ) . '</a></div>';
		}
		echo '</div>';
		$this->health();
		echo '</div>';
	}

	public function saveSetup(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );}
		check_admin_referer( 'wwb_seo_setup' );
		$current                      = $this->options->all();
		$current['setup_complete']    = 1;
		$current['site_type']         = in_array( $_POST['site_type'] ?? 'organization', array( 'organization', 'person' ), true ) ? sanitize_key( wp_unslash( $_POST['site_type'] ) ) : 'organization';
		$current['organization_name'] = sanitize_text_field( wp_unslash( $_POST['organization_name'] ?? '' ) );
		$current['organization_logo'] = esc_url_raw( wp_unslash( $_POST['organization_logo'] ?? '' ) );
		$current['site_kit_mode']     = empty( $_POST['site_kit_mode'] ) ? 0 : 1;
		$current['search_console']    = empty( $_POST['direct_search_console'] ) ? 0 : 1;
		update_option( Options::KEY, $this->options->sanitize( $current ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-v4-overview&setup=complete' ) );
		exit;
	}

	public function indexability(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;}
		$postId = absint( $_GET['post_id'] ?? 0 );
		echo '<div class="wrap"><h1>' . esc_html__( 'Indexability inspector', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Check whether WWB SEO is giving search engines consistent permission, canonical and sitemap signals for a published page. Use this before requesting indexing or when a page is missing from search results.', 'wwb-seo-master' ) . '</p>';
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'What this result means:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( '“Indexable” means WWB SEO found no local blocking signal. It does not confirm that Google or Bing has crawled, indexed or ranked the page.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="get"><input type="hidden" name="page" value="wwb-seo-v4-indexability"><select name="post_id"><option value="">' . esc_html__( 'Choose a published page', 'wwb-seo-master' ) . '</option>';
		$posts = get_posts(
			array(
				'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		foreach ( $posts as $post ) {
			$post_title = get_the_title( $post );
			echo '<option value="' . esc_attr( (string) $post->ID ) . '" ' . selected( $postId, $post->ID, false ) . '>' . esc_html( $post_title ? $post_title : __( 'Untitled', 'wwb-seo-master' ) ) . '</option>';}
		echo '</select> ';
		submit_button( __( 'Inspect', 'wwb-seo-master' ), 'primary', 'submit', false );
		echo '</form>';
		if ( $postId > 0 ) {
			$this->inspection( $postId );}
		echo '</div>';
	}

	private function wizard( array $values ): void {
		$siteKit = $this->environment->siteKit();
		echo '<div class="postbox" style="max-width:850px;padding:24px"><h2>' . esc_html__( 'Quick setup', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Choose the essentials. Recommended technical settings are already enabled and can be changed later.', 'wwb-seo-master' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_save_setup">';
		wp_nonce_field( 'wwb_seo_setup' );
		echo '<table class="form-table"><tbody><tr><th>' . esc_html__( 'This website represents', 'wwb-seo-master' ) . '</th><td><label><input type="radio" name="site_type" value="organization" checked> ' . esc_html__( 'An organization or business', 'wwb-seo-master' ) . '</label><br><label><input type="radio" name="site_type" value="person"> ' . esc_html__( 'A person', 'wwb-seo-master' ) . '</label></td></tr>';
		echo '<tr><th><label for="wwb-name">' . esc_html__( 'Name', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" id="wwb-name" name="organization_name" value="' . esc_attr( $values['organization_name'] ) . '" required><p class="description">' . esc_html__( 'Use the public name visitors recognize.', 'wwb-seo-master' ) . '</p></td></tr>';
		echo '<tr><th><label for="wwb-logo">' . esc_html__( 'Logo URL', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" type="url" id="wwb-logo" name="organization_logo" value="' . esc_attr( $values['organization_logo'] ) . '"><p class="description">' . esc_html__( 'Recommended: a square, crawlable image of at least 112 × 112 pixels.', 'wwb-seo-master' ) . '</p></td></tr>';
		if ( $siteKit['active'] ) {
			echo '<tr><th>' . esc_html__( 'Google Site Kit', 'wwb-seo-master' ) . '</th><td><label><input type="checkbox" name="site_kit_mode" value="1" checked> ' . esc_html__( 'Use Site Kit companion mode', 'wwb-seo-master' ) . '</label><p class="description">' . esc_html__( 'Recommended. Site Kit keeps its own Google connection; WWB SEO will not ask you to duplicate basic reporting.', 'wwb-seo-master' ) . '</p></td></tr>';}
		echo '<tr><th>' . esc_html__( 'Advanced Google insights', 'wwb-seo-master' ) . '</th><td><label><input type="checkbox" name="direct_search_console" value="1"> ' . esc_html__( 'Enable optional direct Search Console integration', 'wwb-seo-master' ) . '</label><p class="description">' . esc_html__( 'Leave this off when Site Kit is enough. It can be enabled later for WWB-specific query opportunities and URL inspection.', 'wwb-seo-master' ) . '</p></td></tr></tbody></table>';
		submit_button( __( 'Finish setup', 'wwb-seo-master' ) );
		echo '</form></div>';
	}

	private function actions(): array {
		$items     = array();
		$settings  = admin_url( 'admin.php?page=wwb-seo-v4' );
		$siteKit   = $this->environment->siteKit();
		$conflicts = $this->environment->conflicts();
		foreach ( $this->environment->checks() as $check ) {
			if ( ! $check['ok'] ) {
				$items[] = array(
					'priority' => 'Fix first',
					'color'    => '#b32d2e',
					'title'    => $check['label'],
					'help'     => $check['help'],
					'url'      => $settings,
					'button'   => __( 'Review settings', 'wwb-seo-master' ),
				);}
		}
		if ( $conflicts !== array() ) {
			/* translators: %s: Comma-separated list of other active SEO plugins. */
			$conflictHelp = sprintf( __( 'Also active: %s. Duplicate metadata is automatically suppressed, but migrate and keep only one SEO plugin.', 'wwb-seo-master' ), implode( ', ', $conflicts ) );
			$items[]      = array(
				'priority' => 'Fix first',
				'color'    => '#b32d2e',
				'title'    => __( 'SEO plugin conflict detected', 'wwb-seo-master' ),
				'help'     => $conflictHelp,
				'url'      => admin_url( 'plugins.php' ),
				'button'   => __( 'Review plugins', 'wwb-seo-master' ),
			);
		}
		if ( $this->options->get( 'organization_name', '' ) === '' ) {
			$items[] = array(
				'priority' => 'Quick win',
				'color'    => '#dba617',
				'title'    => __( 'Add your public identity', 'wwb-seo-master' ),
				'help'     => __( 'An organization or person name helps complete the site-wide schema graph.', 'wwb-seo-master' ),
				'url'      => $settings,
				'button'   => __( 'Add name and logo', 'wwb-seo-master' ),
			);}
		if ( $siteKit['active'] && ! $this->options->get( 'site_kit_mode', 0 ) ) {
			$items[] = array(
				'priority' => 'Quick win',
				'color'    => '#2271b1',
				'title'    => __( 'Enable Site Kit companion mode', 'wwb-seo-master' ),
				'help'     => __( 'Avoid duplicate Google setup while keeping Site Kit responsible for its own account connection.', 'wwb-seo-master' ),
				'url'      => $settings,
				'button'   => __( 'Open settings', 'wwb-seo-master' ),
			);}
		$items[] = array(
			'priority' => 'Monitor',
			'color'    => '#2271b1',
			'title'    => __( 'Run a technical scan', 'wwb-seo-master' ),
			'help'     => __( 'Find indexability, metadata, schema, image and internal-link issues across published content.', 'wwb-seo-master' ),
			'url'      => admin_url( 'admin.php?page=wwb-seo-v4-technical' ),
			'button'   => __( 'Open technical SEO', 'wwb-seo-master' ),
		);
		$items[] = array(
			'priority' => 'Monitor',
			'color'    => '#16833b',
			'title'    => __( 'Inspect an important page', 'wwb-seo-master' ),
			'help'     => __( 'Review canonical, robots and sitemap signals together before asking search engines to index it.', 'wwb-seo-master' ),
			'url'      => admin_url( 'admin.php?page=wwb-seo-v4-indexability' ),
			'button'   => __( 'Open inspector', 'wwb-seo-master' ),
		);
		return $items;
	}

	private function health(): void {
		echo '<h2>' . esc_html__( 'System health', 'wwb-seo-master' ) . '</h2><table class="widefat striped" style="max-width:900px"><tbody>';
		foreach ( $this->environment->checks() as $check ) {
			echo '<tr><td style="width:28px"><span class="dashicons ' . ( $check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning' ) . '" style="color:' . ( $check['ok'] ? '#16833b' : '#b32d2e' ) . '"></span></td><th>' . esc_html( $check['label'] ) . '</th><td>' . esc_html( $check['value'] ) . '</td><td>' . esc_html( $check['help'] ) . '</td></tr>';}
		echo '</tbody></table>';
	}

	private function inspection( int $postId ): void {
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post || $post->post_status !== 'publish' ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The selected content is not published.', 'wwb-seo-master' ) . '</p></div>';
			return;}
		$url            = get_permalink( $postId );
		$canonical      = $this->meta->get( $postId, 'canonical', $url );
		$robots         = $this->meta->get( $postId, 'robots', 'index,follow,max-image-preview:large' );
		$indexable      = ! str_contains( strtolower( $robots ), 'noindex' );
		$canonicalLocal = strcasecmp( (string) wp_parse_url( $canonical, PHP_URL_HOST ), (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) === 0;
		$sitemap        = $this->options->enabled( 'sitemap' ) && $indexable && $canonicalLocal;
		$verdictGood = $indexable && $canonicalLocal && $sitemap;
		echo '<div class="postbox" style="max-width:900px;padding:20px;margin-top:18px"><h2 style="margin-top:0">' . esc_html( get_the_title( $post ) ) . '</h2>';
		echo '<p><strong>' . esc_html__( 'Result:', 'wwb-seo-master' ) . '</strong> ' . esc_html( $verdictGood ? __( 'No local indexability problem detected.', 'wwb-seo-master' ) : __( 'One or more local signals need review.', 'wwb-seo-master' ) ) . '</p><table class="widefat striped"><tbody>';
		foreach ( array(
			__( 'Published URL', 'wwb-seo-master' )        => array( $url, true, __( 'The public address inspected by this local check.', 'wwb-seo-master' ) ),
			__( 'Robots directive', 'wwb-seo-master' )     => array( $robots, $indexable, $indexable ? __( 'The page is not blocked by a WWB noindex directive.', 'wwb-seo-master' ) : __( 'Change Robots in the WWB SEO panel if this page should appear in search.', 'wwb-seo-master' ) ),
			__( 'Canonical URL', 'wwb-seo-master' )        => array( $canonical, $canonicalLocal, $canonicalLocal ? __( 'The preferred URL is on this website.', 'wwb-seo-master' ) : __( 'The page points search engines to another website as the preferred version. Confirm that this is intentional.', 'wwb-seo-master' ) ),
			__( 'Eligible for sitemap', 'wwb-seo-master' ) => array( $sitemap ? __( 'Yes', 'wwb-seo-master' ) : __( 'No', 'wwb-seo-master' ), $sitemap, $sitemap ? __( 'WWB can include this page in the WordPress XML sitemap.', 'wwb-seo-master' ) : __( 'Enable the sitemap module and resolve robots or canonical warnings if this page belongs in the sitemap.', 'wwb-seo-master' ) ),
			__( 'Local indexability verdict', 'wwb-seo-master' ) => array( $indexable && $canonicalLocal ? __( 'Indexable', 'wwb-seo-master' ) : __( 'Needs review', 'wwb-seo-master' ), $indexable && $canonicalLocal, __( 'This verdict checks local configuration only; search engines make the final indexing decision.', 'wwb-seo-master' ) ),
		) as $label => $row ) {
			echo '<tr><th style="width:220px">' . esc_html( $label ) . '</th><td><span class="dashicons ' . ( $row[1] ? 'dashicons-yes-alt' : 'dashicons-warning' ) . '" style="color:' . ( $row[1] ? '#16833b' : '#b32d2e' ) . '"></span> <strong>' . esc_html( $row[0] ) . '</strong><br><small>' . esc_html( $row[2] ) . '</small></td></tr>';}
		$editUrl = get_edit_post_link( $postId, 'raw' );
		$editUrl = is_string( $editUrl ) ? $editUrl . '#wwb_seo_v4' : '';
		echo '</tbody></table><p><a class="button button-primary" href="' . esc_url( $editUrl ) . '">' . esc_html__( 'Open this page’s WWB SEO panel', 'wwb-seo-master' ) . '</a> <a class="button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View published page', 'wwb-seo-master' ) . '</a></p></div>';
	}
}
