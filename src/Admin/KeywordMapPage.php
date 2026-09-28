<?php
/** Keyword and Search Intent Map admin screen. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- GET values only filter the already-authorized read-only report; POST values are protected by authorize().

use WildWebBuilder\SEOMaster\Analysis\KeywordMap;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class KeywordMapPage {
	public function __construct( private KeywordMap $map ) {}
	public function menu(): void { add_submenu_page( 'wwb-seo-v4', __( 'Keyword & Search Intent Map', 'wwb-seo-master' ), __( 'Keyword Map', 'wwb-seo-master' ), Capabilities::EDIT_CONTENT, 'wwb-seo-keyword-map', array( $this, 'page' ) ); }
	public function assets( string $hook ): void { if ( $hook === 'wwb-seo_page_wwb-seo-keyword-map' ) { wp_enqueue_style( 'wwb-seo-keyword-map', plugins_url( 'assets/admin-keyword-map.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION ); } }
	public function refresh(): void { $this->authorize( 'wwb_seo_keyword_map_refresh' ); $this->map->refresh(); $this->redirect( array( 'refreshed' => 1 ) ); }
	public function save(): void {
		$this->authorize( 'wwb_seo_keyword_map_save' );
		$result = $this->map->save( absint( $_POST['post_id'] ?? 0 ), sanitize_text_field( wp_unslash( $_POST['topic'] ?? '' ) ), sanitize_key( wp_unslash( $_POST['intent'] ?? '' ) ), sanitize_key( wp_unslash( $_POST['role'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['cluster'] ?? '' ) ) );
		$this->redirect( array( is_wp_error( $result ) ? 'save_error' : 'saved' => 1 ) );
	}
	public function page(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		$report = $this->map->report();
		$status = sanitize_key( wp_unslash( $_GET['map_status'] ?? 'all' ) );
		$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$page = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$items = array_values( array_filter( $report['items'], static function ( $item ) use ( $status, $search ) { if ( $status !== 'all' && $item['status'] !== $status ) { return false; } return $search === '' || stripos( $item['title'] . ' ' . $item['topic'] . ' ' . $item['cluster'], $search ) !== false; } ) );
		usort( $items, static fn( $a, $b ) => ( $b['opportunity'] <=> $a['opportunity'] ) ?: strcmp( $a['title'], $b['title'] ) );
		$perPage = 25; $totalPages = max( 1, (int) ceil( count( $items ) / $perPage ) ); $page = min( $page, $totalPages ); $visible = array_slice( $items, ( $page - 1 ) * $perPage, $perPage );
		$conflicts = count( array_filter( $report['items'], static fn( $item ) => $item['status'] === 'conflict' ) );
		$gaps = count( array_filter( $report['clusters'], static fn( $cluster ) => ! $cluster['has_pillar'] && $cluster['pages'] > 1 ) );
		echo '<div class="wrap wwb-keyword-map"><section class="wwb-map-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'Keyword & Search Intent Map', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Give every page a clear topic, intent and role—then reveal conflicts and missing pillar pages before they dilute your content strategy.', 'wwb-seo-master' ) . '</p></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_keyword_map_refresh">'; wp_nonce_field( 'wwb_seo_keyword_map_refresh' ); echo '<button class="button button-primary button-hero">' . esc_html__( 'Build content map', 'wwb-seo-master' ) . '</button></form></section>';
		$this->notices();
		if ( $report['generated'] === '' ) { echo '<section class="wwb-map-empty"><span class="dashicons dashicons-networking"></span><h2>' . esc_html__( 'See how every page fits together', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Build the map to generate explainable local suggestions. Nothing is saved to a page until you approve its plan.', 'wwb-seo-master' ) . '</p></section></div>'; return; }
		echo '<section class="wwb-map-stats"><div><strong>' . esc_html( (string) count( $report['items'] ) ) . '</strong><span>' . esc_html__( 'mapped pages', 'wwb-seo-master' ) . '</span></div><div class="is-warning"><strong>' . esc_html( (string) $conflicts ) . '</strong><span>' . esc_html__( 'topic conflicts', 'wwb-seo-master' ) . '</span></div><div class="is-gap"><strong>' . esc_html( (string) $gaps ) . '</strong><span>' . esc_html__( 'clusters missing a pillar', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) count( $report['clusters'] ) ) . '</strong><span>' . esc_html__( 'content clusters', 'wwb-seo-master' ) . '</span></div></section>';
		echo '<form class="wwb-map-filters" method="get"><input type="hidden" name="page" value="wwb-seo-keyword-map"><label class="screen-reader-text" for="wwb-map-search">' . esc_html__( 'Search content map', 'wwb-seo-master' ) . '</label><input id="wwb-map-search" type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search topics, pages or clusters…', 'wwb-seo-master' ) . '"><select name="map_status"><option value="all">' . esc_html__( 'All statuses', 'wwb-seo-master' ) . '</option>';
		foreach ( array( 'good' => __( 'Good coverage', 'wwb-seo-master' ), 'conflict' => __( 'Topic conflict', 'wwb-seo-master' ), 'missing-pillar' => __( 'Missing pillar', 'wwb-seo-master' ) ) as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $status, $key, false ) . '>' . esc_html( $label ) . '</option>'; }
		echo '</select><button class="button">' . esc_html__( 'Filter', 'wwb-seo-master' ) . '</button><span>' . esc_html( sprintf( /* translators: %s: UTC report timestamp. */ __( 'Last built: %s UTC', 'wwb-seo-master' ), $report['generated'] ) ) . '</span></form><div class="wwb-map-list">';
		foreach ( $visible as $item ) { $this->card( $item ); }
		if ( $visible === array() ) { echo '<section class="wwb-map-empty compact"><h2>' . esc_html__( 'No pages match this view', 'wwb-seo-master' ) . '</h2></section>'; }
		echo '</div>';
		if ( $totalPages > 1 ) { echo '<nav class="wwb-map-pages" aria-label="' . esc_attr__( 'Content map pages', 'wwb-seo-master' ) . '">'; for ( $number = 1; $number <= $totalPages; $number++ ) { $url = add_query_arg( array( 'page' => 'wwb-seo-keyword-map', 'map_status' => $status, 's' => $search, 'paged' => $number ), admin_url( 'admin.php' ) ); echo '<a class="' . ( $number === $page ? 'is-current' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( (string) $number ) . '</a>'; } echo '</nav>'; }
		echo '</div>';
	}
	private function card( array $item ): void {
		$statuses = array( 'good' => __( 'Good coverage', 'wwb-seo-master' ), 'conflict' => __( 'Topic conflict', 'wwb-seo-master' ), 'missing-pillar' => __( 'Missing pillar page', 'wwb-seo-master' ) );
		echo '<article class="wwb-map-card status-' . esc_attr( $item['status'] ) . '"><header><div class="wwb-map-score"><strong>' . esc_html( (string) $item['opportunity'] ) . '</strong><small>' . esc_html__( 'opportunity', 'wwb-seo-master' ) . '</small></div><div><span class="wwb-map-status">' . esc_html( $statuses[ $item['status'] ] ?? __( 'Review', 'wwb-seo-master' ) ) . '</span><h2>' . esc_html( $item['title'] ) . '</h2><p>' . esc_html( sprintf( /* translators: %d: Number of incoming internal links. */ _n( '%d incoming internal link', '%d incoming internal links', $item['incoming'], 'wwb-seo-master' ), $item['incoming'] ) ) . ( $item['conflicts'] ? ' · ' . esc_html( sprintf( /* translators: %d: Number of competing pages. */ _n( '%d competing page', '%d competing pages', $item['conflicts'], 'wwb-seo-master' ), $item['conflicts'] ) ) : '' ) . '</p></div></header><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_keyword_map_save"><input type="hidden" name="post_id" value="' . esc_attr( (string) $item['post_id'] ) . '">'; wp_nonce_field( 'wwb_seo_keyword_map_save' );
		echo '<div class="wwb-map-fields"><label><span>' . esc_html__( 'Primary topic', 'wwb-seo-master' ) . '</span><input name="topic" value="' . esc_attr( $item['topic'] ) . '" required></label><label><span>' . esc_html__( 'Search intent', 'wwb-seo-master' ) . '</span><select name="intent">'; foreach ( KeywordMap::INTENTS as $intent ) { echo '<option value="' . esc_attr( $intent ) . '" ' . selected( $item['intent'], $intent, false ) . '>' . esc_html( ucfirst( $intent ) ) . '</option>'; } echo '</select></label><label><span>' . esc_html__( 'Content role', 'wwb-seo-master' ) . '</span><select name="role">'; foreach ( KeywordMap::ROLES as $role ) { echo '<option value="' . esc_attr( $role ) . '" ' . selected( $item['role'], $role, false ) . '>' . esc_html( ucfirst( $role ) ) . '</option>'; } echo '</select></label><label><span>' . esc_html__( 'Content cluster', 'wwb-seo-master' ) . '</span><input name="cluster" value="' . esc_attr( $item['cluster'] ) . '" required></label></div><footer><span class="wwb-map-source">' . esc_html( $item['approved'] ? __( 'Approved plan', 'wwb-seo-master' ) : __( 'Local suggestion — review before saving', 'wwb-seo-master' ) ) . '</span><button class="button button-primary">' . esc_html__( 'Approve page plan', 'wwb-seo-master' ) . '</button><a class="button" href="' . esc_url( $item['edit_url'] ) . '">' . esc_html__( 'Open content', 'wwb-seo-master' ) . '</a></footer></form></article>';
	}
	private function notices(): void { if ( isset( $_GET['refreshed'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Content map rebuilt.', 'wwb-seo-master' ) . '</p></div>'; } if ( isset( $_GET['saved'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Page plan approved and map recalculated.', 'wwb-seo-master' ) . '</p></div>'; } if ( isset( $_GET['save_error'] ) ) { echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The page plan could not be saved.', 'wwb-seo-master' ) . '</p></div>'; } }
	private function authorize( string $nonce ): void { if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } check_admin_referer( $nonce ); }
	private function redirect( array $args ): void { wp_safe_redirect( add_query_arg( array_merge( array( 'page' => 'wwb-seo-keyword-map' ), $args ), admin_url( 'admin.php' ) ) ); exit; }
}
