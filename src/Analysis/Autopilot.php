<?php
/** Review-first SEO Autopilot. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\SEORevisions;

final class Autopilot {
	public const REPORT = 'wwb_seo_autopilot_report';
	public const STATE  = 'wwb_seo_autopilot_state';
	public const BUILD  = 'wwb_seo_autopilot_build';
	public const HOOK   = 'wwb_seo_autopilot_batch';
	public const BATCH_SIZE = 50;
	private const FIELDS = array( 'focus_keyword', 'title', 'description', 'og_title', 'og_description', 'og_image', 'schema_type' );

	public function __construct( private Meta $meta, private Analyzer $analyzer, private SmartFinisher $finisher, private SEORevisions $revisions ) {}

	public function report(): array {
		$data = get_option( self::REPORT, array() );
		return is_array( $data ) ? wp_parse_args( $data, array( 'generated' => '', 'items' => array() ) ) : array( 'generated' => '', 'items' => array() );
	}

	public function state(): array {
		$data = get_option( self::STATE, array() );
		return is_array( $data ) ? wp_parse_args( $data, array( 'status' => 'idle', 'processed' => 0, 'total' => 0, 'page' => 1, 'started' => '', 'updated' => '', 'run_id' => '' ) ) : array( 'status' => 'idle', 'processed' => 0, 'total' => 0, 'page' => 1, 'started' => '', 'updated' => '', 'run_id' => '' );
	}

	public function start(): array {
		wp_clear_scheduled_hook( self::HOOK );
		$state = array(
			'status'    => 'running',
			'processed' => 0,
			'total'     => $this->countPublished(),
			'page'      => 1,
			'started'   => current_time( 'mysql', true ),
			'updated'   => current_time( 'mysql', true ),
			'run_id'    => wp_generate_uuid4(),
		);
		update_option( self::STATE, $state, false );
		update_option( self::BUILD, array(), false );
		$this->schedule();
		return $state;
	}

	public function pause(): array {
		$state = $this->state();
		if ( $state['status'] === 'running' ) { $state['status'] = 'paused'; $state['updated'] = current_time( 'mysql', true ); update_option( self::STATE, $state, false ); }
		wp_clear_scheduled_hook( self::HOOK );
		return $state;
	}

	public function resume(): array {
		$state = $this->state();
		if ( in_array( $state['status'], array( 'paused', 'stopped' ), true ) && $state['processed'] < $state['total'] ) { $state['status'] = 'running'; $state['updated'] = current_time( 'mysql', true ); update_option( self::STATE, $state, false ); $this->schedule(); }
		return $state;
	}

	public function stop(): array {
		$state = $this->state();
		$state['status'] = 'stopped';
		$state['updated'] = current_time( 'mysql', true );
		update_option( self::STATE, $state, false );
		delete_option( self::BUILD );
		wp_clear_scheduled_hook( self::HOOK );
		return $state;
	}

	public function processBatch(): array {
		$state = $this->state();
		if ( $state['status'] !== 'running' || get_transient( 'wwb_seo_autopilot_lock' ) ) { return $state; }
		set_transient( 'wwb_seo_autopilot_lock', '1', 2 * MINUTE_IN_SECONDS );
		$query = new \WP_Query(
			array(
				'post_type'              => $this->postTypes(),
				'post_status'            => 'publish',
				'posts_per_page'         => self::BATCH_SIZE,
				'paged'                  => max( 1, (int) $state['page'] ),
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$build = get_option( self::BUILD, array() );
		$build = is_array( $build ) ? $build : array();
		foreach ( $query->posts as $post ) {
			$item = $this->proposal( $post );
			if ( $item !== null ) { $build[ (string) $post->ID ] = $item; }
		}
		$processed = count( $query->posts );
		$state['processed'] = min( (int) $state['total'], (int) $state['processed'] + $processed );
		$state['page']      = (int) $state['page'] + 1;
		$state['updated']   = current_time( 'mysql', true );
		update_option( self::BUILD, $build, false );
		if ( $processed < self::BATCH_SIZE || $state['processed'] >= $state['total'] ) {
			$items = array_values( $build );
			usort( $items, static fn( $a, $b ) => $b['priority'] <=> $a['priority'] );
			update_option( self::REPORT, array( 'generated' => current_time( 'mysql', true ), 'items' => $items ), false );
			delete_option( self::BUILD );
			$state['processed'] = (int) $state['total'];
			$state['status']    = 'complete';
		} else {
			$this->schedule();
		}
		update_option( self::STATE, $state, false );
		delete_transient( 'wwb_seo_autopilot_lock' );
		return $state;
	}

	public function scan( int $limit = 100 ): array {
		$posts = get_posts( array( 'post_type' => $this->postTypes(), 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 250, $limit ) ), 'orderby' => 'modified', 'order' => 'DESC' ) );
		$items = array();
		foreach ( $posts as $post ) {
			$item = $this->proposal( $post );
			if ( $item !== null ) { $items[] = $item; }
		}
		usort( $items, static fn( $a, $b ) => $b['priority'] <=> $a['priority'] );
		$report = array( 'generated' => current_time( 'mysql', true ), 'items' => $items );
		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function countPublished(): int {
		$query = new \WP_Query( array( 'post_type' => $this->postTypes(), 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false ) );
		return (int) $query->found_posts;
	}

	private function postTypes(): array {
		return array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) );
	}

	private function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) { wp_schedule_single_event( time() + 2, self::HOOK ); }
	}

	public function apply( string $taskId, array $requestedFields ): bool|\WP_Error {
		$item = $this->find( $taskId );
		if ( $item === null ) { return new \WP_Error( 'not_found', __( 'This Autopilot recommendation is no longer available. Refresh the queue.', 'wwb-seo-master' ) ); }
		$postId = (int) $item['post_id'];
		if ( ! current_user_can( 'edit_post', $postId ) ) { return new \WP_Error( 'forbidden', __( 'You cannot edit this content.', 'wwb-seo-master' ) ); }
		$requestedFields = array_values( array_intersect( array_map( static fn( $field ) => sanitize_key( (string) $field ), array_filter( $requestedFields, 'is_scalar' ) ), self::FIELDS ) );
		$before = $this->revisions->snapshot( $postId );
		foreach ( $requestedFields as $field ) {
			if ( isset( $item['changes'][ $field ] ) ) { $this->meta->set( $postId, $field, $item['changes'][ $field ]['after'] ); }
		}
		$after = $this->revisions->snapshot( $postId );
		if ( $before === $after ) { return new \WP_Error( 'no_change', __( 'No selected values needed changing.', 'wwb-seo-master' ) ); }
		$this->revisions->record( $postId, $before, $after, 'autopilot', __( 'Approved in SEO Autopilot.', 'wwb-seo-master' ) );
		$this->analyzer->invalidate( $postId );
		$this->mark( $taskId, 'applied' );
		return true;
	}

	public function dismiss( string $taskId ): bool {
		return $this->mark( $taskId, 'dismissed' );
	}

	private function proposal( \WP_Post $post ): ?array {
		$recommendation = $this->finisher->recommendation( $post );
		$package = $recommendation['packages']['recommended'] ?? array();
		$changes = array();
		foreach ( self::FIELDS as $field ) {
			$current = $this->meta->get( $post->ID, $field );
			$after   = isset( $package[ $field ] ) ? (string) $package[ $field ] : '';
			if ( $after === '' || $current === $after ) { continue; }
			// Autopilot fills clear gaps only. Existing editorial choices are never queued for replacement.
			if ( $current !== '' ) { continue; }
			$changes[ $field ] = array( 'before' => $current, 'after' => $after );
		}
		if ( $changes === array() ) { return null; }
		$score = (int) $recommendation['score'];
		$priority = min( 100, max( 1, ( 100 - $score ) + count( $changes ) * 4 + ( $this->meta->get( $post->ID, 'cornerstone' ) === '1' ? 10 : 0 ) ) );
		return array(
			'id'              => hash( 'sha256', $post->ID . '|' . $post->post_modified_gmt . '|' . implode( ',', array_keys( $changes ) ) ),
			'post_id'         => $post->ID,
			'title'           => get_the_title( $post ),
			'edit_url'        => get_edit_post_link( $post, 'raw' ) ?: '',
			'priority'        => $priority,
			'current_score'   => $score,
			'predicted_score' => (int) $recommendation['predicted_score'],
			'confidence'      => (string) $recommendation['confidence'],
			'changes'         => $changes,
			'status'          => 'open',
		);
	}

	private function find( string $taskId ): ?array {
		foreach ( $this->report()['items'] as $item ) {
			if ( is_array( $item ) && hash_equals( (string) ( $item['id'] ?? '' ), $taskId ) ) { return $item; }
		}
		return null;
	}

	private function mark( string $taskId, string $status ): bool {
		$report = $this->report();
		$found  = false;
		foreach ( $report['items'] as &$item ) {
			if ( is_array( $item ) && hash_equals( (string) ( $item['id'] ?? '' ), $taskId ) ) { $item['status'] = $status; $found = true; break; }
		}
		unset( $item );
		if ( $found ) { update_option( self::REPORT, $report, false ); }
		return $found;
	}
}
