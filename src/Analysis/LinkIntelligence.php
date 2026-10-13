<?php
/** Site-wide link intelligence. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;

final class LinkIntelligence {
	public const REPORT = 'wwb_seo_link_intelligence';
	private array $inspectionCache = array();

	public function __construct( private Meta $meta ) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		return is_array( $value ) ? wp_parse_args( $value, $this->emptyReport() ) : $this->emptyReport();
	}

	public function scan( bool $checkExternal = false ): array {
		$this->inspectionCache = array();
		$sources = array_merge( $this->postSources(), $this->menuSources(), $this->termSources(), $this->authorSources() );
		$issues = array(); $checked = array(); $links = 0; $externalChecks = 0;
		foreach ( $sources as $source ) {
			foreach ( $this->urls( $source['content'] ) as $url ) {
				++$links;
				$key = md5( $source['type'] . '|' . $source['id'] . '|' . $url );
				$result = $this->inspect( $url, $checkExternal, $externalChecks );
				if ( $result['state'] === 'ok' ) { $checked[ $url ] = $result; continue; }
				$issues[] = array_merge(
					array(
						'id' => $key, 'source_type' => $source['type'], 'source_id' => $source['id'],
						'source' => $source['label'], 'source_url' => $source['url'], 'edit_url' => $source['edit_url'],
						'target' => $url,
					),
					$result
				);
			}
		}
		usort( $issues, static fn( $a, $b ) => $b['priority'] <=> $a['priority'] ?: strcasecmp( $a['source'], $b['source'] ) );
		$report = array(
			'generated' => current_time( 'mysql', true ), 'sources' => count( $sources ), 'links' => $links,
			'unique' => count( $checked ) + count( array_unique( array_column( $issues, 'target' ) ) ),
			'external_checked' => $externalChecks, 'issues' => $issues,
		);
		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function inspect( string $url, bool $checkExternal, int &$externalChecks ): array {
		$cacheKey = ( $checkExternal ? 'external|' : 'local|' ) . $url;
		if ( isset( $this->inspectionCache[ $cacheKey ] ) ) { return $this->inspectionCache[ $cacheKey ]; }
		$homeHost = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$internal = $host === '' || $host === $homeHost;
		if ( $internal ) {
			$absolute = $host === '' ? home_url( '/' . ltrim( $url, '/' ) ) : $url;
			$postId = url_to_postid( strtok( $absolute, '#' ) );
			if ( $postId > 0 ) {
				if ( get_post_status( $postId ) !== 'publish' ) { return $this->remember( $cacheKey, $this->finding( 'error', 96, __( 'Internal destination is not published', 'wwb-seo-master' ), __( 'Replace or remove this link because visitors cannot reach the destination.', 'wwb-seo-master' ) ) ); }
				$robots = strtolower( $this->meta->get( $postId, 'robots' ) );
				if ( str_contains( $robots, 'noindex' ) ) { return $this->remember( $cacheKey, $this->finding( 'review', 78, __( 'Link points to a noindex page', 'wwb-seo-master' ), __( 'Keep the link only when the destination is intentionally excluded from search.', 'wwb-seo-master' ) ) ); }
				$canonical = $this->meta->get( $postId, 'canonical' );
				if ( $canonical !== '' && untrailingslashit( $canonical ) !== untrailingslashit( get_permalink( $postId ) ) ) { return $this->remember( $cacheKey, $this->finding( 'review', 74, __( 'Link points to a non-canonical page', 'wwb-seo-master' ), __( 'Link directly to the preferred canonical destination when it helps the reader.', 'wwb-seo-master' ) ) ); }
				return $this->remember( $cacheKey, array( 'state' => 'ok' ) );
			}
			$path = (string) wp_parse_url( $absolute, PHP_URL_PATH );
			if ( $path === '/' || $path === '' || $this->knownInternalRoute( $absolute, $path ) ) { return $this->remember( $cacheKey, array( 'state' => 'ok' ) ); }
			return $this->remember( $cacheKey, $this->finding( 'error', 100, __( 'Broken internal destination', 'wwb-seo-master' ), __( 'Update the URL, add a reviewed redirect or remove the link.', 'wwb-seo-master' ) ) );
		}
		if ( ! $checkExternal || $externalChecks >= 50 ) { return $this->remember( $cacheKey, array( 'state' => 'ok' ) ); }
		++$externalChecks;
		if ( ! wp_http_validate_url( $url ) ) { return $this->remember( $cacheKey, $this->finding( 'error', 92, __( 'Unsafe or invalid external URL', 'wwb-seo-master' ), __( 'Review the destination before keeping this link.', 'wwb-seo-master' ) ) ); }
		$response = wp_safe_remote_head( $url, array( 'timeout' => 5, 'redirection' => 3, 'user-agent' => 'WWB-SEO-Link-Intelligence/' . WWBSEOMA_VERSION ) );
		if ( ! is_wp_error( $response ) && 405 === (int) wp_remote_retrieve_response_code( $response ) ) { $response = wp_safe_remote_get( $url, array( 'timeout' => 5, 'redirection' => 3, 'limit_response_size' => 1024, 'user-agent' => 'WWB-SEO-Link-Intelligence/' . WWBSEOMA_VERSION ) ); }
		if ( is_wp_error( $response ) ) { return $this->remember( $cacheKey, $this->finding( 'review', 70, __( 'External destination could not be reached', 'wwb-seo-master' ), __( 'Open the link manually before replacing or removing it.', 'wwb-seo-master' ) ) ); }
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 400 || $code === 0 ) { return $this->remember( $cacheKey, $this->finding( 'error', 88, sprintf( /* translators: %d: HTTP status code. */ __( 'External destination returned HTTP %d', 'wwb-seo-master' ), $code ), __( 'Verify the destination and replace or remove the link when it is no longer useful.', 'wwb-seo-master' ) ) ); }
		return $this->remember( $cacheKey, array( 'state' => 'ok' ) );
	}

	private function remember( string $key, array $result ): array { $this->inspectionCache[ $key ] = $result; return $result; }
	private function knownInternalRoute( string $url, string $path ): bool {
		$upload = wp_get_upload_dir();
		if ( ! empty( $upload['baseurl'] ) && str_starts_with( $url, trailingslashit( $upload['baseurl'] ) ) ) { return true; }
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) { if ( $type->has_archive && untrailingslashit( get_post_type_archive_link( $type->name ) ?: '' ) === untrailingslashit( $url ) ) { return true; } }
		$slug = sanitize_title( basename( untrailingslashit( $path ) ) );
		if ( $slug !== '' ) { foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $taxonomy ) { if ( get_term_by( 'slug', $slug, $taxonomy ) ) { return true; } } }
		return (bool) preg_match( '~/(?:feed|wp-json)(?:/|$)~', $path );
	}

	private function finding( string $state, int $priority, string $reason, string $action ): array { return compact( 'state', 'priority', 'reason', 'action' ); }
	private function emptyReport(): array { return array( 'generated' => '', 'sources' => 0, 'links' => 0, 'unique' => 0, 'external_checked' => 0, 'issues' => array() ); }

	private function postSources(): array {
		$out = array(); $types = get_post_types( array( 'public' => true ), 'names' ); unset( $types['attachment'] );
		$query = new \WP_Query( array( 'post_type' => array_values( $types ), 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true ) );
		foreach ( $query->posts as $post ) {
			$out[] = array( 'type' => 'content', 'id' => (int) $post->ID, 'label' => get_the_title( $post ) ?: __( '(Untitled)', 'wwb-seo-master' ), 'url' => get_permalink( $post ), 'edit_url' => get_edit_post_link( $post->ID, 'raw' ) ?: '', 'content' => $post->post_content . "\n" . $post->post_excerpt );
		}
		return $out;
	}

	private function menuSources(): array {
		$out = array(); foreach ( wp_get_nav_menus() as $menu ) { foreach ( wp_get_nav_menu_items( $menu->term_id ) ?: array() as $item ) { $out[] = array( 'type' => 'menu', 'id' => (int) $item->ID, 'label' => sprintf( /* translators: 1: menu name, 2: item title. */ __( '%1$s menu: %2$s', 'wwb-seo-master' ), $menu->name, $item->title ), 'url' => '', 'edit_url' => admin_url( 'nav-menus.php?action=edit&menu=' . $menu->term_id ), 'content' => (string) $item->url ); } }
		return $out;
	}

	private function termSources(): array {
		$out = array(); foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) { foreach ( get_terms( array( 'taxonomy' => $taxonomy->name, 'hide_empty' => false, 'number' => 500 ) ) as $term ) { if ( is_wp_error( $term ) || trim( $term->description ) === '' ) { continue; } $termUrl = get_term_link( $term ); $out[] = array( 'type' => 'taxonomy', 'id' => (int) $term->term_id, 'label' => $taxonomy->labels->singular_name . ': ' . $term->name, 'url' => is_wp_error( $termUrl ) ? '' : $termUrl, 'edit_url' => get_edit_term_link( $term->term_id, $taxonomy->name ) ?: '', 'content' => $term->description ); } }
		return $out;
	}

	private function authorSources(): array {
		$out = array(); foreach ( get_users( array( 'number' => 200, 'fields' => array( 'ID', 'display_name' ) ) ) as $user ) { $description = (string) get_user_meta( $user->ID, 'description', true ); if ( trim( $description ) === '' ) { continue; } $out[] = array( 'type' => 'author', 'id' => (int) $user->ID, 'label' => sprintf( /* translators: %s: author name. */ __( 'Author bio: %s', 'wwb-seo-master' ), $user->display_name ), 'url' => get_author_posts_url( $user->ID ), 'edit_url' => get_edit_user_link( $user->ID ), 'content' => $description ); }
		return $out;
	}

	private function urls( string $content ): array {
		preg_match_all( '~(?:href|src)\s*=\s*(["\'])(.*?)\1|\bhttps?://[^\s<"\']+~i', $content, $matches, PREG_SET_ORDER ); $urls = array();
		foreach ( $matches as $match ) { $url = $match[2] ?? $match[0]; $url = html_entity_decode( trim( $url ), ENT_QUOTES, 'UTF-8' ); if ( str_starts_with( $url, '#' ) || str_starts_with( $url, 'mailto:' ) || str_starts_with( $url, 'tel:' ) || str_starts_with( $url, 'javascript:' ) ) { continue; } if ( str_starts_with( $url, '/' ) ) { $url = home_url( $url ); } if ( preg_match( '~^https?://~i', $url ) ) { $urls[] = esc_url_raw( $url ); } }
		return array_values( array_unique( array_filter( $urls ) ) );
	}
}
