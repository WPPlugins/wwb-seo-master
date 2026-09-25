<?php
/** Explainable local and Google indexability intelligence. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Indexability;
use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\SearchConsole;
use WildWebBuilder\SEOMaster\Core\SitemapControls;

final class IndexIntelligence {
	public const REPORT = 'wwb_seo_index_intelligence';

	public function __construct( private Meta $meta, private Options $options, private Indexability $indexability, private SitemapControls $sitemapControls, private SearchConsole $searchConsole ) {}

	public function report(): array {
		$report = get_option( self::REPORT, array() );
		return is_array( $report ) ? wp_parse_args( $report, array( 'generated' => '', 'items' => array(), 'inspections' => array() ) ) : array( 'generated' => '', 'items' => array(), 'inspections' => array() );
	}

	public function scan(): array {
		$existing = $this->report();
		$excluded = array_map( 'sanitize_key', (array) ( $this->sitemapControls->all()['excluded_post_types'] ?? array() ) );
		$posts    = get_posts( array(
			'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
			'post_status'    => 'publish',
			'posts_per_page' => 300,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		) );
		$items = array();
		foreach ( $posts as $post ) {
			$url       = get_permalink( $post );
			$url       = is_string( $url ) ? $url : '';
			$robots    = $this->meta->get( $post->ID, 'robots', 'index,follow,max-image-preview:large' );
			$canonical = $this->meta->get( $post->ID, 'canonical', $url );
			$noindex   = str_contains( strtolower( $robots ), 'noindex' );
			$self      = $url !== '' && $this->sameUrl( $url, $canonical );
			$typeOn    = ! in_array( $post->post_type, $excluded, true );
			$sitemap   = $this->options->enabled( 'sitemap' ) && $typeOn && $this->indexability->postIsIndexable( $post->ID );
			$issues    = array();
			if ( $noindex ) { $issues[] = __( 'WWB robots metadata contains noindex.', 'wwb-seo-master' ); }
			if ( ! $self ) { $issues[] = __( 'The canonical points to another URL.', 'wwb-seo-master' ); }
			if ( ! $this->options->enabled( 'sitemap' ) ) { $issues[] = __( 'The XML sitemap module is disabled.', 'wwb-seo-master' ); }
			elseif ( ! $typeOn ) { $issues[] = __( 'This content type is excluded from the XML sitemap.', 'wwb-seo-master' ); }
			elseif ( ! $sitemap && ! $noindex && $self ) { $issues[] = __( 'The page is not eligible for the XML sitemap.', 'wwb-seo-master' ); }
			$items[] = array(
				'post_id'    => $post->ID,
				'title'      => get_the_title( $post ),
				'post_type'  => sanitize_key( $post->post_type ),
				'url'        => $url,
				'robots'     => sanitize_text_field( $robots ),
				'canonical'  => esc_url_raw( $canonical ),
				'local'      => $noindex || ! $self ? 'blocked' : 'indexable',
				'sitemap'    => $sitemap,
				'issues'     => $issues,
				'modified'   => get_post_modified_time( 'Y-m-d H:i:s', true, $post ),
			);
		}
		$report = array( 'generated' => current_time( 'mysql', true ), 'items' => $items, 'inspections' => $existing['inspections'] );
		update_option( self::REPORT, $report, false );
		return $report;
	}

	public function inspect( int $postId ): array|\WP_Error {
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post || $post->post_status !== 'publish' ) {
			return new \WP_Error( 'missing_post', __( 'The selected content is not published.', 'wwb-seo-master' ) );
		}
		$url = get_permalink( $post );
		if ( ! is_string( $url ) || $url === '' ) {
			return new \WP_Error( 'missing_url', __( 'The selected content has no public URL.', 'wwb-seo-master' ) );
		}
		$result = $this->searchConsole->inspect( $url );
		if ( is_wp_error( $result ) ) { return $result; }
		$result['checked'] = current_time( 'mysql', true );
		$report = $this->report();
		$report['inspections'][ $postId ] = $result;
		update_option( self::REPORT, $report, false );
		return $result;
	}

	public function connected(): bool {
		return $this->searchConsole->connected() && $this->searchConsole->property() !== '';
	}

	private function sameUrl( string $left, string $right ): bool {
		$normalize = static function ( string $url ): string {
			$parts = wp_parse_url( $url );
			if ( ! is_array( $parts ) || empty( $parts['host'] ) ) { return ''; }
			$path = '/' . ltrim( (string) ( $parts['path'] ?? '/' ), '/' );
			return strtolower( (string) ( $parts['scheme'] ?? 'https' ) ) . '://' . strtolower( (string) $parts['host'] ) . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' ) . ( $path === '/' ? '/' : untrailingslashit( $path ) ) . ( empty( $parts['query'] ) ? '' : '?' . $parts['query'] );
		};
		$a = $normalize( $left );
		$b = $normalize( $right );
		return $a !== '' && hash_equals( $a, $b );
	}
}
