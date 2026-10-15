<?php
/**
 * WWB SEO Master
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class SEORevisions {
	public const KEY   = '_wwb_seo_revisions';
	public const LIMIT = 20;

	public function __construct( private Meta $meta ) {}

	public function snapshot( int $postId ): array {
		$values = array();
		foreach ( Meta::FIELDS as $field ) {
			$value = get_post_meta( $postId, Meta::PREFIX . $field, true );
			$values[ $field ] = is_scalar( $value ) ? (string) $value : '';
		}
		return $values;
	}

	public function history( int $postId ): array {
		$history = get_post_meta( $postId, self::KEY, true );
		if ( ! is_array( $history ) ) {
			return array();
		}
		return array_values( array_filter( $history, static fn( $revision ) => is_array( $revision ) && ! empty( $revision['id'] ) && is_array( $revision['before'] ?? null ) && is_array( $revision['after'] ?? null ) ) );
	}

	public function record( int $postId, array $before, array $after, string $source = 'manual', string $note = '' ): bool {
		$before  = $this->normalize( $before );
		$after   = $this->normalize( $after );
		$changes = $this->changes( $before, $after );
		if ( $changes === array() ) {
			return false;
		}
		$allowedSources = array( 'manual', 'smart_finisher', 'quick_optimizer', 'ai', 'migration', 'restore', 'bulk', 'autopilot' );
		$source         = in_array( $source, $allowedSources, true ) ? $source : 'manual';
		$history        = $this->history( $postId );
		array_unshift(
			$history,
			array(
				'id'      => wp_generate_uuid4(),
				'created' => current_time( 'mysql', true ),
				'user_id' => get_current_user_id(),
				'source'  => $source,
				'note'    => sanitize_text_field( $note ),
				'before'  => $before,
				'after'   => $after,
				'fields'  => array_keys( $changes ),
			)
		);
		update_post_meta( $postId, self::KEY, array_slice( $history, 0, self::LIMIT ) );
		return true;
	}

	public function restore( int $postId, string $revisionId ): bool|\WP_Error {
		$revision = null;
		foreach ( $this->history( $postId ) as $candidate ) {
			if ( hash_equals( (string) $candidate['id'], $revisionId ) ) {
				$revision = $candidate;
				break;
			}
		}
		if ( ! is_array( $revision ) ) {
			return new \WP_Error( 'revision_not_found', __( 'The selected SEO revision no longer exists.', 'wwb-seo-master' ) );
		}

		$before = $this->snapshot( $postId );
		foreach ( Meta::FIELDS as $field ) {
			$this->meta->set( $postId, $field, $revision['after'][ $field ] ?? '' );
		}
		$after = $this->snapshot( $postId );
		$this->record( $postId, $before, $after, 'restore', __( 'Restored from SEO change history.', 'wwb-seo-master' ) );
		return true;
	}

	public function changes( array $before, array $after ): array {
		$before  = $this->normalize( $before );
		$after   = $this->normalize( $after );
		$changes = array();
		foreach ( Meta::FIELDS as $field ) {
			if ( $before[ $field ] !== $after[ $field ] ) {
				$changes[ $field ] = array(
					'before' => $before[ $field ],
					'after'  => $after[ $field ],
				);
			}
		}
		return $changes;
	}

	private function normalize( array $values ): array {
		$normalized = array();
		foreach ( Meta::FIELDS as $field ) {
			$value = $values[ $field ] ?? '';
			$normalized[ $field ] = is_scalar( $value ) ? (string) $value : '';
		}
		return $normalized;
	}
}
