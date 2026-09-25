<?php
/** Content decay and SEO experiment intelligence. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\SearchConsole;
use WildWebBuilder\SEOMaster\Core\SEORevisions;

final class GrowthCenter {
	public const REPORT = 'wwb_seo_growth_report';
	public const WORKFLOW = 'wwb_seo_refresh_workflow';

	public function __construct( private SearchConsole $searchConsole, private SEORevisions $revisions, private Meta $meta ) {}

	public function report(): array {
		$report = get_option( self::REPORT, array() );
		return is_array( $report ) ? wp_parse_args( $report, array( 'generated' => '', 'decay' => array(), 'experiments' => array(), 'error' => '' ) ) : array( 'generated' => '', 'decay' => array(), 'experiments' => array(), 'error' => '' );
	}

	public function connected(): bool {
		return $this->searchConsole->connected() && $this->searchConsole->property() !== '';
	}

	public function workflow(): array {
		$value = get_option( self::WORKFLOW, array() );
		return is_array( $value ) ? $value : array();
	}

	public function updateWorkflow( string $url, string $status, string $decision ): bool {
		$statuses  = array( 'open', 'planned', 'in_progress', 'completed', 'dismissed' );
		$decisions = array( '', 'refresh', 'merge', 'redirect', 'keep', 'noindex' );
		$url       = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( $url === '' || ! in_array( $status, $statuses, true ) || ! in_array( $decision, $decisions, true ) ) {
			return false;
		}
		$workflow = $this->workflow();
		$workflow[ md5( $url ) ] = array(
			'url'        => $url,
			'status'     => $status,
			'decision'   => $decision,
			'updated'    => current_time( 'mysql', true ),
			'updated_by' => get_current_user_id(),
		);
		return update_option( self::WORKFLOW, array_slice( $workflow, -500, 500, true ), false );
	}

	public function refresh(): array {
		$report = array(
			'generated'   => current_time( 'mysql', true ),
			'decay'       => array(),
			'experiments' => array(),
			'error'       => '',
		);
		$decay = $this->searchConsole->contentDecay( 28, 100 );
		if ( is_wp_error( $decay ) ) {
			$report['error'] = $decay->get_error_message();
		} else {
			$report['decay'] = array_map( array( $this, 'decayItem' ), $decay );
			usort( $report['decay'], static fn( $a, $b ) => (int) $b['priority'] <=> (int) $a['priority'] );
		}
		$report['experiments'] = $this->experiments();
		update_option( self::REPORT, $report, false );
		return $report;
	}

	public function rollback( int $postId, string $revisionId ): bool|\WP_Error {
		if ( ! current_user_can( 'edit_post', $postId ) ) {
			return new \WP_Error( 'forbidden', __( 'You cannot edit this content.', 'wwb-seo-master' ) );
		}
		$revision = $this->revision( $postId, $revisionId );
		if ( ! is_array( $revision ) ) {
			return new \WP_Error( 'missing_revision', __( 'The selected SEO change is no longer available.', 'wwb-seo-master' ) );
		}
		$current = $this->revisions->snapshot( $postId );
		foreach ( Meta::FIELDS as $field ) {
			$this->meta->set( $postId, $field, (string) ( $revision['before'][ $field ] ?? '' ) );
		}
		$after = $this->revisions->snapshot( $postId );
		$this->revisions->record( $postId, $current, $after, 'restore', __( 'Rolled back from Growth Experiments.', 'wwb-seo-master' ) );
		return true;
	}

	private function decayItem( array $item ): array {
		$url      = esc_url_raw( (string) ( $item['key'] ?? '' ) );
		$postId   = url_to_postid( $url );
		$lost     = max( 0, (float) ( $item['previous_clicks'] ?? 0 ) - (float) ( $item['clicks'] ?? 0 ) );
		$drop     = max( 0, min( 1, (float) ( $item['drop'] ?? 0 ) ) );
		$impressions = max( 0, (float) ( $item['impressions'] ?? 0 ) );
		$position    = max( 0, (float) ( $item['position'] ?? 0 ) );
		$ageDays     = 0;
		if ( $postId ) {
			$modified = get_post_modified_time( 'U', true, $postId );
			$ageDays  = $modified ? max( 0, (int) floor( ( time() - $modified ) / DAY_IN_SECONDS ) ) : 0;
		}
		$priority = min( 100, (int) round(
			( $drop * 42 ) +
			min( 25, $lost * 2 ) +
			min( 18, log( max( 1, $impressions ), 2 ) * 2 ) +
			( $position >= 4 && $position <= 20 ? 10 : 0 ) +
			( $ageDays >= 365 ? 5 : 0 )
		) );
		$positionLoss = (float) ( $item['previous_position'] ?? 0 ) > 0 && $position > 0 ? $position - (float) $item['previous_position'] : 0;
		$decision     = 'refresh';
		$reason       = __( 'Organic demand remains, but clicks have declined. Update the page to match the current search intent.', 'wwb-seo-master' );
		if ( $impressions < 30 && $lost < 5 ) {
			$decision = 'keep';
			$reason   = __( 'The signal is weak. Keep the page and collect more evidence before making a major change.', 'wwb-seo-master' );
		} elseif ( $positionLoss < 2 && (float) ( $item['ctr'] ?? 0 ) < (float) ( $item['previous_ctr'] ?? 0 ) ) {
			$reason = __( 'Rankings are comparatively stable while CTR fell. Review the title, description and SERP intent first.', 'wwb-seo-master' );
		}
		$workflow = $this->workflow()[ md5( $url ) ] ?? array();
		return array(
			'url'             => $url,
			'post_id'         => $postId,
			'title'           => $postId ? get_the_title( $postId ) : $url,
			'previous_clicks' => (float) ( $item['previous_clicks'] ?? 0 ),
			'clicks'          => (float) ( $item['clicks'] ?? 0 ),
			'drop'            => $drop,
			'position'        => (float) ( $item['position'] ?? 0 ),
			'position_change' => $positionLoss,
			'impressions'     => $impressions,
			'ctr'             => (float) ( $item['ctr'] ?? 0 ),
			'age_days'        => $ageDays,
			'priority'        => $priority,
			'recommendation'  => $decision,
			'reason'          => $reason,
			'status'          => sanitize_key( (string) ( $workflow['status'] ?? 'open' ) ),
			'decision'        => sanitize_key( (string) ( $workflow['decision'] ?? '' ) ),
			'workflow_updated'=> sanitize_text_field( (string) ( $workflow['updated'] ?? '' ) ),
		);
	}

	private function experiments(): array {
		$posts = get_posts( array(
			'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		) );
		$items = array();
		foreach ( $posts as $post ) {
			foreach ( array_slice( $this->revisions->history( $post->ID ), 0, 2 ) as $revision ) {
				$item = $this->experiment( $post, $revision );
				if ( $item !== null ) {
					$items[] = $item;
				}
				if ( count( $items ) >= 12 ) {
					break 2;
				}
			}
		}
		usort( $items, static fn( $a, $b ) => strcmp( $b['created'], $a['created'] ) );
		return $items;
	}

	private function experiment( \WP_Post $post, array $revision ): ?array {
		$created = strtotime( (string) ( $revision['created'] ?? '' ) . ' UTC' );
		if ( ! $created ) {
			return null;
		}
		$ageDays = (int) floor( ( time() - $created ) / DAY_IN_SECONDS );
		$window  = $ageDays >= 93 ? 90 : ( $ageDays >= 31 ? 28 : ( $ageDays >= 10 ? 7 : 0 ) );
		$url     = get_permalink( $post );
		$item    = array(
			'id'       => sanitize_text_field( (string) $revision['id'] ),
			'post_id'  => $post->ID,
			'title'    => get_the_title( $post ),
			'url'      => is_string( $url ) ? $url : '',
			'created'  => gmdate( 'Y-m-d H:i:s', $created ),
			'source'   => sanitize_key( (string) ( $revision['source'] ?? 'manual' ) ),
			'fields'   => array_values( array_map( 'sanitize_key', (array) ( $revision['fields'] ?? array() ) ) ),
			'window'   => $window,
			'status'   => $window ? 'measuring' : 'waiting',
			'before'   => array(),
			'after'    => array(),
			'delta'    => array(),
			'confidence' => 'low',
		);
		if ( ! $window || $item['url'] === '' ) {
			return $item;
		}
		$beforeEnd   = gmdate( 'Y-m-d', $created - DAY_IN_SECONDS );
		$beforeStart = gmdate( 'Y-m-d', $created - ( $window * DAY_IN_SECONDS ) );
		$afterStart  = gmdate( 'Y-m-d', $created + DAY_IN_SECONDS );
		$afterEnd    = gmdate( 'Y-m-d', $created + ( $window * DAY_IN_SECONDS ) );
		$before      = $this->searchConsole->pageMetrics( $item['url'], $beforeStart, $beforeEnd );
		$after       = $this->searchConsole->pageMetrics( $item['url'], $afterStart, $afterEnd );
		if ( is_wp_error( $before ) || is_wp_error( $after ) ) {
			$item['status'] = 'unavailable';
			return $item;
		}
		$item['before'] = $before;
		$item['after']  = $after;
		$item['delta']  = array(
			'clicks'      => $this->percentChange( $before['clicks'], $after['clicks'] ),
			'impressions' => $this->percentChange( $before['impressions'], $after['impressions'] ),
			'ctr'         => $this->percentChange( $before['ctr'], $after['ctr'] ),
			'position'    => $before['position'] > 0 && $after['position'] > 0 ? $before['position'] - $after['position'] : 0,
		);
		$volume             = max( $before['impressions'], $after['impressions'] );
		$item['confidence'] = $volume >= 500 ? 'high' : ( $volume >= 100 ? 'medium' : 'low' );
		$signal             = ( $item['delta']['clicks'] * 0.55 ) + ( $item['delta']['impressions'] * 0.25 ) + ( $item['delta']['ctr'] * 0.20 );
		$item['status']     = $volume < 30 || abs( $signal ) < 10 ? 'uncertain' : ( $signal > 0 ? 'won' : 'lost' );
		return $item;
	}

	private function percentChange( float $before, float $after ): float {
		if ( $before <= 0 ) {
			return $after > 0 ? 100.0 : 0.0;
		}
		return round( ( ( $after - $before ) / $before ) * 100, 1 );
	}

	private function revision( int $postId, string $revisionId ): ?array {
		foreach ( $this->revisions->history( $postId ) as $revision ) {
			if ( hash_equals( (string) $revision['id'], $revisionId ) ) {
				return $revision;
			}
		}
		return null;
	}
}
