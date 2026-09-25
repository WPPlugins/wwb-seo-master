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

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\SchemaBuilder;
use WildWebBuilder\SEOMaster\Core\SchemaDefaults;

final class TechnicalScanner {
	public const KEY = 'wwb_seo_technical_audit';

	public function __construct( private Meta $meta, private SchemaBuilder $schemaBuilder, private ?SchemaDefaults $schemaDefaults = null, private ?RenderedInspector $renderedInspector = null ) {
		$this->schemaDefaults ??= new SchemaDefaults( $schemaBuilder );
		$this->renderedInspector ??= new RenderedInspector();
	}

	public function reset(): void {
		update_option(
			self::KEY,
			array(
				'status'       => 'running',
				'processed'    => 0,
				'total'        => 0,
				'issues'       => array(),
				'linked'       => array(),
				'scanned'      => array(),
				'titles'       => array(),
				'descriptions' => array(),
				'schema_summary' => array( 'valid' => 0, 'incomplete' => 0, 'basic' => 0, 'custom' => 0 ),
				'rendered_summary' => array( 'inspected' => 0, 'failed' => 0, 'multiple_h1' => 0, 'hidden_h1' => 0, 'conflicts' => 0 ),
				'started'      => current_time( 'mysql' ),
			),
			false
		);
	}

	public function report(): array {
		$report = get_option( self::KEY, array() );
		return is_array( $report ) ? $report : array();
	}

	public function scanBatch( int $offset = 0, int $limit = 25 ): array {
		$state = $this->report();
		if ( ( $state['status'] ?? '' ) !== 'running' || $offset === 0 || ! isset( $state['scanned'] ) ) {
			$this->reset();
			$state  = $this->report();
			$offset = 0;}
		$types          = array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) );
		$query          = new \WP_Query(
			array(
				'post_type'              => $types,
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'posts_per_page'         => max( 5, min( 50, $limit ) ),
				'offset'                 => max( 0, $offset ),
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$state['total'] = (int) $query->found_posts;
		foreach ( $query->posts as $postId ) {
			$this->scanPost( (int) $postId, $state );
			++$state['processed'];}
		$next = $offset + count( $query->posts );
		$done = $next >= $state['total'] || $query->posts === array();
		if ( $done ) {
			$this->finalize( $state );
			$state['status']    = 'complete';
			$state['completed'] = current_time( 'mysql' );
			unset( $state['linked'], $state['scanned'], $state['titles'], $state['descriptions'] );}
		update_option( self::KEY, $state, false );
		return array(
			'processed' => $state['processed'],
			'total'     => $state['total'],
			'next'      => $next,
			'done'      => $done,
		);
	}

	private function scanPost( int $postId, array &$state ): void {
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post ) {
			return;}
		$state['scanned'][ (string) $postId ] = true;
		$url                                  = get_permalink( $postId );
		$title                                = $this->meta->get( $postId, 'title', get_the_title( $post ) );
		$description                          = $this->meta->get( $postId, 'description' );
		$titleLength                          = $this->length( $title );
		$descriptionLength                    = $this->length( $description );
		if ( $titleLength < 35 || $titleLength > 60 ) {
			$this->issue( $state, $postId, 'info', 'SEO title length review', sprintf( 'The effective SEO title is %d characters.', $titleLength ), 'This is optional guidance, not a writing error. Keep the title accurate and distinctive; roughly 35–60 characters often display well.', $url );}
		if ( $descriptionLength === 0 ) {
			$this->issue( $state, $postId, 'warning', 'Missing meta description', 'No custom meta description is set.', 'Add a concise, accurate summary when you want more control over the search snippet.', $url );
		} elseif ( $descriptionLength < 120 || $descriptionLength > 160 ) {
			$this->issue( $state, $postId, 'info', 'Meta description length review', sprintf( 'The meta description is %d characters.', $descriptionLength ), 'This is optional display guidance. Keep the description accurate; roughly 120–160 characters often fit common search snippets.', $url );}
		$this->duplicates( $state, 'titles', $this->lower( $title ), $postId, 'Duplicate SEO title', 'Write a unique title that distinguishes this page from similar content.', $url );
		if ( $description !== '' ) {
			$this->duplicates( $state, 'descriptions', $this->lower( $description ), $postId, 'Duplicate meta description', 'Write a unique description based on this page’s specific value.', $url );}
		$robots = $this->meta->get( $postId, 'robots' );
		if ( str_contains( $robots, 'noindex' ) ) {
			$this->issue( $state, $postId, 'warning', 'Published page is noindex', 'This published page asks search engines not to index it.', 'Keep noindex only when this page should intentionally stay out of search results.', $url );}
		$canonical = $this->meta->get( $postId, 'canonical' );
		if ( $canonical !== '' && strcasecmp( (string) wp_parse_url( $canonical, PHP_URL_HOST ), (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) !== 0 ) {
			$this->issue( $state, $postId, 'info', 'External canonical', 'The canonical points to a different website.', 'Confirm that the external page is intentionally the preferred version.', $url );}
		$customSchema = json_decode( $this->meta->get( $postId, 'schema_json' ), true );
		if ( is_array( $customSchema ) ) {
			++$state['schema_summary']['custom'];
		} else {
			$type         = $this->meta->get( $postId, 'schema_type', $this->schemaDefaults->typeForPost( $post ) );
			$schemaData   = $this->schemaBuilder->resolvedData( $postId, $type, $this->schemaBuilder->data( $postId ), $title );
			$schemaErrors = $this->schemaBuilder->validate( $type, $schemaData );
			if ( $type === 'WebPage' ) {
				++$state['schema_summary']['basic'];
			} elseif ( $schemaErrors === array() ) {
				++$state['schema_summary']['valid'];
			} else {
				++$state['schema_summary']['incomplete'];
			/* translators: 1: Schema type, 2: Human-readable missing-field messages. */
			$message = sprintf( __( '%1$s schema is incomplete: %2$s', 'wwb-seo-master' ), $type, implode( ' ', array_values( $schemaErrors ) ) );
				$this->issue( $state, $postId, 'warning', 'Incomplete guided schema', $message, 'Open WWB SEO Master on this page, find Guided schema, and complete the named fields. If this schema type does not describe the page, select a more appropriate type.', $url );
			}
		}
		$this->scanRendered( $postId, is_string( $url ) ? $url : '', $state );
		$html = apply_filters( 'wwb_seo_analysis_html', $post->post_content, $post );
		if ( ! class_exists( '\DOMDocument' ) ) {
			return;}
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$document->loadHTML( '<?xml encoding="utf-8" ?><body>' . (string) $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$missingAlt = 0;
		foreach ( $document->getElementsByTagName( 'img' ) as $image ) {
			if ( ! $image->hasAttribute( 'alt' ) || trim( $image->getAttribute( 'alt' ) ) === '' ) {
				++$missingAlt;}
		}
		if ( $missingAlt > 0 ) {
			$this->issue( $state, $postId, 'warning', 'Images missing alternative text', sprintf( '%d image(s) have no alt text.', $missingAlt ), 'Describe informative images briefly. Use an empty alt attribute only for decorative images.', $url );}
		foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
			$href = trim( $link->getAttribute( 'href' ) );
			if ( $href === '' || str_starts_with( $href, '#' ) || str_starts_with( $href, 'mailto:' ) || str_starts_with( $href, 'tel:' ) ) {
				continue;}
			$absolute = wp_make_link_relative( $href ) === $href ? home_url( '/' . ltrim( $href, '/' ) ) : $href;
			$host     = (string) wp_parse_url( $absolute, PHP_URL_HOST );
			if ( $host !== '' && strcasecmp( $host, (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) !== 0 ) {
				continue;}
			$path = (string) wp_parse_url( $absolute, PHP_URL_PATH );
			if ( $path === '' || $path === '/' || preg_match( '/\.(?:jpg|jpeg|png|gif|webp|svg|pdf|zip)$/i', $path ) ) {
				continue;}
			$target = url_to_postid( $absolute );
			if ( $target > 0 ) {
				$state['linked'][ (string) $target ] = true;
			} elseif ( ! str_contains( $path, '/category/' ) && ! str_contains( $path, '/tag/' ) ) {
				$this->issue( $state, $postId, 'info', 'Potential broken internal link', 'An internal link could not be matched to published content: ' . $absolute, 'Check the link in a browser. Update or remove it if it returns an error.', $url );}
		}
	}

	private function scanRendered( int $postId, string $url, array &$state ): void {
		if ( $url === '' ) { return; }
		$result = $this->renderedInspector->inspectUrl( $url );
		if ( is_wp_error( $result ) ) {
			++$state['rendered_summary']['failed'];
			$this->issue( $state, $postId, 'info', 'Rendered page could not be inspected', $result->get_error_message(), 'Open the page to confirm it is reachable, then run the scan again.', $url );
			return;
		}
		++$state['rendered_summary']['inspected'];
		if ( (int) ( $result['summary']['h1'] ?? 0 ) > 1 ) { ++$state['rendered_summary']['multiple_h1']; }
		if ( (int) ( $result['summary']['hidden_h1'] ?? 0 ) > 0 ) { ++$state['rendered_summary']['hidden_h1']; }
		foreach ( $result['issues'] as $renderedIssue ) {
			if ( in_array( (string) ( $renderedIssue['type'] ?? '' ), array( 'Rendered SEO title conflict', 'Multiple rendered canonicals', 'Multiple rendered robots directives', 'Invalid rendered JSON-LD' ), true ) ) { ++$state['rendered_summary']['conflicts']; }
			$this->issue(
				$state,
				$postId,
				(string) ( $renderedIssue['severity'] ?? 'info' ),
				(string) ( $renderedIssue['type'] ?? 'Rendered page finding' ),
				(string) ( $renderedIssue['message'] ?? '' ),
				(string) ( $renderedIssue['recommendation'] ?? '' ),
				$url
			);
		}
	}

	private function duplicates( array &$state, string $bucket, string $value, int $postId, string $type, string $recommendation, string $url ): void {
		if ( $value === '' ) {
			return;}
		$key = md5( $value );
		if ( isset( $state[ $bucket ][ $key ] ) ) {
			$first = (int) $state[ $bucket ][ $key ];
			$this->issue( $state, $first, 'warning', $type, 'Another published page uses the same value.', $recommendation, get_permalink( $first ) );
			$this->issue( $state, $postId, 'warning', $type, 'Another published page uses the same value.', $recommendation, $url );
			return;
		}
		$state[ $bucket ][ $key ] = $postId;
	}

	private function finalize( array &$state ): void {
		$front = (int) get_option( 'page_on_front', 0 );
		foreach ( array_keys( is_array( $state['scanned'] ?? null ) ? $state['scanned'] : array() ) as $postId ) {
			$postId = (int) $postId;
			if ( $postId === $front || isset( $state['linked'][ (string) $postId ] ) ) {
				continue;}
			$this->issue( $state, $postId, 'info', 'No contextual inbound link found', 'No link to this page was found inside other scanned post content.', 'Add a relevant contextual link from an established page when it helps readers. Menus and external links are not counted.', get_permalink( $postId ) );
		}
		$counts = array(
			'error'   => 0,
			'warning' => 0,
			'info'    => 0,
		);
		foreach ( $state['issues'] as $issue ) {
			$severity            = $issue['severity'] ?? 'info';
			$counts[ $severity ] = ( $counts[ $severity ] ?? 0 ) + 1;}
		$state['counts'] = $counts;
	}

	private function issue( array &$state, int $postId, string $severity, string $type, string $message, string $recommendation, string $url ): void {
		$key = md5( $postId . '|' . $type . '|' . $message );
		if ( isset( $state['issues'][ $key ] ) || count( $state['issues'] ) >= 2000 ) {
			return;}
		$state['issues'][ $key ] = compact( 'postId', 'severity', 'type', 'message', 'recommendation', 'url' );
	}

	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );}
	private function lower( string $value ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );}
}
