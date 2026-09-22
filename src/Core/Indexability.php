<?php
/**
 * Central indexability decisions shared by metadata, sitemaps and admin tools.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The candidate scan is capped at 500 and cached; metadata prefiltering avoids inspecting the full sitemap corpus.
// phpcs:disable WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in,WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- These are the documented core sitemap exclusion arguments and contain at most the cached bounded scan results.

final class Indexability {
	public function __construct( private Meta $meta, private TermMeta $terms ) {}

	public function postIsIndexable( int $postId ): bool {
		$robots = strtolower( $this->meta->get( $postId, 'robots', 'index,follow,max-image-preview:large' ) );
		if ( str_contains( $robots, 'noindex' ) ) {
			return false;}
		$permalink = get_permalink( $postId );
		if ( ! is_string( $permalink ) || $permalink === '' ) {
			return false;}
		$canonical = $this->meta->get( $postId, 'canonical', $permalink );
		return $this->sameUrl( $canonical, $permalink );
	}

	public function termIsIndexable( int $termId ): bool {
		$robots = strtolower( $this->terms->get( $termId, 'robots', 'index,follow,max-image-preview:large' ) );
		if ( str_contains( $robots, 'noindex' ) ) {
			return false;}
		$link = get_term_link( $termId );
		if ( is_wp_error( $link ) || ! is_string( $link ) ) {
			return false;}
		return $this->sameUrl( $this->terms->get( $termId, 'canonical', $link ), $link );
	}

	public function invalidatePost( int $postId ): void {
		$type = get_post_type( $postId );
		if ( is_string( $type ) && $type !== '' ) {
			delete_transient( 'wwb_seo_sitemap_excluded_posts_' . md5( $type . '|' . WWBSEOMA_VERSION ) );}
	}

	public function invalidateTerm( int $termId, int $ttId = 0, string $taxonomy = '' ): void {
		if ( $taxonomy !== '' ) {
			delete_transient( 'wwb_seo_sitemap_excluded_terms_' . md5( $taxonomy . '|' . WWBSEOMA_VERSION ) );}
	}

	public function filterPostQuery( array $args, string $postType ): array {
		$key      = 'wwb_seo_sitemap_excluded_posts_' . md5( $postType . '|' . WWBSEOMA_VERSION );
		$excluded = get_transient( $key );
		if ( ! is_array( $excluded ) ) {
			$excluded = array();
			$page     = 1;
			do {
				$candidates = get_posts(
					array(
						'post_type'              => $postType,
						'post_status'            => 'publish',
						'fields'                 => 'ids',
						'posts_per_page'         => 500,
						'paged'                  => $page,
						'orderby'                => 'ID',
						'order'                  => 'ASC',
						'no_found_rows'          => true,
						'update_post_meta_cache' => true,
						'update_post_term_cache' => false,
						'meta_query'             => array(
							'relation' => 'OR',
							array(
								'key'     => Meta::PREFIX . 'robots',
								'value'   => 'noindex',
								'compare' => 'LIKE',
							),
							array(
								'key'     => Meta::PREFIX . 'canonical',
								'compare' => 'EXISTS',
							),
						),
					)
				);
				foreach ( $candidates as $id ) {
					$id = (int) $id;
					if ( ! $this->postIsIndexable( $id ) ) {
						$excluded[] = $id;}
				}
				++$page;
			} while ( count( $candidates ) === 500 );
			set_transient( $key, $excluded, HOUR_IN_SECONDS );
		}
		$args['post__not_in'] = array_values( array_unique( array_merge( array_map( 'intval', (array) ( $args['post__not_in'] ?? array() ) ), array_map( 'intval', $excluded ) ) ) );
		return $args;
	}

	public function filterTermQuery( array $args, string $taxonomy ): array {
		$key      = 'wwb_seo_sitemap_excluded_terms_' . md5( $taxonomy . '|' . WWBSEOMA_VERSION );
		$excluded = get_transient( $key );
		if ( ! is_array( $excluded ) ) {
			$excluded = array();
			$offset   = 0;
			do {
				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
						'fields'     => 'ids',
						'number'     => 500,
						'offset'     => $offset,
						'orderby'    => 'term_id',
						'order'      => 'ASC',
					)
				);
				if ( is_wp_error( $terms ) ) {
					break;}
				foreach ( $terms as $id ) {
					$id = (int) $id;
					if ( ! $this->termIsIndexable( $id ) ) {
						$excluded[] = $id;}
				}
				$offset += count( $terms );
			} while ( count( $terms ) === 500 );
			set_transient( $key, $excluded, HOUR_IN_SECONDS );
		}
		$args['exclude'] = array_values( array_unique( array_merge( array_map( 'intval', (array) ( $args['exclude'] ?? array() ) ), array_map( 'intval', $excluded ) ) ) );
		return $args;
	}

	private function sameUrl( string $left, string $right ): bool {
		$normalize = static function ( string $url ): string {
			$parts = wp_parse_url( $url );
			if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
				return '';}
			$scheme = strtolower( (string) ( $parts['scheme'] ?? 'https' ) );
			$host   = strtolower( (string) $parts['host'] );
			$port   = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
			$path   = '/' . ltrim( (string) ( $parts['path'] ?? '/' ), '/' );
			$path   = $path === '/' ? '/' : untrailingslashit( $path );
			$query  = isset( $parts['query'] ) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
			return $scheme . '://' . $host . $port . $path . $query;
		};
		$a         = $normalize( $left );
		$b         = $normalize( $right );
		return $a !== '' && hash_equals( $a, $b );
	}
}
