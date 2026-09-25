<?php
/**
 * Content portfolio admin page.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Analysis\ContentPortfolio;
use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\SEORevisions;

final class ContentPortfolioPage {
	public function __construct( private ContentPortfolio $portfolio, private Meta $meta, private SEORevisions $revisions ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Content portfolio', 'wwb-seo-master' ), __( 'Content portfolio', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-content', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook !== 'wwb-seo_page_wwb-seo-content' ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-content-portfolio', plugins_url( 'assets/admin-content-portfolio.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
		wp_enqueue_style( 'wwb-seo-content-portfolio-layout', plugins_url( 'assets/admin-content-portfolio-layout.css', WWBSEOMA_FILE ), array( 'wwb-seo-content-portfolio' ), WWBSEOMA_VERSION );
		wp_enqueue_script( 'wwb-seo-content-portfolio', plugins_url( 'assets/admin-content-portfolio.js', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION, true );
		/* translators: %d: number of selected content items. */
		$selectedMany = __( '%d items selected', 'wwb-seo-master' );
		wp_localize_script( 'wwb-seo-content-portfolio', 'wwbSeoPortfolio', array( 'selectedOne' => __( '1 item selected', 'wwb-seo-master' ), 'selectedMany' => $selectedMany ) );
	}

	public function previewBulk(): void {
		$this->authorizeBulk( 'wwb_seo_bulk_preview' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- authorizeBulk() verified the action nonce immediately above.
		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $_POST['post_ids'] ?? array() ) ) ) ) );
		$action = sanitize_key( wp_unslash( $_POST['bulk_action'] ?? '' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( $ids === array() || ! isset( $this->bulkActions()[ $action ] ) ) { $this->bulkRedirect( 'bulk_error', __( 'Choose at least one page and a valid action.', 'wwb-seo-master' ) ); }
		$ids = array_values( array_filter( $ids, static fn( $id ) => current_user_can( 'edit_post', $id ) && get_post_status( $id ) === 'publish' ) );
		if ( $ids === array() ) { $this->bulkRedirect( 'bulk_error', __( 'None of the selected pages can be edited.', 'wwb-seo-master' ) ); }
		$token = wp_generate_password( 24, false, false );
		set_transient( 'wwb_seo_bulk_' . get_current_user_id() . '_' . md5( $token ), array( 'ids' => $ids, 'action' => $action ), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-content', 'bulk_preview' => $token ), admin_url( 'admin.php' ) ) ); exit;
	}

	public function applyBulk(): void {
		$this->authorizeBulk( 'wwb_seo_bulk_apply' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- authorizeBulk() verified the action nonce immediately above.
		$token = sanitize_text_field( wp_unslash( $_POST['bulk_token'] ?? '' ) );
		$key = 'wwb_seo_bulk_' . get_current_user_id() . '_' . md5( $token );
		$plan = get_transient( $key );
		if ( ! is_array( $plan ) || ! isset( $this->bulkActions()[ $plan['action'] ?? '' ] ) ) { $this->bulkRedirect( 'bulk_error', __( 'The bulk preview expired. Please select the content again.', 'wwb-seo-master' ) ); }
		$changed = 0;
		foreach ( $plan['ids'] as $postId ) {
			$postId = absint( $postId );
			if ( ! current_user_can( 'edit_post', $postId ) ) { continue; }
			$before = $this->revisions->snapshot( $postId );
			$this->applyAction( $postId, (string) $plan['action'] );
			if ( $this->revisions->record( $postId, $before, $this->revisions->snapshot( $postId ), 'bulk', __( 'Changed from Content Portfolio bulk edit.', 'wwb-seo-master' ) ) ) { ++$changed; }
		}
		delete_transient( $key );
		$this->bulkRedirect( 'bulk_updated', (string) $changed );
	}

	public function rebuild(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) );
		}
		check_admin_referer( 'wwb_seo_rebuild_content' );
		$result = $this->portfolio->rebuild();
		$url = add_query_arg( array( 'page' => 'wwb-seo-content', 'indexed' => 1, 'posts' => $result['posts'], 'links' => $result['links'] ), admin_url( 'admin.php' ) );
		wp_safe_redirect( $url );
		exit;
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;
		}
		$filter = isset( $_GET['portfolio_filter'] ) ? sanitize_key( wp_unslash( $_GET['portfolio_filter'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search.
		$paged = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		$indexReady = ! empty( $this->portfolio->indexStatus()['complete'] );
		$all = $this->content( $indexReady );
		$counts = $this->counts( $all );
		$visible = array_values( array_filter( $all, fn( $item ) => $this->matches( $item, $filter, $search ) ) );
		$perPage = 20;
		$totalPages = max( 1, (int) ceil( count( $visible ) / $perPage ) );
		$paged = min( $paged, $totalPages );
		$rows = array_slice( $visible, ( $paged - 1 ) * $perPage, $perPage );

		echo '<div class="wrap wwb-content-portfolio"><div class="wwb-portfolio-hero"><div><span class="wwb-eyebrow">WWB SEO Master</span><h1>' . esc_html__( 'Content portfolio', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'See which pages deserve attention and strengthen the paths to your most important content.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_rebuild_content">';
		wp_nonce_field( 'wwb_seo_rebuild_content' );
		submit_button( __( 'Analyze website', 'wwb-seo-master' ), 'secondary', 'submit', false );
		echo '</form></div>';
		$this->bulkNotices();
		$this->bulkPreview();

		if ( isset( $_GET['indexed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Success notice only.
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Content analysis completed. Internal link counts are now up to date.', 'wwb-seo-master' ) . '</p></div>';
		}
		if ( empty( $this->portfolio->indexStatus()['complete'] ) ) {
			echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Start with an analysis.', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'WWB will build a private, local index of links between published pages. No content is sent anywhere.', 'wwb-seo-master' ) . '</p></div>';
		}

		echo '<div class="wwb-portfolio-stats">';
		$this->stat( __( 'Published', 'wwb-seo-master' ), $counts['all'], __( 'content items', 'wwb-seo-master' ), 'dashicons-media-document' );
		$this->stat( __( 'Important', 'wwb-seo-master' ), $counts['cornerstone'], __( 'marked as priority', 'wwb-seo-master' ), 'dashicons-star-filled' );
		$this->stat( __( 'Orphaned', 'wwb-seo-master' ), $indexReady ? (string) $counts['orphaned'] : '—', $indexReady ? __( 'without incoming links', 'wwb-seo-master' ) : __( 'analyze to calculate', 'wwb-seo-master' ), 'dashicons-admin-links' );
		$this->stat( __( 'Link issues', 'wwb-seo-master' ), $counts['issues'], __( 'broken links or redirects', 'wwb-seo-master' ), 'dashicons-warning' );
		echo '</div>';

		echo '<div class="wwb-portfolio-toolbar"><nav aria-label="' . esc_attr__( 'Content filters', 'wwb-seo-master' ) . '">';
		foreach ( array( 'all' => __( 'All content', 'wwb-seo-master' ), 'cornerstone' => __( 'Important', 'wwb-seo-master' ), 'orphaned' => __( 'Orphaned', 'wwb-seo-master' ), 'stale' => __( 'Needs refresh', 'wwb-seo-master' ), 'issues' => __( 'Link issues', 'wwb-seo-master' ) ) as $key => $label ) {
			$url = add_query_arg( array( 'page' => 'wwb-seo-content', 'portfolio_filter' => $key ), admin_url( 'admin.php' ) );
			echo '<a class="' . ( $filter === $key ? 'is-active' : '' ) . '" href="' . esc_url( $url ) . '" ' . ( $filter === $key ? 'aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span>' . esc_html( (string) $counts[ $key ] ) . '</span></a>';
		}
		echo '</nav><form method="get"><input type="hidden" name="page" value="wwb-seo-content"><input type="hidden" name="portfolio_filter" value="' . esc_attr( $filter ) . '"><label class="screen-reader-text" for="wwb-content-search">' . esc_html__( 'Search content', 'wwb-seo-master' ) . '</label><input id="wwb-content-search" type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search content…', 'wwb-seo-master' ) . '"><button class="button">' . esc_html__( 'Search', 'wwb-seo-master' ) . '</button></form></div>';

		if ( $rows === array() ) {
			echo '<div class="wwb-portfolio-empty"><span class="dashicons dashicons-yes-alt"></span><h2>' . esc_html__( 'Nothing needs attention here', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Try another filter or search term.', 'wwb-seo-master' ) . '</p></div>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wwb-bulk-form"><input type="hidden" name="action" value="wwb_seo_bulk_preview">'; wp_nonce_field( 'wwb_seo_bulk_preview' );
			echo '<div class="wwb-bulk-bar"><label for="wwb-bulk-action">' . esc_html__( 'With selected content:', 'wwb-seo-master' ) . '</label><select id="wwb-bulk-action" name="bulk_action"><option value="">' . esc_html__( 'Choose an action', 'wwb-seo-master' ) . '</option>';
			foreach ( $this->bulkActions() as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>'; }
			echo '</select><button class="button button-primary">' . esc_html__( 'Preview changes', 'wwb-seo-master' ) . '</button><span class="wwb-selected-count" aria-live="polite"></span></div>';
			echo '<div class="wwb-portfolio-table-wrap"><table class="widefat fixed striped wwb-portfolio-table"><thead><tr><th><label><input type="checkbox" class="wwb-select-all"> <span class="screen-reader-text">' . esc_html__( 'Select all visible content', 'wwb-seo-master' ) . '</span></label> ' . esc_html__( 'Content', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Status', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Incoming', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Outgoing', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Last updated', 'wwb-seo-master' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'Actions', 'wwb-seo-master' ) . '</span></th></tr></thead><tbody>';
			foreach ( $rows as $item ) {
				$this->row( $item );
			}
			echo '</tbody></table></div></form>';
		}
		if ( $totalPages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $totalPages, 'type' => 'list' ) ) ) . '</div></div>';
		}
		$status = $this->portfolio->indexStatus();
		if ( ! empty( $status['updated'] ) ) {
			$updated = get_date_from_gmt( (string) $status['updated'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
			echo '<p class="description wwb-index-note">' . esc_html( sprintf( /* translators: %s: date and time. */ __( 'Link index last updated: %s. It is also maintained when content is saved.', 'wwb-seo-master' ), $updated ) ) . '</p>';
		}
		echo '</div>';
	}

	private function content( bool $indexReady ): array {
		$posts = get_posts( array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ), 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'modified', 'order' => 'DESC' ) );
		$items = array();
		foreach ( $posts as $post ) {
			$cornerstone = $this->meta->get( $post->ID, 'cornerstone' ) === '1';
			$incoming = $this->portfolio->incoming( $post->ID );
			$issues = $this->portfolio->issues( $post->ID );
			$items[] = array( 'post' => $post, 'cornerstone' => $cornerstone, 'incoming' => $incoming, 'outgoing' => count( $this->portfolio->outgoing( $post->ID ) ), 'orphaned' => $indexReady && $incoming === 0, 'stale' => $cornerstone && $this->portfolio->isStale( $post ), 'issues' => $issues );
		}
		return $items;
	}

	private function counts( array $items ): array {
		return array( 'all' => count( $items ), 'cornerstone' => count( array_filter( $items, fn( $i ) => $i['cornerstone'] ) ), 'orphaned' => count( array_filter( $items, fn( $i ) => $i['orphaned'] ) ), 'stale' => count( array_filter( $items, fn( $i ) => $i['stale'] ) ), 'issues' => count( array_filter( $items, fn( $i ) => $i['issues'] !== array() ) ) );
	}

	private function matches( array $item, string $filter, string $search ): bool {
		if ( in_array( $filter, array( 'cornerstone', 'orphaned', 'stale', 'issues' ), true ) && empty( $item[ $filter ] ) ) {
			return false;
		}
		return $search === '' || stripos( get_the_title( $item['post'] ), $search ) !== false;
	}

	private function stat( string $label, int|string $value, string $help, string $icon ): void {
		echo '<div class="wwb-portfolio-stat"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><div><small>' . esc_html( $label ) . '</small><strong>' . esc_html( (string) $value ) . '</strong><p>' . esc_html( $help ) . '</p></div></div>';
	}

	private function row( array $item ): void {
		$post = $item['post'];
		$title = get_the_title( $post ) ?: __( 'Untitled', 'wwb-seo-master' );
		$edit = get_edit_post_link( $post->ID, 'raw' );
		echo '<tr><td data-label="' . esc_attr__( 'Content', 'wwb-seo-master' ) . '"><label class="wwb-row-select"><input type="checkbox" name="post_ids[]" value="' . esc_attr( (string) $post->ID ) . '"><span class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: content title. */ __( 'Select %s', 'wwb-seo-master' ), $title ) ) . '</span></label><strong><a href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a></strong><small>' . esc_html( get_post_type_object( $post->post_type )->labels->singular_name ?? $post->post_type ) . '</small></td><td data-label="' . esc_attr__( 'Status', 'wwb-seo-master' ) . '"><div class="wwb-status-list">';
		if ( $item['cornerstone'] ) { echo '<span class="is-important">' . esc_html__( 'Important', 'wwb-seo-master' ) . '</span>'; }
		if ( $item['orphaned'] ) { echo '<span class="needs-work">' . esc_html__( 'Orphaned', 'wwb-seo-master' ) . '</span>'; }
		if ( $item['stale'] ) { echo '<span class="needs-work">' . esc_html__( 'Refresh', 'wwb-seo-master' ) . '</span>'; }
		if ( $item['issues'] !== array() ) {
			/* translators: %d: number of link issues found on this content item. */
			$issueCount = sprintf( _n( '%d link issue', '%d link issues', count( $item['issues'] ), 'wwb-seo-master' ), count( $item['issues'] ) );
			echo '<span class="needs-work">' . esc_html( $issueCount ) . '</span><details class="wwb-link-issues"><summary>' . esc_html__( 'View links', 'wwb-seo-master' ) . '</summary><ul>';
			foreach ( $item['issues'] as $issue ) {
				$label = ( $issue['type'] ?? '' ) === 'broken' ? __( 'Broken', 'wwb-seo-master' ) : __( 'Redirects', 'wwb-seo-master' );
				echo '<li><strong>' . esc_html( $label ) . ':</strong> <code>' . esc_html( (string) ( $issue['url'] ?? '' ) ) . '</code>';
				if ( ! empty( $issue['target'] ) ) { echo '<br><small>→ ' . esc_html( (string) $issue['target'] ) . '</small>'; }
				echo '</li>';
			}
			echo '</ul></details>';
		}
		if ( ! $item['orphaned'] && ! $item['stale'] && $item['issues'] === array() ) { echo '<span class="is-good">' . esc_html__( 'Healthy', 'wwb-seo-master' ) . '</span>'; }
		echo '</div></td><td data-label="' . esc_attr__( 'Incoming', 'wwb-seo-master' ) . '"><strong>' . esc_html( (string) $item['incoming'] ) . '</strong></td><td data-label="' . esc_attr__( 'Outgoing', 'wwb-seo-master' ) . '"><strong>' . esc_html( (string) $item['outgoing'] ) . '</strong></td><td data-label="' . esc_attr__( 'Last updated', 'wwb-seo-master' ) . '">' . esc_html( get_the_modified_date( '', $post ) ) . '</td><td><a class="button button-small" href="' . esc_url( $edit ) . '">' . esc_html__( 'Improve', 'wwb-seo-master' ) . '</a></td></tr>';
	}

	private function bulkActions(): array {
		return array(
			'cornerstone_on'  => __( 'Mark as important content', 'wwb-seo-master' ),
			'cornerstone_off' => __( 'Remove important-content mark', 'wwb-seo-master' ),
			'robots_index'    => __( 'Allow indexing', 'wwb-seo-master' ),
			'robots_noindex'  => __( 'Set noindex', 'wwb-seo-master' ),
			'canonical_clear' => __( 'Remove custom canonical URL', 'wwb-seo-master' ),
			'schema_webpage'  => __( 'Replace schema with WebPage', 'wwb-seo-master' ),
			'schema_article'  => __( 'Replace schema with Article', 'wwb-seo-master' ),
			'schema_product'  => __( 'Replace schema with Product', 'wwb-seo-master' ),
		);
	}

	private function applyAction( int $postId, string $action ): void {
		$changes = array(
			'cornerstone_on' => array( 'cornerstone', '1' ), 'cornerstone_off' => array( 'cornerstone', '' ),
			'robots_index' => array( 'robots', 'index,follow' ), 'robots_noindex' => array( 'robots', 'noindex,follow' ),
			'canonical_clear' => array( 'canonical', '' ), 'schema_webpage' => array( 'schema_type', 'WebPage' ),
			'schema_article' => array( 'schema_type', 'Article' ), 'schema_product' => array( 'schema_type', 'Product' ),
		);
		if ( isset( $changes[ $action ] ) ) {
			$this->meta->set( $postId, $changes[ $action ][0], $changes[ $action ][1] );
			if ( str_starts_with( $action, 'schema_' ) ) { $this->meta->set( $postId, 'schema_data', '' ); $this->meta->set( $postId, 'schema_json', '' ); }
		}
	}

	private function bulkPreview(): void {
		$token = isset( $_GET['bulk_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['bulk_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Random transient lookup token; confirmation has its own nonce.
		if ( $token === '' ) { return; }
		$plan = get_transient( 'wwb_seo_bulk_' . get_current_user_id() . '_' . md5( $token ) );
		if ( ! is_array( $plan ) || ! isset( $this->bulkActions()[ $plan['action'] ?? '' ] ) ) { return; }
		echo '<div class="wwb-bulk-preview"><h2>' . esc_html__( 'Preview bulk changes', 'wwb-seo-master' ) . '</h2><p><strong>' . esc_html( $this->bulkActions()[ $plan['action'] ] ) . '</strong></p><p>' . esc_html( sprintf( /* translators: %d: number of selected content items. */ _n( '%d content item will be updated.', '%d content items will be updated.', count( $plan['ids'] ), 'wwb-seo-master' ), count( $plan['ids'] ) ) ) . '</p><ul>';
		foreach ( $plan['ids'] as $id ) { echo '<li>' . esc_html( get_the_title( absint( $id ) ) ?: __( 'Untitled', 'wwb-seo-master' ) ) . '</li>'; }
		echo '</ul><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_bulk_apply"><input type="hidden" name="bulk_token" value="' . esc_attr( $token ) . '">'; wp_nonce_field( 'wwb_seo_bulk_apply' ); submit_button( __( 'Confirm changes', 'wwb-seo-master' ), 'primary', 'submit', false ); echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=wwb-seo-content' ) ) . '">' . esc_html__( 'Cancel', 'wwb-seo-master' ) . '</a></form></div>';
	}

	private function bulkNotices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only redirect status messages; mutations occurred in nonce-protected handlers.
		if ( isset( $_GET['bulk_updated'] ) ) {
			$count = absint( $_GET['bulk_updated'] );
			/* translators: %d: changed content items. */
			$message = sprintf( _n( '%d content item was updated.', '%d content items were updated.', $count, 'wwb-seo-master' ), $count );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
		}
		if ( isset( $_GET['bulk_error'] ) ) { echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['bulk_error'] ) ) ) . '</p></div>'; }
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	private function authorizeBulk( string $nonce ): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), esc_html__( 'Forbidden', 'wwb-seo-master' ), array( 'response' => 403 ) ); }
		check_admin_referer( $nonce );
	}

	private function bulkRedirect( string $key, string $value ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-content', $key => $value ), admin_url( 'admin.php' ) ) ); exit;
	}
}
