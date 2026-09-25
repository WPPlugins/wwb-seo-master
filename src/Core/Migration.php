<?php
/**
 * WWB SEO Master
 *
 * Copyright (c) 2026 Wild Web Builder
 * https://wildwebbuilder.com
 *
 * Licensed under the GNU General Public License v2.0 or later.
 * You may redistribute and modify this software under the GPL.
 *
 * @package WWBSEOMA
 * @copyright 2026 Wild Web Builder
 * @license GPL-2.0-or-later
 */

namespace WildWebBuilder\SEOMaster\Core;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time, administrator-triggered migration queries cannot use the object API or benefit from caching.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- The AIOSEO table identifier is derived only from the escaped WordPress table prefix; WordPress 6.0 lacks the %i placeholder.
// phpcs:disable WordPress.DB.SlowDBQuery -- Migration queries are bounded, manual and intentionally inspect indexed metadata.

final class Migration {
	public const BACKUP = '_wwb_seo_v4_migration_backup';
	public const LOG    = 'wwb_seo_v4_migration_log';

	private array $sources = array(
		'aioseo'        => array(),
		'yoast'         => array(
			'title'         => '_yoast_wpseo_title',
			'description'   => '_yoast_wpseo_metadesc',
			'focus_keyword' => '_yoast_wpseo_focuskw',
			'canonical'     => '_yoast_wpseo_canonical',
		),
		'rank_math'     => array(
			'title'         => 'rank_math_title',
			'description'   => 'rank_math_description',
			'focus_keyword' => 'rank_math_focus_keyword',
			'canonical'     => 'rank_math_canonical_url',
		),
		'seopress'      => array(
			'title'         => '_seopress_titles_title',
			'description'   => '_seopress_titles_desc',
			'focus_keyword' => '_seopress_analysis_target_kw',
			'canonical'     => '_seopress_robots_canonical',
		),
		'aioseo_legacy' => array(
			'title'         => '_aioseop_title',
			'description'   => '_aioseop_description',
			'focus_keyword' => '_aioseop_keywords',
			'canonical'     => '_aioseop_custom_link',
		),
	);

	public function __construct( private Meta $meta, private ?SEORevisions $revisions = null ) {
		$this->revisions ??= new SEORevisions( $meta );
	}

	public function sources(): array {
		return array_keys( $this->sources ); }

	public function label( string $source ): string {
		return match ( $source ) {
			'aioseo'        => __( 'All in One SEO', 'wwb-seo-master' ),
			'yoast'         => __( 'Yoast SEO', 'wwb-seo-master' ),
			'rank_math'     => __( 'Rank Math', 'wwb-seo-master' ),
			'seopress'      => __( 'SEOPress', 'wwb-seo-master' ),
			'aioseo_legacy' => __( 'All in One SEO (legacy)', 'wwb-seo-master' ),
			default         => $source,
		};
	}

	public function fields( string $source ): array {
		if ( $source === 'aioseo' ) {
			return array( __( 'SEO title', 'wwb-seo-master' ), __( 'Meta description', 'wwb-seo-master' ), __( 'Focus phrase', 'wwb-seo-master' ), __( 'Canonical URL', 'wwb-seo-master' ) );
		}
		if ( ! isset( $this->sources[ $source ] ) ) {
			return array();
		}
		$labels = array(
			'title'         => __( 'SEO title', 'wwb-seo-master' ),
			'description'   => __( 'Meta description', 'wwb-seo-master' ),
			'focus_keyword' => __( 'Focus phrase', 'wwb-seo-master' ),
			'canonical'     => __( 'Canonical URL', 'wwb-seo-master' ),
		);
		return array_values( array_intersect_key( $labels, $this->sources[ $source ] ) );
	}

	public function count( string $source ): int {
		if ( ! isset( $this->sources[ $source ] ) ) {
			return 0; }
		if ( $source === 'aioseo' ) {
			global $wpdb;
			$table = esc_sql( $wpdb->prefix . 'aioseo_posts' );
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				return 0;}
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );
		}
		$metaQuery = array( 'relation' => 'OR' );
		foreach ( $this->sources[ $source ] as $sourceKey ) {
			$metaQuery[] = array(
				'key'     => $sourceKey,
				'compare' => 'EXISTS',
			);
		}
		$query = new \WP_Query(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => false,
				'meta_query'     => $metaQuery,
			)
		);
		return (int) $query->found_posts;
	}

	public function importBatch( string $source, int $offset = 0, int $limit = 100 ): array {
		if ( ! isset( $this->sources[ $source ] ) ) {
			return array(
				'processed' => 0,
				'imported'  => 0,
				'next'      => 0,
				'done'      => true,
			); }
		if ( $source === 'aioseo' ) {
			return $this->importAioseoBatch( $offset, $limit );}
		$metaQuery = array( 'relation' => 'OR' );
		foreach ( $this->sources[ $source ] as $sourceKey ) {
			$metaQuery[] = array(
				'key'     => $sourceKey,
				'compare' => 'EXISTS',
			);
		}
		$ids      = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => max( 1, min( 200, $limit ) ),
				'offset'         => max( 0, $offset ),
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => false,
				'meta_query'     => $metaQuery,
			)
		);
		$imported = 0;
		foreach ( $ids as $postId ) {
			$imported += $this->importPost( (int) $postId, $source );}
		$next     = $offset + count( $ids );
		$done     = count( $ids ) < $limit;
		$log      = get_option( self::LOG, array() );
		$previous = is_array( $log ) ? absint( $log['imported'] ?? 0 ) : 0;
		update_option(
			self::LOG,
			array(
				'source'    => $source,
				'processed' => $next,
				'imported'  => $previous + $imported,
				'updated'   => current_time( 'mysql' ),
			),
			false
		);
		return array(
			'processed' => count( $ids ),
			'imported'  => $imported,
			'next'      => $next,
			'done'      => $done,
		);
	}

	public function importPost( int $postId, string $source ): int {
		if ( ! isset( $this->sources[ $source ] ) ) {
			return 0; }
		$before = $this->revisions->snapshot( $postId );
		$backup = array();
		foreach ( Meta::FIELDS as $field ) {
			$backup[ $field ] = get_post_meta( $postId, Meta::PREFIX . $field, true );}
		$changes = 0;
		foreach ( $this->sources[ $source ] as $field => $sourceKey ) {
			$value = get_post_meta( $postId, $sourceKey, true );
			$value = $this->importableValue( $field, $value );
			if ( ! is_scalar( $value ) || trim( (string) $value ) === '' || $this->meta->get( $postId, $field ) !== '' ) {
				continue;}
			$this->meta->set( $postId, $field, (string) $value );
			++$changes;
		}
		if ( $changes > 0 && get_post_meta( $postId, self::BACKUP, true ) === '' ) {
			update_post_meta(
				$postId,
				self::BACKUP,
				array(
					'source'  => $source,
					'values'  => $backup,
					'created' => current_time( 'mysql' ),
				)
			);}
		if ( $changes > 0 ) {
			/* translators: %s: Name of the source SEO plugin. */
			$note = sprintf( __( 'Imported from %s.', 'wwb-seo-master' ), $this->label( $source ) );
			$this->revisions->record( $postId, $before, $this->revisions->snapshot( $postId ), 'migration', $note );}
		return $changes;
	}

	private function importableValue( string $field, mixed $value ): mixed {
		if ( ! is_scalar( $value ) || ! in_array( $field, array( 'title', 'description' ), true ) ) {
			return $value;
		}
		$text = (string) $value;
		if ( preg_match( '/%%[^%]+%%|%[a-z][a-z0-9_-]*%/i', $text ) ) {
			return '';
		}
		return $text;
	}

	private function importAioseoBatch( int $offset, int $limit ): array {
		global $wpdb;
		$table  = esc_sql( $wpdb->prefix . 'aioseo_posts' );
		$limit  = max( 1, min( 200, $limit ) );
		$offset = max( 0, $offset );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return array(
				'processed' => 0,
				'imported'  => 0,
				'next'      => 0,
				'done'      => true,
			);}
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT post_id,title,description,canonical_url,keyphrases FROM `{$table}` ORDER BY post_id ASC LIMIT %d OFFSET %d", $limit, $offset ), ARRAY_A );
		$imported = 0;
		foreach ( $rows as $row ) {
			$keyphrases = json_decode( (string) ( $row['keyphrases'] ?? '' ), true );
			$values     = array(
				'title'         => $row['title'] ?? '',
				'description'   => $row['description'] ?? '',
				'canonical'     => $row['canonical_url'] ?? '',
				'focus_keyword' => $keyphrases['focus']['keyphrase'] ?? '',
			);
			$imported  += $this->importValues( (int) $row['post_id'], 'aioseo', $values );
		}
		$next = $offset + count( $rows );
		$done = count( $rows ) < $limit;
		$this->recordLog( 'aioseo', $next, $imported );
		return array(
			'processed' => count( $rows ),
			'imported'  => $imported,
			'next'      => $next,
			'done'      => $done,
		);
	}

	private function importValues( int $postId, string $source, array $values ): int {
		$before = $this->revisions->snapshot( $postId );
		$backup = array();
		foreach ( Meta::FIELDS as $field ) {
			$backup[ $field ] = get_post_meta( $postId, Meta::PREFIX . $field, true );}
		$changes = 0;
		foreach ( $values as $field => $value ) {
			$value = $this->importableValue( (string) $field, $value );
			if ( ! in_array( $field, Meta::FIELDS, true ) || ! is_scalar( $value ) || trim( (string) $value ) === '' || $this->meta->get( $postId, $field ) !== '' ) {
				continue;}
			$this->meta->set( $postId, $field, (string) $value );
			++$changes;
		}
		if ( $changes > 0 && get_post_meta( $postId, self::BACKUP, true ) === '' ) {
			update_post_meta(
				$postId,
				self::BACKUP,
				array(
					'source'  => $source,
					'values'  => $backup,
					'created' => current_time( 'mysql' ),
				)
			);}
		if ( $changes > 0 ) {
			/* translators: %s: Name of the source SEO plugin. */
			$note = sprintf( __( 'Imported from %s.', 'wwb-seo-master' ), $this->label( $source ) );
			$this->revisions->record( $postId, $before, $this->revisions->snapshot( $postId ), 'migration', $note );}
		return $changes;
	}

	private function recordLog( string $source, int $processed, int $imported ): void {
		$log      = get_option( self::LOG, array() );
		$previous = is_array( $log ) ? absint( $log['imported'] ?? 0 ) : 0;
		update_option(
			self::LOG,
			array(
				'source'    => $source,
				'processed' => $processed,
				'imported'  => $previous + $imported,
				'updated'   => current_time( 'mysql' ),
			),
			false
		);
	}

	public function rollbackBatch( int $offset = 0, int $limit = 100 ): array {
		$limit = max( 1, min( 200, $limit ) );
		$ids = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => $limit + 1,
				'offset'         => max( 0, $offset ),
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'meta_key'       => self::BACKUP,
			)
		);
		$done = count( $ids ) <= $limit;
		$ids  = array_slice( $ids, 0, $limit );
		foreach ( $ids as $postId ) {
			$backup = get_post_meta( $postId, self::BACKUP, true );
			if ( ! is_array( $backup ) || ! is_array( $backup['values'] ?? null ) ) {
				continue;}
			$before = $this->revisions->snapshot( (int) $postId );
			foreach ( Meta::FIELDS as $field ) {
				$this->meta->set( (int) $postId, $field, $backup['values'][ $field ] ?? '' );}
			$this->revisions->record( (int) $postId, $before, $this->revisions->snapshot( (int) $postId ), 'restore', __( 'Restored by migration rollback.', 'wwb-seo-master' ) );
			delete_post_meta( $postId, self::BACKUP );
		}
		return array(
			'processed' => count( $ids ),
			'next'      => 0,
			'done'      => $done,
		);
	}
}
