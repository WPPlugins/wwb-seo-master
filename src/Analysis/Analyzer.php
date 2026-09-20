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

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;

final class Analyzer {
	public const CACHE = '_wwb_seo_v4_audit';

	public function __construct( private Meta $meta, private LanguageRegistry $languages, private ContentDocument $documents ) {}

	public function analyze( \WP_Post $post ): array {
		$title       = $this->meta->get( $post->ID, 'title', get_the_title( $post ) );
		$description = $this->meta->get( $post->ID, 'description' );
		$focus       = trim( $this->meta->get( $post->ID, 'focus_keyword' ) );
		$document    = $this->documents->fromPost( $post );
		$key         = md5( WWBSEOMA_VERSION . '|' . $post->post_modified_gmt . '|' . $document['html'] . '|' . $title . '|' . $description . '|' . $focus );
		$cached      = get_post_meta( $post->ID, self::CACHE, true );
		if ( is_array( $cached ) && ( $cached['key'] ?? '' ) === $key && is_array( $cached['checks'] ?? null ) ) {
			return $cached['checks']; }

		$language   = $this->languages->detect( $post->ID );
		$profile    = $this->languages->profile( $language );
		$h1         = isset( $document['h1'][0]['text'] ) ? $this->lower( $document['h1'][0]['text'] ) : '';
		$weak       = array_filter( $profile['weak_headings'] ?? array(), static fn( $phrase ) => $h1 === $phrase || str_starts_with( $h1, $phrase . ' ' ) );
		$focusLower = $this->lower( $focus );
		$plainLower = $this->lower( $document['plain'] );

		$checks = array(
			$this->check( 'meta.title_length', $this->length( $title ) >= 35 && $this->length( $title ) <= 60, 'info', $this->length( $title ), __( 'Optional review: 35–60 characters often display well, but a useful title outside this range is not automatically bad. Keep it accurate and distinctive.', 'wwb-seo-master' ) ),
			$this->check( 'meta.description', $description !== '', 'error', $this->length( $description ), __( 'Add an accurate meta description that summarizes the page and helps people decide whether to visit.', 'wwb-seo-master' ) ),
			$this->check( 'meta.description_length', $description === '' || ( $this->length( $description ) >= 120 && $this->length( $description ) <= 160 ), 'info', $this->length( $description ), __( 'Optional review: roughly 120–160 characters often fit common snippets, but search engines may show more, less or different text.', 'wwb-seo-master' ) ),
			$this->check( 'content.single_h1', count( $document['h1'] ) === 1, 'error', count( $document['h1'] ), __( 'Use exactly one descriptive H1 in the analyzed content.', 'wwb-seo-master' ) ),
			$this->check( 'content.descriptive_h1', $h1 !== '' && count( $weak ) === 0, 'warning', $h1, __( 'Replace missing or generic welcome/home wording with a descriptive heading.', 'wwb-seo-master' ) ),
			$this->check( 'content.depth', count( $document['words'] ) >= 250, 'info', count( $document['words'] ), __( 'Add useful content when the topic requires more explanation.', 'wwb-seo-master' ) ),
			$this->check( 'images.alt', $document['images']['missing_alt'] === 0, 'warning', $document['images']['missing_alt'], __( 'Add meaningful alt text to informative images.', 'wwb-seo-master' ) ),
			$this->check( 'links.internal', $document['links']['internal'] > 0, 'info', $document['links']['internal'], __( 'Add a relevant internal link when it helps the reader.', 'wwb-seo-master' ) ),
			$this->check( 'focus.present', $focus !== '', 'info', $focus, __( 'Choose a focus phrase when you want phrase-specific feedback.', 'wwb-seo-master' ) ),
			$this->check( 'focus.in_title', $focus === '' || str_contains( $this->lower( $title ), $focusLower ), 'warning', $focus, __( 'Use the focus phrase naturally in the SEO title.', 'wwb-seo-master' ) ),
			$this->check( 'focus.in_content', $focus === '' || str_contains( $plainLower, $focusLower ), 'warning', $focus, __( 'Use the focus phrase naturally in the content.', 'wwb-seo-master' ) ),
		);
		update_post_meta(
			$post->ID,
			self::CACHE,
			array(
				'key'      => $key,
				'checks'   => $checks,
				'language' => $language,
			)
		);
		return $checks;
	}

	public function invalidate( int $postId ): void {
		delete_post_meta( $postId, self::CACHE ); }

	public function score( array $checks ): int {
		$weights  = array(
			'meta.title_length'      => 0,
			'meta.description'       => 15,
			'meta.description_length' => 0,
			'content.single_h1'      => 15,
			'content.descriptive_h1' => 10,
			'content.depth'          => 0,
			'images.alt'             => 10,
			'links.internal'         => 0,
			'focus.present'          => 0,
			'focus.in_title'         => 8,
			'focus.in_content'       => 7,
		);
		$earned   = 0;
		$possible = 0;
		foreach ( $checks as $check ) {
			if ( ! is_array( $check ) ) {
				continue;}
			$weight    = $weights[ (string) ( $check['id'] ?? '' ) ] ?? 1;
			$possible += $weight;
			if ( ! empty( $check['passed'] ) ) {
				$earned += $weight;}
		}
		return $possible > 0 ? (int) round( ( $earned / $possible ) * 100 ) : 0;
	}

	private function check( string $id, bool $passed, string $severity, mixed $observed, string $recommendation ): array {
		$labels = array(
			'meta.title_length'      => __( 'SEO title length', 'wwb-seo-master' ),
			'meta.description'       => __( 'Meta description present', 'wwb-seo-master' ),
			'meta.description_length' => __( 'Meta description display length', 'wwb-seo-master' ),
			'content.single_h1'      => __( 'One main heading', 'wwb-seo-master' ),
			'content.descriptive_h1' => __( 'Descriptive main heading', 'wwb-seo-master' ),
			'content.depth'          => __( 'Useful content depth', 'wwb-seo-master' ),
			'images.alt'             => __( 'Image alternative text', 'wwb-seo-master' ),
			'links.internal'         => __( 'Helpful internal links', 'wwb-seo-master' ),
			'focus.present'          => __( 'Focus phrase selected', 'wwb-seo-master' ),
			'focus.in_title'         => __( 'Focus phrase in SEO title', 'wwb-seo-master' ),
			'focus.in_content'       => __( 'Focus phrase in content', 'wwb-seo-master' ),
		);
		$label  = $labels[ $id ] ?? $id;
		return compact( 'id', 'label', 'passed', 'severity', 'observed', 'recommendation' );
	}

	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
	}

	private function lower( string $value ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );
	}
}
