<?php
/**
 * Explainable, size-normalized health score for Command Center.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Analysis;

final class CommandHealth {
	private const COMPONENTS = array(
		'technical'    => 25,
		'indexability' => 25,
		'metadata'     => 20,
		'schema'       => 15,
		'content'      => 15,
	);

	public function calculate( array $report, array $environmentChecks = array() ): array {
		$status    = sanitize_key( (string) ( $report['status'] ?? '' ) );
		$processed = absint( $report['processed'] ?? 0 );
		$total     = absint( $report['total'] ?? 0 );
		$coverage  = $total > 0 ? min( 100, (int) round( ( $processed / $total ) * 100 ) ) : 0;
		$state     = $status === 'complete' && $processed > 0 ? 'complete' : ( $status === 'running' ? 'running' : 'not_analyzed' );

		if ( $state !== 'complete' ) {
			return array(
				'ready'      => false,
				'state'      => $state,
				'score'      => null,
				'coverage'   => $coverage,
				'processed'  => $processed,
				'total'      => $total,
				'updated'    => '',
				'components' => array(),
			);
		}

		$buckets = array_fill_keys( array_keys( self::COMPONENTS ), array() );
		foreach ( is_array( $report['issues'] ?? null ) ? $report['issues'] : array() as $issue ) {
			if ( ! is_array( $issue ) ) {
				continue;
			}
			$severity = sanitize_key( (string) ( $issue['severity'] ?? 'info' ) );
			if ( ! in_array( $severity, array( 'error', 'warning' ), true ) ) {
				continue;
			}
			$type      = (string) ( $issue['type'] ?? '' );
			$postId    = absint( $issue['postId'] ?? 0 );
			$component = $this->componentFor( $type );
			$key       = $postId . '|' . $this->family( $type );
			$points    = $severity === 'error' ? 3 : 1;
			$buckets[ $component ][ $key ] = max( $points, (int) ( $buckets[ $component ][ $key ] ?? 0 ) );
		}

		$environmentFailures = count( array_filter( $environmentChecks, static fn( $check ) => is_array( $check ) && empty( $check['ok'] ) ) );
		$components          = array();
		$weighted            = 0.0;
		foreach ( self::COMPONENTS as $key => $weight ) {
			$points  = array_sum( $buckets[ $key ] );
			$penalty = (int) round( ( $points / max( 1, $processed * 2 ) ) * 100 );
			if ( $key === 'technical' ) {
				$penalty += $environmentFailures * 20;
			}
			$score = max( 0, 100 - min( 100, $penalty ) );
			$components[ $key ] = array(
				'score'    => $score,
				'affected' => count( $buckets[ $key ] ) + ( $key === 'technical' ? $environmentFailures : 0 ),
				'weight'   => $weight,
			);
			$weighted += $score * ( $weight / 100 );
		}

		return array(
			'ready'      => true,
			'state'      => 'complete',
			'score'      => (int) floor( $weighted ),
			'coverage'   => 100,
			'processed'  => $processed,
			'total'      => max( $processed, $total ),
			'updated'    => sanitize_text_field( (string) ( $report['completed'] ?? '' ) ),
			'components' => $components,
		);
	}

	private function componentFor( string $type ): string {
		$type = strtolower( $type );
		if ( preg_match( '/noindex|canonical|robots|sitemap/', $type ) ) {
			return 'indexability';
		}
		if ( preg_match( '/schema|json-ld/', $type ) ) {
			return 'schema';
		}
		if ( preg_match( '/seo title|meta description|duplicate title|duplicate description/', $type ) ) {
			return 'metadata';
		}
		if ( preg_match( '/\bh1\b|heading|alternative text|\balt\b|link|orphan|inbound/', $type ) ) {
			return 'content';
		}
		return 'technical';
	}

	private function family( string $type ): string {
		return strtolower( trim( preg_replace( '/\s+/', ' ', $type ) ?: $type ) );
	}
}
