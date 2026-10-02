<?php
/** SEO Impact Lab evidence and decision engine. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\SearchConsole;
use WildWebBuilder\SEOMaster\Core\SEORevisions;

final class ImpactLab {
	public const OPTION = 'wwb_seo_impact_lab';
	private const LIMIT = 100;

	public function __construct( private SearchConsole $searchConsole, private SEORevisions $revisions, private Meta $meta, private SmartFinisher $finisher ) {}

	public function connected(): bool {
		return $this->searchConsole->connected() && $this->searchConsole->property() !== '';
	}

	public function experiments(): array {
		$value = get_option( self::OPTION, array() );
		if ( ! is_array( $value ) ) {
			return array();
		}
		$items = array_values( array_filter( $value, static fn( $item ) => is_array( $item ) && ! empty( $item['id'] ) && ! empty( $item['post_id'] ) ) );
		usort( $items, static fn( $a, $b ) => strcmp( (string) ( $b['created'] ?? '' ), (string) ( $a['created'] ?? '' ) ) );
		return $items;
	}

	public function create( int $postId, string $goal, string $hypothesis, int $window ): string|\WP_Error {
		if ( ! current_user_can( 'edit_post', $postId ) || get_post_status( $postId ) !== 'publish' ) {
			return new \WP_Error( 'forbidden', __( 'Choose published content that you can edit.', 'wwb-seo-master' ) );
		}
		$goals = array( 'ctr', 'clicks', 'impressions', 'position' );
		if ( ! in_array( $goal, $goals, true ) ) {
			return new \WP_Error( 'invalid_goal', __( 'Choose a valid outcome for this test.', 'wwb-seo-master' ) );
		}
		$hypothesis = sanitize_textarea_field( $hypothesis );
		if ( $hypothesis === '' ) {
			return new \WP_Error( 'missing_hypothesis', __( 'Describe what you expect the change to improve.', 'wwb-seo-master' ) );
		}
		$window = in_array( $window, array( 7, 14, 28 ), true ) ? $window : 28;
		$id     = wp_generate_uuid4();
		$url    = get_permalink( $postId );
		$items  = $this->experiments();
		array_unshift( $items, array(
			'id'              => $id,
			'post_id'         => $postId,
			'title'           => get_the_title( $postId ),
			'url'             => is_string( $url ) ? esc_url_raw( $url ) : '',
			'goal'            => $goal,
			'hypothesis'      => $hypothesis,
			'window'          => $window,
			'created'         => current_time( 'mysql', true ),
			'created_by'      => get_current_user_id(),
			'status'          => 'awaiting_change',
			'decision'        => '',
			'decision_note'   => '',
			'decided'         => '',
			'revision_id'     => '',
			'change_created'  => '',
			'fields'          => array(),
			'before_snapshot' => $this->revisions->snapshot( $postId ),
			'content_before'  => $this->contentSnapshot( $postId ),
			'content_after'   => array(),
			'after_snapshot'  => array(),
			'before'          => array(),
			'after'           => array(),
			'result'          => array(),
		) );
		$this->save( $items );
		return $id;
	}

	/** Build a reviewed, local metadata proposal without changing the page. */
	public function recommend( int $postId, string $goal, int $window ): string|\WP_Error {
		if ( ! current_user_can( 'edit_post', $postId ) || get_post_status( $postId ) !== 'publish' ) {
			return new \WP_Error( 'forbidden', __( 'Choose published content that you can edit.', 'wwb-seo-master' ) );
		}
		$post = get_post( $postId );
		if ( ! $post ) {
			return new \WP_Error( 'missing_post', __( 'The selected content could not be found.', 'wwb-seo-master' ) );
		}
		$report  = $this->finisher->recommendation( $post );
		$package = is_array( $report['packages']['recommended'] ?? null ) ? $report['packages']['recommended'] : array();
		$before  = $this->revisions->snapshot( $postId );
		$changes = array();
		foreach ( array( 'title', 'description', 'og_title', 'og_description' ) as $field ) {
			$after = sanitize_text_field( (string) ( $package[ $field ] ?? '' ) );
			$current = (string) ( $before[ $field ] ?? '' );
			if ( $this->isSafeImprovement( $field, $current, $after ) ) {
				$changes[ $field ] = array( 'before' => (string) ( $before[ $field ] ?? '' ), 'after' => $after );
			}
		}
		if ( $changes === array() ) {
			return new \WP_Error( 'no_safe_change', __( 'WWB did not find a safe metadata improvement to propose for this page.', 'wwb-seo-master' ) );
		}
		$goal   = in_array( $goal, array( 'ctr', 'clicks', 'impressions', 'position' ), true ) ? $goal : 'ctr';
		$window = in_array( $window, array( 7, 14, 28 ), true ) ? $window : 28;
		$id     = wp_generate_uuid4();
		$url    = get_permalink( $postId );
		$items  = $this->experiments();
		array_unshift( $items, array(
			'id' => $id, 'post_id' => $postId, 'title' => get_the_title( $postId ), 'url' => is_string( $url ) ? esc_url_raw( $url ) : '',
			'goal' => $goal, 'hypothesis' => $this->proposalHypothesis( array_keys( $changes ), $goal ), 'window' => $window,
			'created' => current_time( 'mysql', true ), 'created_by' => get_current_user_id(), 'status' => 'proposal', 'decision' => '', 'decision_note' => '', 'decided' => '',
			'revision_id' => '', 'change_created' => '', 'fields' => array(), 'before_snapshot' => $before, 'after_snapshot' => array(),
			'content_before' => $this->contentSnapshot( $postId ), 'content_after' => array(), 'before' => array(), 'after' => array(), 'result' => array(),
			'proposal' => $changes, 'analysis' => array( 'score' => absint( $report['score'] ?? 0 ), 'predicted_score' => max( absint( $report['score'] ?? 0 ), absint( $report['predicted_score'] ?? 0 ) ), 'confidence' => sanitize_key( (string) ( $report['confidence'] ?? 'low' ) ), 'proposal_kind' => absint( $report['score'] ?? 0 ) >= 90 ? 'experiment' : 'improvement', 'reasons' => array_map( 'sanitize_text_field', (array) ( $report['reasons'] ?? array() ) ) ),
		) );
		$this->save( $items );
		return $id;
	}

	/** Apply only explicitly approved proposal fields and immediately start measurement. */
	public function applyProposal( string $id, array $requestedFields ): bool|\WP_Error {
		$items = $this->experiments();
		foreach ( $items as &$item ) {
			if ( ! hash_equals( (string) $item['id'], $id ) ) { continue; }
			$postId = absint( $item['post_id'] );
			if ( ! current_user_can( 'edit_post', $postId ) ) { return new \WP_Error( 'forbidden', __( 'You cannot edit this content.', 'wwb-seo-master' ) ); }
			$proposal = is_array( $item['proposal'] ?? null ) ? $item['proposal'] : array();
			$fields   = array_values( array_intersect( array_map( 'sanitize_key', $requestedFields ), array_keys( $proposal ) ) );
			$fields   = array_values( array_filter( $fields, fn( $field ) => $this->isSafeImprovement( $field, (string) ( $proposal[ $field ]['before'] ?? '' ), (string) ( $proposal[ $field ]['after'] ?? '' ) ) ) );
			if ( $fields === array() ) { return new \WP_Error( 'no_fields', __( 'Choose at least one proposed field to apply.', 'wwb-seo-master' ) ); }
			$before = $this->revisions->snapshot( $postId );
			foreach ( $fields as $field ) { $this->meta->set( $postId, $field, (string) $proposal[ $field ]['after'] ); }
			$after = $this->revisions->snapshot( $postId );
			$this->revisions->record( $postId, $before, $after, 'autopilot', __( 'Approved SEO Impact Lab recommendation.', 'wwb-seo-master' ) );
			$history = $this->revisions->history( $postId );
			$item['revision_id'] = (string) ( $history[0]['id'] ?? '' ); $item['change_created'] = current_time( 'mysql', true ); $item['fields'] = $fields;
			$item['before_snapshot'] = $before; $item['after_snapshot'] = $after; $item['status'] = 'measuring'; $item['applied'] = current_time( 'mysql', true );
			unset( $item['proposal'] );
			$this->save( $items );
			return true;
		}
		unset( $item );
		return new \WP_Error( 'missing_experiment', __( 'The selected Impact Lab test no longer exists.', 'wwb-seo-master' ) );
	}

	public function refresh(): array {
		$items = $this->experiments();
		foreach ( $items as &$item ) {
			$item = $this->refreshItem( $item );
		}
		unset( $item );
		$this->save( $items );
		return $items;
	}

	public function decide( string $id, string $decision, string $note ): bool {
		$allowed = array( 'keep', 'revise', 'wait' );
		if ( ! in_array( $decision, $allowed, true ) ) {
			return false;
		}
		$items = $this->experiments();
		$found = false;
		foreach ( $items as &$item ) {
			if ( ! hash_equals( (string) $item['id'], $id ) ) {
				continue;
			}
			$item['decision']      = $decision;
			$item['decision_note'] = sanitize_textarea_field( $note );
			$item['decided']       = current_time( 'mysql', true );
			$item['decided_by']    = get_current_user_id();
			$item['status']        = $decision === 'wait' ? (string) $item['status'] : 'decided';
			$found                 = true;
			break;
		}
		unset( $item );
		if ( $found ) {
			$this->save( $items );
		}
		return $found;
	}

	/** Remove only the selected experiment. This never changes post content or SEO fields. */
	public function discard( string $id ): bool|\WP_Error {
		$items = $this->experiments();
		foreach ( $items as $index => $item ) {
			if ( ! hash_equals( (string) $item['id'], $id ) ) {
				continue;
			}
			if ( ! current_user_can( 'edit_post', absint( $item['post_id'] ) ) ) {
				return new \WP_Error( 'forbidden', __( 'You cannot edit this content.', 'wwb-seo-master' ) );
			}
			unset( $items[ $index ] );
			$this->save( $items );
			return true;
		}
		return new \WP_Error( 'missing_experiment', __( 'The selected Impact Lab test no longer exists.', 'wwb-seo-master' ) );
	}

	public function rollback( string $id ): bool|\WP_Error {
		$items = $this->experiments();
		foreach ( $items as &$item ) {
			if ( ! hash_equals( (string) $item['id'], $id ) ) {
				continue;
			}
			$postId = absint( $item['post_id'] );
			if ( ! current_user_can( 'edit_post', $postId ) ) {
				return new \WP_Error( 'forbidden', __( 'You cannot edit this content.', 'wwb-seo-master' ) );
			}
			$baseline = is_array( $item['before_snapshot'] ?? null ) ? $item['before_snapshot'] : array();
			if ( $baseline === array() || ! $this->rollbackAvailable( $item ) ) {
				return new \WP_Error( 'missing_baseline', __( 'The saved baseline is unavailable, so WWB cannot restore it safely.', 'wwb-seo-master' ) );
			}
			$current = $this->revisions->snapshot( $postId );
			foreach ( Meta::FIELDS as $field ) {
				$this->meta->set( $postId, $field, (string) ( $baseline[ $field ] ?? '' ) );
			}
			$restored = $this->revisions->snapshot( $postId );
			$this->revisions->record( $postId, $current, $restored, 'restore', __( 'Restored from SEO Impact Lab.', 'wwb-seo-master' ) );
			$item['decision']    = 'rollback';
			$item['decided']     = current_time( 'mysql', true );
			$item['decided_by']  = get_current_user_id();
			$item['status']      = 'decided';
			$item['rolled_back'] = current_time( 'mysql', true );
			$this->save( $items );
			return true;
		}
		unset( $item );
		return new \WP_Error( 'missing_experiment', __( 'The selected Impact Lab test no longer exists.', 'wwb-seo-master' ) );
	}

	/** Whether this experiment contains a restorable WWB SEO-field change. */
	public function rollbackAvailable( array $item ): bool {
		$fields = array_intersect( (array) ( $item['fields'] ?? array() ), Meta::FIELDS );
		return $fields !== array() && ! empty( $item['before_snapshot'] ) && ! empty( $item['after_snapshot'] );
	}

	public function memory(): array {
		$memory = array();
		foreach ( $this->experiments() as $item ) {
			if ( ( $item['status'] ?? '' ) !== 'decided' || empty( $item['result']['verdict'] ) ) {
				continue;
			}
			$key = sanitize_key( (string) ( $item['goal'] ?? '' ) );
			if ( ! isset( $memory[ $key ] ) ) {
				$memory[ $key ] = array( 'tests' => 0, 'positive' => 0, 'negative' => 0, 'uncertain' => 0, 'fields' => array() );
			}
			++$memory[ $key ]['tests'];
			$verdict = (string) $item['result']['verdict'];
			if ( isset( $memory[ $key ][ $verdict ] ) ) {
				++$memory[ $key ][ $verdict ];
			}
			foreach ( (array) ( $item['fields'] ?? array() ) as $field ) {
				$field = sanitize_key( (string) $field );
				$memory[ $key ]['fields'][ $field ] = 1 + (int) ( $memory[ $key ]['fields'][ $field ] ?? 0 );
			}
		}
		return $memory;
	}

	private function refreshItem( array $item ): array {
		if ( in_array( (string) ( $item['status'] ?? '' ), array( 'decided', 'proposal' ), true ) ) {
			return $item;
		}
		if ( empty( $item['revision_id'] ) ) {
			$item = $this->attachChange( $item );
		}
		if ( empty( $item['revision_id'] ) ) {
			$item['status'] = 'awaiting_change';
			return $item;
		}
		$changed = strtotime( (string) $item['change_created'] . ' UTC' );
		$window  = absint( $item['window'] ?? 28 );
		if ( ! $changed || ( time() - $changed ) < ( ( $window + 3 ) * DAY_IN_SECONDS ) ) {
			$item['status'] = 'measuring';
			return $item;
		}
		if ( ! $this->connected() || empty( $item['url'] ) ) {
			$item['status'] = 'needs_connection';
			return $item;
		}
		$before = $this->searchConsole->pageMetrics( (string) $item['url'], gmdate( 'Y-m-d', $changed - ( $window * DAY_IN_SECONDS ) ), gmdate( 'Y-m-d', $changed - DAY_IN_SECONDS ) );
		$after  = $this->searchConsole->pageMetrics( (string) $item['url'], gmdate( 'Y-m-d', $changed + DAY_IN_SECONDS ), gmdate( 'Y-m-d', $changed + ( $window * DAY_IN_SECONDS ) ) );
		if ( is_wp_error( $before ) || is_wp_error( $after ) ) {
			$item['status'] = 'unavailable';
			return $item;
		}
		$item['before'] = $before;
		$item['after']  = $after;
		$item['result'] = $this->evaluate( (string) $item['goal'], $before, $after );
		$item['status'] = 'ready';
		return $item;
	}

	private function proposalHypothesis( array $fields, string $goal ): string {
		$fieldNames = implode( ' and ', array_map( static fn( $field ) => str_replace( '_', ' ', $field ), $fields ) );
		$goalNames  = array( 'ctr' => 'click-through rate', 'clicks' => 'organic clicks', 'impressions' => 'search visibility', 'position' => 'average position' );
		return sanitize_text_field( sprintf( 'Improving %s may improve %s while keeping the page accurate.', $fieldNames, $goalNames[ $goal ] ?? 'organic performance' ) );
	}

	private function isSafeImprovement( string $field, string $current, string $proposed ): bool {
		$current  = trim( $current );
		$proposed = trim( $proposed );
		if ( $proposed === '' || $proposed === $current ) { return false; }
		if ( in_array( $field, array( 'og_title', 'og_description' ), true ) ) { return $current === ''; }
		$currentLength  = function_exists( 'mb_strlen' ) ? mb_strlen( $current ) : strlen( $current );
		$proposedLength = function_exists( 'mb_strlen' ) ? mb_strlen( $proposed ) : strlen( $proposed );
		if ( $field === 'title' ) {
			$currentGood  = $currentLength >= 35 && $currentLength <= 60;
			$proposedGood = $proposedLength >= 35 && $proposedLength <= 60;
			return $proposedGood && ( ! $currentGood || $this->meaningfullyDifferent( $current, $proposed ) );
		}
		if ( $field === 'description' ) {
			$currentGood  = $currentLength >= 120 && $currentLength <= 160;
			$proposedGood = $proposedLength >= 120 && $proposedLength <= 160;
			return $proposedGood && ( ! $currentGood || $this->meaningfullyDifferent( $current, $proposed ) );
		}
		return false;
	}

	private function meaningfullyDifferent( string $current, string $proposed ): bool {
		$normalize = static function ( string $value ): string {
			$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );
			return trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value ) ?? $value );
		};
		$currentWords  = array_values( array_filter( preg_split( '/\s+/u', $normalize( $current ) ) ?: array() ) );
		$proposedWords = array_values( array_filter( preg_split( '/\s+/u', $normalize( $proposed ) ) ?: array() ) );
		if ( $currentWords === array() || $proposedWords === array() ) { return true; }
		$shared = array_intersect( array_unique( $currentWords ), array_unique( $proposedWords ) );
		$total  = max( count( array_unique( $currentWords ) ), count( array_unique( $proposedWords ) ) );
		return $total > 0 && ( count( $shared ) / $total ) < 0.9;
	}

	private function attachChange( array $item ): array {
		$started = strtotime( (string) ( $item['created'] ?? '' ) . ' UTC' );
		$postId  = absint( $item['post_id'] );
		foreach ( array_reverse( $this->revisions->history( absint( $item['post_id'] ) ) ) as $revision ) {
			$created = strtotime( (string) ( $revision['created'] ?? '' ) . ' UTC' );
			if ( ! $created || ! $started || $created < ( $started - 2 ) ) {
				continue;
			}
			$item['revision_id']    = sanitize_text_field( (string) $revision['id'] );
			$item['change_created'] = gmdate( 'Y-m-d H:i:s', $created );
			$item['fields']         = array_values( array_map( 'sanitize_key', (array) ( $revision['fields'] ?? array() ) ) );
			$item['before_snapshot']= is_array( $revision['before'] ?? null ) ? $revision['before'] : $item['before_snapshot'];
			$item['after_snapshot'] = is_array( $revision['after'] ?? null ) ? $revision['after'] : array();
			break;
		}

		$currentContent = $this->contentSnapshot( $postId );
		$beforeContent  = is_array( $item['content_before'] ?? null ) ? $item['content_before'] : array();
		$contentFields  = array();
		foreach ( array( 'title', 'excerpt', 'content' ) as $field ) {
			if ( isset( $beforeContent[ $field ]['hash'], $currentContent[ $field ]['hash'] ) && ! hash_equals( (string) $beforeContent[ $field ]['hash'], (string) $currentContent[ $field ]['hash'] ) ) {
				$contentFields[] = 'post_' . $field;
			}
		}
		if ( $contentFields !== array() ) {
			$item['fields']        = array_values( array_unique( array_merge( (array) $item['fields'], $contentFields ) ) );
			$item['content_after'] = $currentContent;
			if ( empty( $item['revision_id'] ) ) {
				$modified = strtotime( (string) ( $currentContent['modified'] ?? '' ) . ' UTC' );
				if ( $modified && $started && $modified >= ( $started - 2 ) ) {
					$item['revision_id']     = 'content-' . substr( (string) $currentContent['content']['hash'], 0, 12 );
					$item['change_created']  = gmdate( 'Y-m-d H:i:s', $modified );
					$item['after_snapshot']  = $this->revisions->snapshot( $postId );
				}
			}
		}
		return $item;
	}

	/** Keep only non-sensitive fingerprints and useful size signals for content changes. */
	private function contentSnapshot( int $postId ): array {
		$post = get_post( $postId );
		if ( ! $post ) {
			return array();
		}
		$parts = array(
			'title'   => (string) $post->post_title,
			'excerpt' => (string) $post->post_excerpt,
			'content' => (string) $post->post_content,
		);
		$snapshot = array( 'modified' => (string) $post->post_modified_gmt );
		foreach ( $parts as $key => $value ) {
			$plain = trim( wp_strip_all_tags( strip_shortcodes( $value ) ) );
			$snapshot[ $key ] = array(
				'hash'  => hash( 'sha256', $value ),
				'words' => $plain === '' ? 0 : count( preg_split( '/\s+/u', $plain ) ?: array() ),
			);
		}
		return $snapshot;
	}

	private function evaluate( string $goal, array $before, array $after ): array {
		$beforeValue = (float) ( $before[ $goal ] ?? 0 );
		$afterValue  = (float) ( $after[ $goal ] ?? 0 );
		$delta       = $goal === 'position' ? $beforeValue - $afterValue : $this->percentChange( $beforeValue, $afterValue );
		$volume      = max( (float) ( $before['impressions'] ?? 0 ), (float) ( $after['impressions'] ?? 0 ) );
		$confidence  = $volume >= 1000 ? 'high' : ( $volume >= 200 ? 'medium' : ( $volume >= 50 ? 'emerging' : 'low' ) );
		$threshold   = $goal === 'position' ? 1.0 : 10.0;
		$verdict     = $volume < 30 || abs( $delta ) < $threshold ? 'uncertain' : ( $delta > 0 ? 'positive' : 'negative' );
		return array(
			'before'     => round( $beforeValue, 4 ),
			'after'      => round( $afterValue, 4 ),
			'delta'      => round( $delta, 1 ),
			'confidence' => $confidence,
			'verdict'    => $verdict,
			'impressions'=> $volume,
		);
	}

	private function percentChange( float $before, float $after ): float {
		return $before <= 0 ? ( $after > 0 ? 100.0 : 0.0 ) : ( ( $after - $before ) / $before ) * 100;
	}

	private function save( array $items ): void {
		update_option( self::OPTION, array_slice( array_values( $items ), 0, self::LIMIT ), false );
	}
}
