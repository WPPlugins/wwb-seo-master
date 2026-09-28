<?php
/** Explainable entity and topical-authority analysis. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

final class TopicalAuthority {
	public const REPORT = 'wwb_seo_topical_authority';

	public function __construct(
		private KeywordMap $keywordMap,
		private InternalLinkGraph $linkGraph,
		private AISearchReadiness $aiReadiness
	) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		$defaults = array( 'generated' => '', 'score' => 0, 'status' => 'building', 'clusters' => array(), 'entity' => array(), 'summary' => array() );
		return is_array( $value ) ? wp_parse_args( $value, $defaults ) : $defaults;
	}

	public function refresh(): array {
		$map   = $this->keywordMap->refresh();
		$graph = $this->linkGraph->refresh();
		$ai    = $this->aiReadiness->refresh();
		$nodes = array_column( $graph['nodes'], null, 'post_id' );
		$ready = array_column( $ai['items'], null, 'post_id' );
		$edges = $graph['edges'];
		$groups = array();
		foreach ( $map['items'] as $item ) {
			$key = $this->normalize( (string) $item['cluster'] );
			if ( $key === '' ) { $key = 'unassigned'; }
			$groups[ $key ][] = $item;
		}

		$clusters = array();
		foreach ( $groups as $key => $items ) {
			$clusters[] = $this->cluster( $key, $items, $nodes, $ready, $edges );
		}
		usort( $clusters, static fn( $a, $b ) => ( $a['score'] <=> $b['score'] ) ?: strcmp( $a['name'], $b['name'] ) );
		$entityPoints = (int) array_sum( array_column( $ai['site'], 'points' ) );
		$entityMax    = max( 1, (int) array_sum( array_column( $ai['site'], 'max' ) ) );
		$entityScore  = (int) round( $entityPoints / $entityMax * 100 );
		$clusterScore = $clusters === array() ? 0 : (int) round( array_sum( array_column( $clusters, 'score' ) ) / count( $clusters ) );
		$score = $clusters === array() ? $entityScore : (int) round( ( $clusterScore * .85 ) + ( $entityScore * .15 ) );
		$summary = array(
			'clusters' => count( $clusters ),
			'pages'    => count( $map['items'] ),
			'strong'   => count( array_filter( $clusters, static fn( $cluster ) => $cluster['status'] === 'strong' ) ),
			'actions'  => array_sum( array_map( static fn( $cluster ) => count( $cluster['actions'] ), $clusters ) ),
		);
		$report = array(
			'generated' => current_time( 'mysql', true ),
			'score'     => $score,
			'status'    => $this->status( $score ),
			'clusters'  => $clusters,
			'entity'    => array( 'score' => $entityScore, 'checks' => $ai['site'] ),
			'summary'   => $summary,
		);
		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function cluster( string $key, array $items, array $nodes, array $ready, array $edges ): array {
		$ids = array_map( static fn( $item ) => (int) $item['post_id'], $items );
		$idSet = array_fill_keys( $ids, true );
		$approved = count( array_filter( $items, static fn( $item ) => ! empty( $item['approved'] ) ) );
		$conflicts = (int) array_sum( array_column( $items, 'conflicts' ) );
		$pillars = array_values( array_filter( $items, static fn( $item ) => $item['role'] === 'pillar' ) );
		$orphans = count( array_filter( $ids, static fn( $id ) => ! empty( $nodes[ $id ]['orphaned'] ) ) );
		$internalEdges = count( array_filter( $edges, static fn( $edge ) => isset( $idSet[ (int) $edge['source'] ], $idSet[ (int) $edge['target'] ] ) ) );
		$readinessScores = array();
		foreach ( $ids as $id ) { if ( isset( $ready[ $id ] ) ) { $readinessScores[] = (int) $ready[ $id ]['score']; } }
		$readiness = $readinessScores === array() ? 0 : (int) round( array_sum( $readinessScores ) / count( $readinessScores ) );

		$planning = max( 0, min( 20, (int) round( ( $approved / max( 1, count( $items ) ) ) * 20 ) - min( 10, $conflicts * 3 ) ) );
		$pillar   = count( $pillars ) === 1 ? 20 : ( count( $pillars ) > 1 ? 8 : 0 );
		$coverage = min( 15, count( $items ) * 5 );
		$linkTarget = max( 1, count( $items ) - 1 );
		$links = max( 0, min( 25, (int) round( min( 1, $internalEdges / $linkTarget ) * 17 ) + ( $orphans === 0 ? 8 : max( 0, 8 - ( $orphans * 3 ) ) ) ) );
		$aiPoints = (int) round( $readiness * .20 );
		$components = array(
			array( 'id' => 'planning', 'label' => __( 'Topic plan', 'wwb-seo-master' ), 'points' => $planning, 'max' => 20 ),
			array( 'id' => 'pillar', 'label' => __( 'Pillar clarity', 'wwb-seo-master' ), 'points' => $pillar, 'max' => 20 ),
			array( 'id' => 'coverage', 'label' => __( 'Coverage depth', 'wwb-seo-master' ), 'points' => $coverage, 'max' => 15 ),
			array( 'id' => 'links', 'label' => __( 'Internal structure', 'wwb-seo-master' ), 'points' => $links, 'max' => 25 ),
			array( 'id' => 'readiness', 'label' => __( 'Page readiness', 'wwb-seo-master' ), 'points' => $aiPoints, 'max' => 20 ),
		);
		$score = (int) array_sum( array_column( $components, 'points' ) );
		$actions = array();
		if ( count( $pillars ) === 0 ) { $actions[] = $this->action( 'pillar', 'high', __( 'Choose one authoritative pillar page', 'wwb-seo-master' ), __( 'The cluster has no approved central page. Choose or create one before expanding coverage.', 'wwb-seo-master' ), 'wwb-seo-keyword-map' ); }
		if ( count( $pillars ) > 1 ) { $actions[] = $this->action( 'pillars', 'high', __( 'Resolve competing pillar pages', 'wwb-seo-master' ), __( 'More than one page claims the pillar role. Keep one clear center and reposition the others.', 'wwb-seo-master' ), 'wwb-seo-keyword-map' ); }
		if ( $conflicts > 0 ) { $actions[] = $this->action( 'conflicts', 'high', __( 'Resolve overlapping primary topics', 'wwb-seo-master' ), __( 'Pages in this cluster target the same primary topic. Differentiate, merge or redirect after review.', 'wwb-seo-master' ), 'wwb-seo-keyword-map' ); }
		if ( $approved < count( $items ) ) { $actions[] = $this->action( 'planning', 'medium', __( 'Approve the remaining page plans', 'wwb-seo-master' ), sprintf( /* translators: %d: Number of pages with inferred topic plans. */ _n( '%d page still uses an inferred topic plan.', '%d pages still use inferred topic plans.', count( $items ) - $approved, 'wwb-seo-master' ), count( $items ) - $approved ), 'wwb-seo-keyword-map' ); }
		if ( $orphans > 0 ) { $actions[] = $this->action( 'orphans', 'high', __( 'Connect orphaned pages', 'wwb-seo-master' ), sprintf( /* translators: %d: Number of pages without incoming internal links. */ _n( '%d page has no incoming internal link.', '%d pages have no incoming internal links.', $orphans, 'wwb-seo-master' ), $orphans ), 'wwb-seo-link-graph' ); }
		if ( count( $items ) < 3 ) { $actions[] = $this->action( 'coverage', 'medium', __( 'Review the cluster’s coverage', 'wwb-seo-master' ), __( 'This cluster is shallow. Research whether readers need additional supporting content before creating anything.', 'wwb-seo-master' ), 'wwb-seo-keyword-map' ); }
		if ( $readiness < 60 ) { $actions[] = $this->action( 'readiness', 'medium', __( 'Strengthen answer and evidence quality', 'wwb-seo-master' ), __( 'The cluster’s pages have weak explainable AI-readiness signals.', 'wwb-seo-master' ), 'wwb-seo-ai-readiness' ); }
		$members = array_map( function ( $item ) use ( $nodes, $ready ) { $id = (int) $item['post_id']; return array( 'post_id' => $id, 'title' => $item['title'], 'role' => $item['role'], 'topic' => $item['topic'], 'edit_url' => $item['edit_url'], 'incoming' => (int) ( $nodes[ $id ]['incoming'] ?? 0 ), 'readiness' => (int) ( $ready[ $id ]['score'] ?? 0 ) ); }, $items );
		return array( 'key' => $key, 'name' => (string) $items[0]['cluster'], 'score' => $score, 'status' => $this->status( $score ), 'components' => $components, 'pages' => count( $items ), 'approved' => $approved, 'pillars' => count( $pillars ), 'pillar_title' => $pillars[0]['title'] ?? '', 'orphans' => $orphans, 'conflicts' => $conflicts, 'internal_edges' => $internalEdges, 'readiness' => $readiness, 'actions' => $actions, 'members' => $members );
	}

	private function action( string $id, string $priority, string $title, string $reason, string $page ): array {
		return array( 'id' => $id, 'priority' => $priority, 'title' => $title, 'reason' => $reason, 'url' => add_query_arg( 'page', $page, admin_url( 'admin.php' ) ) );
	}

	private function status( int $score ): string { return $score >= 75 ? 'strong' : ( $score >= 50 ? 'developing' : 'building' ); }
	private function normalize( string $value ): string { $value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value ); return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '-', $value ), '-' ); }
}
