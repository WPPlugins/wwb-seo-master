<?php
/** Explainable content-quality and relevance assessment. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;

final class ContentQuality {
	public const REPORT = 'wwb_seo_content_quality';

	public function __construct( private Meta $meta, private ContentDocument $documents, private KeywordMap $keywordMap ) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		return is_array( $value ) ? wp_parse_args( $value, array( 'generated' => '', 'items' => array(), 'summary' => $this->summary( array() ) ) ) : array( 'generated' => '', 'items' => array(), 'summary' => $this->summary( array() ) );
	}

	public function refresh(): array {
		$ids = get_posts( array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ), 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids', 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true, 'update_post_meta_cache' => true, 'update_post_term_cache' => false ) );
		$map = $this->keywordMap->refresh();
		$mapped = array();
		foreach ( $map['items'] ?? array() as $item ) { $mapped[ (int) ( $item['post_id'] ?? 0 ) ] = $item; }
		$items = array();
		foreach ( $ids as $postId ) {
			$post = get_post( (int) $postId );
			if ( $post instanceof \WP_Post ) { $items[] = $this->item( $post, $mapped[ $post->ID ] ?? array() ); }
		}
		usort( $items, static fn( $a, $b ) => ( $b['priority'] <=> $a['priority'] ) ?: ( $a['score'] <=> $b['score'] ) );
		$report = array( 'generated' => current_time( 'mysql', true ), 'items' => $items, 'summary' => $this->summary( $items ) );
		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function item( \WP_Post $post, array $map ): array {
		$document = $this->documents->fromPost( $post );
		$title = $this->meta->get( $post->ID, 'title', get_the_title( $post ) );
		$description = $this->meta->get( $post->ID, 'description' );
		$topic = trim( $this->meta->get( $post->ID, 'primary_topic', $this->meta->get( $post->ID, 'focus_keyword' ) ) );
		$intent = $this->meta->get( $post->ID, 'search_intent' );
		$topicWords = $this->meaningfulWords( $topic );
		$h1 = implode( ' ', array_column( $document['h1'], 'text' ) );
		$opening = implode( ' ', array_slice( $document['words'], 0, 160 ) );
		$checks = array(
			$this->check( 'plan', $topic !== '' && $intent !== '', 16, __( 'Topic and intent are confirmed', 'wwb-seo-master' ), __( 'Confirm one primary topic and the visitor intent in Keyword Map.', 'wwb-seo-master' ), __( 'A clear purpose makes every later recommendation more relevant.', 'wwb-seo-master' ) ),
			$this->check( 'title', $this->matches( $title, $topicWords ), 14, __( 'SEO title supports the topic', 'wwb-seo-master' ), __( 'Write a distinct, accurate title that makes the page topic clear.', 'wwb-seo-master' ), __( 'The title is a prominent clue for people and search systems.', 'wwb-seo-master' ) ),
			$this->check( 'h1', count( $document['h1'] ) === 1 && $this->matches( $h1, $topicWords ), 14, __( 'One relevant main heading', 'wwb-seo-master' ), __( 'Use one descriptive H1 that reflects the page’s main purpose.', 'wwb-seo-master' ), __( 'The main heading confirms what the visible page is about.', 'wwb-seo-master' ) ),
			$this->check( 'opening', $this->matches( $opening, $topicWords ), 12, __( 'Opening establishes relevance', 'wwb-seo-master' ), __( 'Answer the visitor’s need early and introduce the subject naturally.', 'wwb-seo-master' ), __( 'An early, direct answer helps readers confirm they reached the right page.', 'wwb-seo-master' ) ),
			$this->check( 'description', $description !== '', 10, __( 'Useful search description', 'wwb-seo-master' ), __( 'Add a concise, page-specific summary that helps people choose the result.', 'wwb-seo-master' ), __( 'Search engines may use it as a snippet, or choose a passage from the page.', 'wwb-seo-master' ) ),
			$this->check( 'links', $document['links']['internal'] > 0, 10, __( 'Helpful internal path', 'wwb-seo-master' ), __( 'Link to a genuinely related page and make the link text descriptive.', 'wwb-seo-master' ), __( 'Useful internal links support discovery, context and navigation.', 'wwb-seo-master' ) ),
			$this->check( 'incoming', (int) ( $map['incoming'] ?? 0 ) > 0, 10, __( 'Page is supported internally', 'wwb-seo-master' ), __( 'Add a relevant incoming link from another useful page.', 'wwb-seo-master' ), __( 'Important pages should not be isolated from the rest of the website.', 'wwb-seo-master' ) ),
			$this->check( 'overlap', (int) ( $map['conflicts'] ?? 0 ) === 0, 14, __( 'No confirmed topic overlap', 'wwb-seo-master' ), __( 'Review competing pages and differentiate, merge or redirect only after inspection.', 'wwb-seo-master' ), __( 'Several pages serving the same intent can make the preferred result unclear.', 'wwb-seo-master' ) ),
		);
		$earned = array_sum( array_map( static fn( $check ) => $check['passed'] ? $check['weight'] : 0, $checks ) );
		$possible = array_sum( array_column( $checks, 'weight' ) );
		$score = $possible > 0 ? (int) round( 100 * $earned / $possible ) : 0;
		$status = $score >= 80 ? 'strong' : ( $score >= 55 ? 'review' : 'priority' );
		$failed = count( array_filter( $checks, static fn( $check ) => ! $check['passed'] ) );
		$priority = min( 100, ( 100 - $score ) + ( $this->meta->get( $post->ID, 'cornerstone' ) === '1' ? 15 : 0 ) + min( 15, $failed * 2 ) );
		return array( 'post_id' => $post->ID, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'edit_url' => get_edit_post_link( $post, 'raw' ) ?: '', 'topic' => $topic, 'intent' => $intent, 'score' => $score, 'status' => $status, 'priority' => $priority, 'checks' => $checks, 'words' => count( $document['words'] ), 'updated' => get_the_modified_date( get_option( 'date_format' ), $post ) );
	}

	private function check( string $id, bool $passed, int $weight, string $label, string $action, string $reason ): array { return compact( 'id', 'passed', 'weight', 'label', 'action', 'reason' ); }

	private function meaningfulWords( string $value ): array {
		$value = $this->lower( wp_strip_all_tags( $value ) );
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $value, -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_filter( is_array( $words ) ? $words : array(), static fn( $word ) => function_exists( 'mb_strlen' ) ? mb_strlen( $word ) >= 3 : strlen( $word ) >= 3 ) );
	}

	private function matches( string $haystack, array $words ): bool {
		if ( $words === array() ) { return false; }
		$haystack = $this->lower( $haystack ); $found = 0;
		foreach ( $words as $word ) { if ( str_contains( $haystack, $word ) ) { $found++; } }
		return $found >= max( 1, (int) ceil( count( $words ) * 0.6 ) );
	}

	private function lower( string $value ): string { return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value ); }

	private function summary( array $items ): array {
		return array( 'pages' => count( $items ), 'strong' => count( array_filter( $items, static fn( $item ) => ( $item['status'] ?? '' ) === 'strong' ) ), 'review' => count( array_filter( $items, static fn( $item ) => ( $item['status'] ?? '' ) === 'review' ) ), 'priority' => count( array_filter( $items, static fn( $item ) => ( $item['status'] ?? '' ) === 'priority' ) ), 'average' => $items === array() ? 0 : (int) round( array_sum( array_column( $items, 'score' ) ) / count( $items ) ) );
	}
}
