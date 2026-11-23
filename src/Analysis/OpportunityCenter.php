<?php
/**
 * Turns existing WWB SEO signals into a prioritized action queue.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\SearchConsole;

final class OpportunityCenter {
	public const TASKS_OPTION  = 'wwb_seo_opportunity_tasks';
	public const STATES_OPTION = 'wwb_seo_opportunity_states';

	public function __construct(
		private TechnicalScanner $scanner,
		private ContentPortfolio $portfolio,
		private SearchConsole $searchConsole
	) {}

	public function refresh(): array {
		$previous = array_column( $this->tasks(), null, 'id' );
		$states   = $this->states();
		$tasks = array_merge( $this->technicalTasks(), $this->portfolioTasks(), $this->searchTasks() );
		$tasks = $this->unique( $tasks );
		$currentIds = array_fill_keys( array_column( $tasks, 'id' ), true );
		foreach ( $previous as $id => $task ) {
			$state = is_array( $states[ $id ] ?? null ) ? $states[ $id ] : array();
			$status = sanitize_key( (string) ( $state['status'] ?? 'open' ) );
			if ( isset( $currentIds[ $id ] ) || ! in_array( $status, array( 'active', 'done' ), true ) ) { continue; }
			if ( $status === 'active' ) {
				$states[ $id ] = array( 'status' => 'done', 'updated' => time(), 'until' => 0, 'verified' => 1 );
			}
			$task['resolved'] = 1;
			$tasks[] = $task;
		}
		usort( $tasks, static fn( array $a, array $b ): int => ( $b['score'] <=> $a['score'] ) ?: strcmp( $a['title'], $b['title'] ) );
		$payload = array(
			'generated' => current_time( 'mysql', true ),
			'tasks'     => array_slice( $tasks, 0, 500 ),
		);
		update_option( self::TASKS_OPTION, $payload, false );
		update_option( self::STATES_OPTION, $states, false );
		return $payload;
	}

	public function data(): array {
		$value = get_option( self::TASKS_OPTION, array() );
		return is_array( $value ) ? $value : array();
	}

	public function tasks(): array {
		$data   = $this->data();
		$states = $this->states();
		$tasks  = is_array( $data['tasks'] ?? null ) ? $data['tasks'] : array();
		$tasks  = array_values( array_filter( $tasks, array( $this, 'hasCurrentTarget' ) ) );
		foreach ( $tasks as &$task ) {
			$state = is_array( $states[ $task['id'] ] ?? null ) ? $states[ $task['id'] ] : array();
			$status = sanitize_key( (string) ( $state['status'] ?? 'open' ) );
			if ( $status === 'snoozed' && (int) ( $state['until'] ?? 0 ) <= time() ) {
				$status = 'open';
			}
			if ( ! in_array( $status, array( 'open', 'active', 'done', 'snoozed', 'ignored' ), true ) ) { $status = 'open'; }
			$task['status'] = $status;
			$task['verified'] = ! empty( $state['verified'] );
		}
		unset( $task );
		return $tasks;
	}

	public function setStatus( string $id, string $status ): bool {
		$status = sanitize_key( $status );
		if ( ! in_array( $status, array( 'open', 'active', 'done', 'snoozed', 'ignored' ), true ) ) {
			return false;
		}
		$known = array_column( $this->tasks(), null, 'id' );
		if ( ! isset( $known[ $id ] ) ) {
			return false;
		}
		$states = $this->states();
		if ( $status === 'open' ) {
			unset( $states[ $id ] );
		} else {
			$states[ $id ] = array(
				'status'  => $status,
				'updated' => time(),
				'until'   => $status === 'snoozed' ? time() + ( 7 * DAY_IN_SECONDS ) : 0,
				'verified'=> 0,
			);
		}
		update_option( self::STATES_OPTION, $states, false );
		return true;
	}

	private function technicalTasks(): array {
		$report = $this->scanner->report();
		if ( ( $report['status'] ?? '' ) !== 'complete' ) {
			return array();
		}
		$tasks = array();
		foreach ( is_array( $report['issues'] ?? null ) ? $report['issues'] : array() as $issue ) {
			$postId   = absint( $issue['postId'] ?? 0 );
			if ( $postId > 0 && ! $this->hasCurrentTarget( array( 'post_id' => $postId ) ) ) {
				continue;
			}
			$severity = sanitize_key( (string) ( $issue['severity'] ?? 'info' ) );
			$tasks[]  = $this->task(
				$severity === 'warning' || $severity === 'error' ? 'high' : 'medium',
				'technical',
				(string) ( $issue['type'] ?? __( 'Technical SEO issue', 'wwb-seo-master' ) ),
				(string) ( $issue['message'] ?? '' ),
				(string) ( $issue['recommendation'] ?? '' ),
				$postId,
				$postId > 0 ? (string) get_edit_post_link( $postId, 'raw' ) : (string) ( $issue['url'] ?? '' ),
				$postId > 0 ? __( 'Open content', 'wwb-seo-master' ) : __( 'Review page', 'wwb-seo-master' ),
				array(
					'impact'     => $severity === 'error' ? 100 : ( $severity === 'warning' ? 82 : 48 ),
					'confidence' => 94,
					'effort'     => 62,
					'risk'       => 88,
					'evidence'   => __( 'Verified by the latest completed local technical scan.', 'wwb-seo-master' ),
				)
			);
		}
		return $tasks;
	}

	private function portfolioTasks(): array {
		if ( empty( $this->portfolio->indexStatus()['complete'] ) ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'              => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ),
				'post_status'            => 'publish',
				'posts_per_page'         => 500,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$front = (int) get_option( 'page_on_front', 0 );
		$tasks = array();
		foreach ( $ids as $postId ) {
			$postId      = (int) $postId;
			$title       = get_the_title( $postId );
			$important   = get_post_meta( $postId, Meta::PREFIX . 'cornerstone', true ) === '1';
			$editUrl     = (string) get_edit_post_link( $postId, 'raw' );
			if ( $postId !== $front && $this->portfolio->incoming( $postId ) === 0 ) {
				/* translators: %s: Content title. */
				$reason  = sprintf( __( '“%s” has no contextual links pointing to it.', 'wwb-seo-master' ), $title );
				$tasks[] = $this->task( $important ? 'high' : 'medium', 'links', __( 'Add an internal link', 'wwb-seo-master' ), $reason, __( 'Link to this page from one or more relevant, established pages so visitors and search engines can discover it.', 'wwb-seo-master' ), $postId, $editUrl, __( 'Open content', 'wwb-seo-master' ), array( 'impact' => $important ? 82 : 58, 'confidence' => 86, 'effort' => 86, 'risk' => 95, 'evidence' => __( 'The completed local link index found no incoming contextual links.', 'wwb-seo-master' ) ) );
			}
			$post = get_post( $postId );
			if ( $important && $post instanceof \WP_Post && $this->portfolio->isStale( $post ) ) {
				/* translators: %s: Content title. */
				$reason  = sprintf( __( '“%s” is important content and has not been updated recently.', 'wwb-seo-master' ), $title );
				$tasks[] = $this->task( 'high', 'content', __( 'Refresh important content', 'wwb-seo-master' ), $reason, __( 'Review accuracy, examples, links and search intent before updating the modified date.', 'wwb-seo-master' ), $postId, $editUrl, __( 'Review content', 'wwb-seo-master' ), array( 'impact' => 72, 'confidence' => 68, 'effort' => 45, 'risk' => 72, 'evidence' => __( 'The page is marked important and its saved modified date exceeds the freshness threshold.', 'wwb-seo-master' ) ) );
			}
			foreach ( $this->portfolio->issues( $postId ) as $issue ) {
				$type    = sanitize_key( (string) ( $issue['type'] ?? '' ) );
				/* translators: 1: Content title. 2: Broken or redirected destination URL. */
				$reason  = sprintf( __( 'A link in “%1$s” points to %2$s.', 'wwb-seo-master' ), $title, (string) ( $issue['url'] ?? '' ) );
				$tasks[] = $this->task( $type === 'broken' ? 'high' : 'medium', 'links', $type === 'broken' ? __( 'Repair a broken internal link', 'wwb-seo-master' ) : __( 'Update a redirected internal link', 'wwb-seo-master' ), $reason, $type === 'broken' ? __( 'Replace or remove the broken destination.', 'wwb-seo-master' ) : __( 'Link directly to the final destination to avoid an unnecessary redirect.', 'wwb-seo-master' ), $postId, $editUrl, __( 'Fix link', 'wwb-seo-master' ), array( 'impact' => $type === 'broken' ? 78 : 52, 'confidence' => 92, 'effort' => 88, 'risk' => 92, 'evidence' => __( 'Verified by the latest local link check.', 'wwb-seo-master' ) ) );
			}
		}
		return $tasks;
	}

	private function searchTasks(): array {
		if ( ! $this->searchConsole->connected() || $this->searchConsole->property() === '' ) {
			return array();
		}
		$tasks = array();
		$rows  = $this->searchConsole->opportunities( 28, 25 );
		if ( ! is_wp_error( $rows ) ) {
			foreach ( $rows as $row ) {
				$query   = (string) ( $row['key'] ?? '' );
				/* translators: %s: Search query. */
				$title   = sprintf( __( 'Search opportunity: %s', 'wwb-seo-master' ), $query );
				/* translators: 1: Impressions. 2: Click-through rate. 3: Average position. */
				$reason  = sprintf( __( '%1$s impressions, %2$s%% CTR and average position %3$s.', 'wwb-seo-master' ), number_format_i18n( (float) ( $row['impressions'] ?? 0 ), 0 ), number_format_i18n( (float) ( $row['ctr'] ?? 0 ) * 100, 1 ), number_format_i18n( (float) ( $row['position'] ?? 0 ), 1 ) );
				$impressions = (float) ( $row['impressions'] ?? 0 );
				$position    = (float) ( $row['position'] ?? 0 );
				$ctr         = (float) ( $row['ctr'] ?? 0 );
				$impact      = min( 98, 48 + (int) round( min( 25, log( max( 1, $impressions ), 2 ) * 2 ) ) + ( $position <= 10 ? 16 : 7 ) + ( $ctr < 0.03 ? 9 : 0 ) );
				$tasks[] = $this->task( $position <= 10 ? 'high' : 'medium', 'search', $title, $reason, (string) ( $row['recommendation'] ?? '' ), 0, admin_url( 'admin.php?page=wwb-seo-v4-search-console' ), __( 'Open Search Console', 'wwb-seo-master' ), array( 'impact' => $impact, 'confidence' => 91, 'effort' => 60, 'risk' => 78, 'evidence' => __( 'Based on finalized Google Search Console impressions, CTR and average position.', 'wwb-seo-master' ) ) );
			}
		}
		$decay = $this->searchConsole->contentDecay( 28, 25 );
		if ( ! is_wp_error( $decay ) ) {
			foreach ( $decay as $row ) {
				$url    = (string) ( $row['key'] ?? '' );
				$postId = url_to_postid( $url );
				/* translators: %s: Percentage of organic clicks lost compared with the previous period. */
				$reason  = sprintf( __( 'This page lost %s%% of its clicks compared with the previous period.', 'wwb-seo-master' ), number_format_i18n( (float) ( $row['drop'] ?? 0 ) * 100, 0 ) );
				$lostClicks = max( 0, (float) ( $row['previous_clicks'] ?? 0 ) - (float) ( $row['clicks'] ?? 0 ) );
				$impact = min( 100, 62 + (int) round( min( 25, $lostClicks * 2 ) ) + (int) round( min( 13, (float) ( $row['drop'] ?? 0 ) * 13 ) ) );
				$tasks[] = $this->task( 'high', 'search', __( 'Recover lost organic clicks', 'wwb-seo-master' ), $reason, __( 'Check whether intent, freshness, title, competing pages or internal links have changed.', 'wwb-seo-master' ), $postId, $postId > 0 ? (string) get_edit_post_link( $postId, 'raw' ) : $url, $postId > 0 ? __( 'Review content', 'wwb-seo-master' ) : __( 'Open page', 'wwb-seo-master' ), array( 'impact' => $impact, 'confidence' => 93, 'effort' => 48, 'risk' => 68, 'evidence' => sprintf( /* translators: %s: Number of clicks lost. */ __( 'Equal finalized Search Console periods show %s fewer organic clicks.', 'wwb-seo-master' ), number_format_i18n( $lostClicks, 0 ) ) ) );
			}
		}
		return $tasks;
	}

	private function task( string $priority, string $category, string $title, string $reason, string $recommendation, int $postId, string $url, string $actionLabel, array $signals = array() ): array {
		$priority = in_array( $priority, array( 'high', 'medium', 'low' ), true ) ? $priority : 'low';
		$id       = md5( $category . '|' . $postId . '|' . $title . '|' . $reason );
		$businessValue = $this->businessValue( $postId );
		$impact     = max( 0, min( 100, absint( $signals['impact'] ?? array( 'high' => 80, 'medium' => 58, 'low' => 35 )[ $priority ] ) ) );
		$confidence = max( 0, min( 100, absint( $signals['confidence'] ?? 70 ) ) );
		$effort     = max( 0, min( 100, absint( $signals['effort'] ?? 55 ) ) );
		$risk       = max( 0, min( 100, absint( $signals['risk'] ?? 75 ) ) );
		$score      = (int) round( ( $impact * 0.45 ) + ( $businessValue * 0.20 ) + ( $confidence * 0.20 ) + ( $effort * 0.10 ) + ( $risk * 0.05 ) );
		$priority   = $score >= 75 ? 'high' : ( $score >= 55 ? 'medium' : 'low' );
		return array(
			'id'             => $id,
			'priority'       => $priority,
			'score'          => $score,
			'factors'        => array( 'impact' => $impact, 'business_value' => $businessValue, 'confidence' => $confidence, 'ease' => $effort, 'safety' => $risk ),
			'evidence'       => sanitize_text_field( (string) ( $signals['evidence'] ?? __( 'Based on locally observed website signals.', 'wwb-seo-master' ) ) ),
			'category'       => sanitize_key( $category ),
			'title'          => sanitize_text_field( $title ),
			'reason'         => sanitize_text_field( $reason ),
			'recommendation' => sanitize_text_field( $recommendation ),
			'post_id'        => $postId,
			'url'            => esc_url_raw( $url ),
			'action_label'   => sanitize_text_field( $actionLabel ),
		);
	}

	private function businessValue( int $postId ): int {
		if ( $postId < 1 ) {
			return 50;
		}
		$value = absint( get_post_meta( $postId, Meta::PREFIX . 'business_value', true ) );
		if ( $value < 1 || $value > 5 ) {
			$value = get_post_meta( $postId, Meta::PREFIX . 'cornerstone', true ) === '1' ? 5 : 3;
		}
		return $value * 20;
	}

	/**
	 * Do not keep actions for content that was deleted, trashed or made private
	 * after the source analysis completed.
	 */
	private function hasCurrentTarget( array $task ): bool {
		$postId = absint( $task['post_id'] ?? 0 );
		if ( $postId < 1 ) {
			return true;
		}
		$post = get_post( $postId );
		$edit = get_edit_post_link( $postId, 'raw' );
		return $post instanceof \WP_Post
			&& $post->post_status === 'publish'
			&& is_post_type_viewable( $post->post_type )
			&& is_string( $edit )
			&& $edit !== '';
	}

	private function unique( array $tasks ): array {
		$unique = array();
		foreach ( $tasks as $task ) {
			$unique[ $task['id'] ] = $task;
		}
		return array_values( $unique );
	}

	private function states(): array {
		$value = get_option( self::STATES_OPTION, array() );
		return is_array( $value ) ? $value : array();
	}
}
