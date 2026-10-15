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

final class SmartFinisher {
	public const SNAPSHOT = '_wwb_seo_finisher_snapshot';

	public function __construct( private Meta $meta, private Analyzer $analyzer, private ContentDocument $documents ) {}

	public function recommendation( \WP_Post $post ): array {
		$document  = $this->documents->fromPost( $post );
		$checks    = $this->analyzer->analyze( $post );
		$score     = $this->analyzer->score( $checks );
		$failed    = array_values( array_filter( $checks, static fn( $check )=>empty( $check['passed'] ) ) );
		$postTitle = trim( wp_strip_all_tags( get_the_title( $post ) ) );
		$focus     = $this->meta->get( $post->ID, 'focus_keyword' );
		if ( $focus === '' ) {
			$focus = $this->focus( $document, $postTitle );}
		$currentTitle       = $this->meta->get( $post->ID, 'title', $postTitle );
		$description        = $this->description( $document['plain'], (string) get_the_excerpt( $post ) );
		$currentDescription = $this->meta->get( $post->ID, 'description' );
		$safeTitle          = $this->title( $currentTitle !== '' ? $currentTitle : $postTitle, 60 );
		$recommendedTitle   = $this->focusTitle( $postTitle, $focus );
		$benefit            = $this->firstHeading( $document, $postTitle );
		$maximumTitle       = $this->focusTitle( $benefit !== '' ? $benefit : $postTitle, $focus );
		$canonical          = get_permalink( $post );
		$image              = has_post_thumbnail( $post->ID ) ? (string) wp_get_attachment_image_url( get_post_thumbnail_id( $post->ID ), 'full' ) : $this->meta->get( $post->ID, 'og_image' );
		$base               = array(
			'focus_keyword' => $focus,
			'canonical'     => $canonical,
			'robots'        => 'index,follow',
			'schema_type'   => $post->post_type === 'post' ? 'Article' : 'WebPage',
			'og_image'      => $image,
		);
		$packages           = array(
			'safe'        => array_merge(
				$base,
				array(
					'title'          => $safeTitle,
					'description'    => $currentDescription !== '' ? $currentDescription : $description,
					'og_title'       => $this->meta->get( $post->ID, 'og_title' ),
					'og_description' => $this->meta->get( $post->ID, 'og_description' ),
				)
			),
			'recommended' => array_merge(
				$base,
				array(
					'title'          => $recommendedTitle,
					'description'    => $description,
					'og_title'       => $recommendedTitle,
					'og_description' => $description,
				)
			),
			'maximum'     => array_merge(
				$base,
				array(
					'title'          => $maximumTitle,
					'description'    => $description,
					'og_title'       => $maximumTitle,
					'og_description' => $description,
				)
			),
		);
		$wordCount          = count( $document['words'] );
		$confidence         = $wordCount >= 250 && $postTitle !== '' ? 'high' : ( $wordCount >= 80 ? 'medium' : 'low' );
		$verdict            = $score >= 80 ? __( 'Strong foundation', 'wwb-seo-master' ) : ( $score >= 50 ? __( 'Good foundation — improvements recommended', 'wwb-seo-master' ) : __( 'Important SEO work recommended', 'wwb-seo-master' ) );
		$prediction = $this->prediction( $checks, $packages['recommended'] );
		return array(
			'score'           => $score,
			'predicted_score' => $prediction['score'],
			'verdict'         => $verdict,
			'confidence'      => $confidence,
			/* translators: %d: Number of SEO checks that need attention. */
			'summary'         => sprintf( _n( '%d SEO check needs attention.', '%d SEO checks need attention.', count( $failed ), 'wwb-seo-master' ), count( $failed ) ),
			'reasons'         => array_map( static fn( $check )=> (string) $check['recommendation'], array_slice( $failed, 0, 5 ) ),
			'packages'        => $packages,
		);
	}

	/**
	 * Simulate the checks affected by a metadata package without changing the post.
	 *
	 * @return array{score:int,checks:array,remaining:array}
	 */
	public function prediction( array $checks, array $package ): array {
		foreach ( $checks as &$check ) {
			if ( $check['id'] === 'meta.title_length' ) {
				$length          = $this->length( (string) ( $package['title'] ?? '' ) );
				$check['passed'] = $length >= 35 && $length <= 60;
			} elseif ( $check['id'] === 'meta.description' ) {
				$length          = $this->length( (string) ( $package['description'] ?? '' ) );
				$check['passed'] = $length > 0;
			} elseif ( $check['id'] === 'meta.description_length' ) {
				$length          = $this->length( (string) ( $package['description'] ?? '' ) );
				$check['passed'] = $length === 0 || ( $length >= 120 && $length <= 160 );
			} elseif ( $check['id'] === 'focus.present' ) {
				$check['passed'] = (string) ( $package['focus_keyword'] ?? '' ) !== '';
			} elseif ( $check['id'] === 'focus.in_title' ) {
				$focus           = (string) ( $package['focus_keyword'] ?? '' );
				$title           = (string) ( $package['title'] ?? '' );
				$check['passed'] = $focus === '' || str_contains( $this->lower( $title ), $this->lower( $focus ) );
			}
		}
		unset( $check );
		$remaining = array_values( array_filter( $checks, static fn( $check ) => empty( $check['passed'] ) ) );
		return array( 'score' => $this->analyzer->score( $checks ), 'checks' => $checks, 'remaining' => $remaining );
	}

	public function snapshot( int $postId ): array {
		$snapshot = get_post_meta( $postId, self::SNAPSHOT, true );
		return is_array( $snapshot ) ? $snapshot : array();
	}

	public function storeSnapshot( int $postId ): void {
		$values = array();
		foreach ( array( 'focus_keyword', 'title', 'description', 'og_title', 'og_description', 'og_image', 'canonical', 'robots', 'schema_type' ) as $field ) {
			$values[ $field ] = $this->meta->get( $postId, $field );}
		update_post_meta(
			$postId,
			self::SNAPSHOT,
			array(
				'created' => current_time( 'mysql' ),
				'values'  => $values,
			)
		);
	}

	private function focus( array $document, string $fallback ): string {
		$source = (string) ( $document['h1'][0]['text'] ?? $fallback );
		$words  = preg_split( '/\s+/u', trim( $source ) );
		$words  = is_array( $words ) ? $words : array();
		return implode( ' ', array_slice( $words, 0, 6 ) );
	}

	private function description( string $plain, string $excerpt ): string {
		$value = trim( wp_strip_all_tags( $excerpt !== '' ? $excerpt : $plain ) );
		if ( $value === '' ) {
			return '';}
		$value = preg_replace( '/\s+/u', ' ', $value ) ?? $value;
		if ( $this->length( $value ) <= 160 ) {
			return $value;}
		$sentences = preg_split( '/(?<=[.!?])\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY );
		$sentences = is_array( $sentences ) ? $sentences : array();
		$complete  = '';
		foreach ( $sentences as $sentence ) {
			$candidate = $complete === '' ? $sentence : $complete . ' ' . $sentence;
			if ( $this->length( $candidate ) > 160 ) {
				break;}
			$complete = $candidate;
		}
		if ( $complete !== '' && preg_match( '/[.!?]$/u', $complete ) ) {
			return $complete;}
		$short = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 157 ) : substr( $value, 0, 157 );
		$short = preg_replace( '/\s+\S*$/u', '', $short ) ?? $short;
		return rtrim( $short, " \t\n\r\0\x0B,;:-" ) . '…';
	}

	private function focusTitle( string $title, string $focus ): string {
		$candidate = $title;
		if ( $focus !== '' && ! str_contains( $this->lower( $candidate ), $this->lower( $focus ) ) && ! $this->substantiallyOverlaps( $candidate, $focus ) ) {
			$candidate = $focus . ' — ' . $candidate;}
		return $this->title( $candidate, 60 );
	}

	private function substantiallyOverlaps( string $title, string $focus ): bool {
		$words = static function ( string $value ): array {
			$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );
			$value = trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value ) ?? $value );
			return array_values( array_unique( array_filter( preg_split( '/\s+/u', $value ) ?: array() ) ) );
		};
		$titleWords = $words( $title );
		$focusWords = $words( $focus );
		if ( $focusWords === array() ) { return true; }
		return count( array_intersect( $titleWords, $focusWords ) ) / count( $focusWords ) >= 0.6;
	}

	private function firstHeading( array $document, string $fallback ): string {
		foreach ( $document['headings'] as $heading ) {
			$text = trim( (string) ( $heading['text'] ?? '' ) );
			if ( $text !== '' && strcasecmp( $text, $fallback ) !== 0 ) {
				return $text;}
		}
		return $fallback;
	}

	private function title( string $value, int $limit ): string {
		$value = trim( preg_replace( '/\s+/u', ' ', $value ) ?? $value );
		if ( $this->length( $value ) <= $limit ) {
			return $value;}
		$short = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $limit ) : substr( $value, 0, $limit );
		return rtrim( preg_replace( '/\s+\S*$/u', '', $short ) ?? $short, " \t\n\r\0\x0B,;:-—–" );
	}

	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );}
	private function lower( string $value ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );}
}
