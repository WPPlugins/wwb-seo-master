<?php
/** Internal Link Graph and action queue. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;

final class InternalLinkGraph {
	public const REPORT = 'wwb_seo_internal_link_graph';
	public const STATES = 'wwb_seo_internal_link_actions';

	public function __construct( private Meta $meta, private KeywordMap $keywordMap, private ContentPortfolio $portfolio ) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		return is_array( $value ) ? wp_parse_args( $value, array( 'generated' => '', 'nodes' => array(), 'edges' => array(), 'actions' => array(), 'clusters' => array() ) ) : array( 'generated' => '', 'nodes' => array(), 'edges' => array(), 'actions' => array(), 'clusters' => array() );
	}

	public function refresh(): array {
		$map = $this->keywordMap->report();
		if ( $map['generated'] === '' ) { $map = $this->keywordMap->refresh(); }
		$nodes = array(); $edges = array(); $clusters = array();
		foreach ( $map['items'] as $item ) {
			$id = (int) $item['post_id'];
			if ( get_post_status( $id ) !== 'publish' ) { continue; }
			$outgoing = $this->portfolio->outgoing( $id );
			$authority = min( 100, 12 + min( 50, (int) $item['incoming'] * 8 ) + ( $item['role'] === 'pillar' ? 18 : 0 ) + ( $this->meta->get( $id, 'cornerstone' ) === '1' ? 15 : 0 ) - ( (int) $item['incoming'] === 0 ? 12 : 0 ) );
			$nodes[ $id ] = array( 'post_id' => $id, 'title' => $item['title'], 'url' => $item['url'], 'edit_url' => $item['edit_url'], 'topic' => $item['topic'], 'cluster' => $item['cluster'], 'role' => $item['role'], 'incoming' => (int) $item['incoming'], 'outgoing' => count( $outgoing ), 'authority' => max( 0, $authority ), 'orphaned' => (int) $item['incoming'] === 0 );
			$clusters[ $this->normalize( $item['cluster'] ) ][] = $id;
			foreach ( $outgoing as $target ) { $edges[] = array( 'source' => $id, 'target' => (int) $target ); }
		}
		$edgeKeys = array_fill_keys( array_map( static fn( $edge ) => $edge['source'] . '>' . $edge['target'], $edges ), true );
		$actions = array();
		foreach ( $clusters as $clusterKey => $memberIds ) {
			$pillarIds = array_values( array_filter( $memberIds, static fn( $id ) => ( $nodes[ $id ]['role'] ?? '' ) === 'pillar' ) );
			if ( $pillarIds === array() ) { continue; }
			usort( $pillarIds, static fn( $a, $b ) => ( $nodes[ $b ]['authority'] ?? 0 ) <=> ( $nodes[ $a ]['authority'] ?? 0 ) );
			$pillar = $pillarIds[0];
			foreach ( $memberIds as $source ) {
				if ( $source === $pillar || isset( $edgeKeys[ $source . '>' . $pillar ] ) ) { continue; }
				$id = md5( $source . '|' . $pillar . '|' . $clusterKey );
				$actions[] = array( 'id' => $id, 'source_id' => $source, 'target_id' => $pillar, 'source_title' => $nodes[ $source ]['title'], 'target_title' => $nodes[ $pillar ]['title'], 'target_url' => $nodes[ $pillar ]['url'], 'edit_url' => $nodes[ $source ]['edit_url'], 'anchor' => $nodes[ $pillar ]['topic'], 'cluster' => $nodes[ $pillar ]['cluster'], 'priority' => min( 100, 45 + ( $nodes[ $source ]['orphaned'] ? 20 : 0 ) + ( $nodes[ $pillar ]['authority'] < 50 ? 15 : 0 ) ), 'status' => 'open' );
			}
		}
		$states = get_option( self::STATES, array() ); $states = is_array( $states ) ? $states : array();
		foreach ( $actions as &$action ) { $action['status'] = sanitize_key( (string) ( $states[ $action['id'] ] ?? 'open' ) ); } unset( $action );
		usort( $actions, static fn( $a, $b ) => $b['priority'] <=> $a['priority'] );
		$summary = array(); foreach ( $clusters as $key => $ids ) { $summary[] = array( 'key' => $key, 'name' => $nodes[ $ids[0] ]['cluster'], 'nodes' => $ids, 'pillar' => current( array_values( array_filter( $ids, static fn( $id ) => ( $nodes[ $id ]['role'] ?? '' ) === 'pillar' ) ) ) ?: 0 ); }
		$report = array( 'generated' => current_time( 'mysql', true ), 'nodes' => array_values( $nodes ), 'edges' => $edges, 'actions' => $actions, 'clusters' => $summary );
		update_option( self::REPORT, $report, false ); return $report;
	}

	public function setStatus( string $id, string $status ): bool {
		if ( ! in_array( $status, array( 'open', 'done', 'snoozed', 'ignored' ), true ) ) { return false; }
		$known = array_column( $this->report()['actions'], null, 'id'); if ( ! isset( $known[ $id ] ) ) { return false; }
		$states = get_option( self::STATES, array() ); $states = is_array( $states ) ? $states : array(); $states[ $id ] = $status; update_option( self::STATES, $states, false );
		$report = $this->report(); foreach ( $report['actions'] as &$action ) { if ( $action['id'] === $id ) { $action['status'] = $status; break; } } unset( $action ); update_option( self::REPORT, $report, false ); return true;
	}

	private function normalize( string $value ): string { $value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value ); return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '-', $value ), '-' ); }
}
