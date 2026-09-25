<?php
/** Keyword and search-intent planning map. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;

final class KeywordMap {
	public const REPORT = 'wwb_seo_keyword_map';
	public const INTENTS = array( 'informational', 'commercial', 'transactional', 'navigational' );
	public const ROLES = array( 'pillar', 'supporting', 'article', 'product', 'location', 'landing' );

	public function __construct( private Meta $meta ) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		return is_array( $value ) ? wp_parse_args( $value, array( 'generated' => '', 'items' => array(), 'clusters' => array() ) ) : array( 'generated' => '', 'items' => array(), 'clusters' => array() );
	}

	public function refresh(): array {
		$ids = get_posts( array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ), 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'update_post_meta_cache' => true, 'update_post_term_cache' => true ) );
		$items = array();
		foreach ( $ids as $postId ) {
			$post = get_post( (int) $postId );
			if ( ! $post instanceof \WP_Post ) { continue; }
			$items[] = $this->item( $post );
		}
		return $this->finalize( $items );
	}

	public function save( int $postId, string $topic, string $intent, string $role, string $cluster ): bool|\WP_Error {
		if ( get_post_status( $postId ) !== 'publish' || ! current_user_can( 'edit_post', $postId ) ) { return new \WP_Error( 'forbidden', __( 'This published content cannot be updated.', 'wwb-seo-master' ) ); }
		$intent = sanitize_key( $intent );
		$role = sanitize_key( $role );
		if ( ! in_array( $intent, self::INTENTS, true ) || ! in_array( $role, self::ROLES, true ) ) { return new \WP_Error( 'invalid', __( 'Choose a valid intent and content role.', 'wwb-seo-master' ) ); }
		$topic = sanitize_text_field( $topic );
		$cluster = sanitize_text_field( $cluster );
		if ( $topic === '' || $cluster === '' ) { return new \WP_Error( 'required', __( 'Primary topic and content cluster are required.', 'wwb-seo-master' ) ); }
		$this->meta->set( $postId, 'primary_topic', $topic );
		$this->meta->set( $postId, 'search_intent', $intent );
		$this->meta->set( $postId, 'content_role', $role );
		$this->meta->set( $postId, 'content_cluster', $cluster );
		$report = $this->report();
		$found  = false;
		$post   = get_post( $postId );
		foreach ( $report['items'] as $index => $item ) {
			if ( (int) ( $item['post_id'] ?? 0 ) === $postId && $post instanceof \WP_Post ) { $report['items'][ $index ] = $this->item( $post ); $found = true; break; }
		}
		$found ? $this->finalize( $report['items'] ) : $this->refresh();
		return true;
	}

	private function finalize( array $items ): array {
		$topics = array(); $clusters = array();
		foreach ( $items as $index => $item ) { $topics[ $this->normalize( $item['topic'] ) ][] = $index; $clusters[ $this->normalize( $item['cluster'] ) ][] = $index; }
		foreach ( $items as $index => &$item ) {
			$conflicts = array_values( array_filter( $topics[ $this->normalize( $item['topic'] ) ] ?? array(), static fn( $other ) => $other !== $index ) );
			$members = $clusters[ $this->normalize( $item['cluster'] ) ] ?? array();
			$hasPillar = count( array_filter( $members, static fn( $member ) => ( $items[ $member ]['role'] ?? '' ) === 'pillar' ) ) > 0;
			$item['conflicts'] = count( $conflicts );
			$item['status'] = $conflicts !== array() ? 'conflict' : ( count( $members ) > 1 && ! $hasPillar ? 'missing-pillar' : 'good' );
			$item['opportunity'] = min( 100, ( $item['conflicts'] * 22 ) + ( $item['incoming'] === 0 ? 18 : 0 ) + ( $item['approved'] ? 0 : 12 ) + ( $item['status'] === 'missing-pillar' ? 18 : 0 ) + 20 );
		}
		unset( $item );
		$summary = array();
		foreach ( $clusters as $key => $members ) { $summary[] = array( 'name' => $items[ $members[0] ]['cluster'] ?? $key, 'pages' => count( $members ), 'has_pillar' => count( array_filter( $members, static fn( $member ) => ( $items[ $member ]['role'] ?? '' ) === 'pillar' ) ) > 0 ); }
		$report = array( 'generated' => current_time( 'mysql', true ), 'items' => $items, 'clusters' => $summary );
		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function item( \WP_Post $post ): array {
		$savedTopic = $this->meta->get( $post->ID, 'primary_topic' );
		$focus = $this->meta->get( $post->ID, 'focus_keyword' );
		$topic = $savedTopic !== '' ? $savedTopic : ( $focus !== '' ? $focus : $this->suggestTopic( get_the_title( $post ) ) );
		$savedIntent = $this->meta->get( $post->ID, 'search_intent' );
		$savedRole = $this->meta->get( $post->ID, 'content_role' );
		$savedCluster = $this->meta->get( $post->ID, 'content_cluster' );
		$intent = in_array( $savedIntent, self::INTENTS, true ) ? $savedIntent : $this->suggestIntent( $topic . ' ' . get_the_title( $post ) );
		$role = in_array( $savedRole, self::ROLES, true ) ? $savedRole : $this->suggestRole( $post );
		$cluster = $savedCluster !== '' ? $savedCluster : $this->suggestCluster( $post, $topic );
		return array( 'post_id' => $post->ID, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'edit_url' => get_edit_post_link( $post, 'raw' ) ?: '', 'topic' => $topic, 'intent' => $intent, 'role' => $role, 'cluster' => $cluster, 'incoming' => max( 0, (int) get_post_meta( $post->ID, ContentPortfolio::INCOMING_KEY, true ) ), 'approved' => $savedTopic !== '' && $savedIntent !== '' && $savedRole !== '' && $savedCluster !== '', 'conflicts' => 0, 'status' => 'good', 'opportunity' => 0 );
	}

	private function suggestIntent( string $value ): string {
		$value = $this->normalize( $value );
		if ( preg_match( '/\b(buy|order|book|download|subscribe|kjøp|bestill|pris|shop)\b/u', $value ) ) { return 'transactional'; }
		if ( preg_match( '/\b(best|review|compare|comparison|versus|vs|anmeldelse|sammenlign|beste)\b/u', $value ) ) { return 'commercial'; }
		if ( preg_match( '/\b(login|contact|about|support|kontakt|om oss|logg inn)\b/u', $value ) ) { return 'navigational'; }
		return 'informational';
	}

	private function suggestRole( \WP_Post $post ): string {
		if ( $this->meta->get( $post->ID, 'cornerstone' ) === '1' ) { return 'pillar'; }
		if ( $post->post_type === 'post' ) { return 'article'; }
		if ( $post->post_type === 'product' ) { return 'product'; }
		if ( preg_match( '/\b(oslo|bergen|trondheim|stavanger|tønsberg|sandefjord|location|lokasjon)\b/ui', get_the_title( $post ) ) ) { return 'location'; }
		return 'supporting';
	}

	private function suggestCluster( \WP_Post $post, string $topic ): string {
		$terms = wp_get_post_terms( $post->ID, get_object_taxonomies( $post->post_type ), array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $terms ) && $terms !== array() ) { return sanitize_text_field( (string) $terms[0] ); }
		$words = preg_split( '/\s+/u', trim( $topic ) );
		return implode( ' ', array_slice( is_array( $words ) ? $words : array(), 0, 2 ) );
	}

	private function suggestTopic( string $title ): string {
		$title = trim( (string) preg_replace( '/\s*[|–—-]\s*[^|–—-]+$/u', '', wp_strip_all_tags( $title ) ) );
		$words = preg_split( '/\s+/u', $title );
		return implode( ' ', array_slice( is_array( $words ) ? $words : array(), 0, 7 ) );
	}

	private function normalize( string $value ): string {
		$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );
		return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value ) );
	}
}
