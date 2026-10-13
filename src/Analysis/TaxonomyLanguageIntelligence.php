<?php
/** Taxonomy and multilingual SEO intelligence. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\TermMeta;

final class TaxonomyLanguageIntelligence {
	public const REPORT = 'wwb_seo_taxonomy_language_intelligence';

	public function __construct( private Meta $meta, private TermMeta $terms ) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		$empty = array( 'generated' => '', 'terms' => 0, 'languages' => array(), 'provider' => 'none', 'issues' => array() );
		return is_array( $value ) ? wp_parse_args( $value, $empty ) : $empty;
	}

	public function scan(): array {
		$issues = array(); $termCount = 0; $seenTitles = array(); $seenDescriptions = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			foreach ( get_terms( array( 'taxonomy' => $taxonomy->name, 'hide_empty' => false, 'number' => 1000 ) ) as $term ) {
				if ( is_wp_error( $term ) ) { continue; } ++$termCount;
				$title = $this->terms->get( $term->term_id, 'title' ); $description = $this->terms->get( $term->term_id, 'description' ); $robots = strtolower( $this->terms->get( $term->term_id, 'robots' ) ); $canonical = $this->terms->get( $term->term_id, 'canonical' );
				$edit = get_edit_term_link( $term->term_id, $taxonomy->name ) ?: ''; $urlValue = get_term_link( $term ); $url = is_wp_error( $urlValue ) ? '' : $urlValue;
				$base = array( 'object' => $taxonomy->labels->singular_name . ': ' . $term->name, 'type' => 'taxonomy', 'edit_url' => $edit, 'url' => $url );
				if ( $title === '' ) { $issues[] = $this->issue( $base, 'review', 72, __( 'Missing taxonomy SEO title', 'wwb-seo-master' ), __( 'Add a distinctive title when this archive is intended to attract search visitors.', 'wwb-seo-master' ) ); }
				if ( $description === '' && trim( $term->description ) === '' ) { $issues[] = $this->issue( $base, 'opportunity', 52, __( 'Taxonomy archive has no description', 'wwb-seo-master' ), __( 'Explain what visitors will find here when the archive is strategically useful.', 'wwb-seo-master' ) ); }
				if ( $term->count === 0 && ! str_contains( $robots, 'noindex' ) ) { $issues[] = $this->issue( $base, 'review', 68, __( 'Empty taxonomy archive is indexable', 'wwb-seo-master' ), __( 'Add useful content, noindex the archive or remove it from public navigation.', 'wwb-seo-master' ) ); }
				if ( $canonical !== '' && $url !== '' && untrailingslashit( $canonical ) !== untrailingslashit( $url ) ) { $issues[] = $this->issue( $base, 'review', 76, __( 'Taxonomy canonical points elsewhere', 'wwb-seo-master' ), __( 'Confirm that this archive should consolidate into the selected canonical URL.', 'wwb-seo-master' ) ); }
				$this->rememberDuplicate( $seenTitles, $title, $base, 'title' ); $this->rememberDuplicate( $seenDescriptions, $description, $base, 'description' );
			}
		}
		foreach ( array( 'title' => $seenTitles, 'description' => $seenDescriptions ) as $field => $groups ) { foreach ( $groups as $items ) { if ( count( $items ) < 2 ) { continue; } foreach ( $items as $base ) { $issues[] = $this->issue( $base, 'review', 70, $field === 'title' ? __( 'Duplicate taxonomy SEO title', 'wwb-seo-master' ) : __( 'Duplicate taxonomy meta description', 'wwb-seo-master' ), __( 'Differentiate archives so each one communicates a distinct search intent.', 'wwb-seo-master' ) ); } } }

		$provider = $this->provider(); $languages = array(); $postsByTranslation = array();
		foreach ( get_posts( array( 'post_type' => array_values( get_post_types( array( 'public' => true ), 'names' ) ), 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $post ) {
			if ( $post->post_type === 'attachment' ) { continue; }
			$locale = (string) apply_filters( 'wwb_seo_post_locale', get_locale(), $post->ID ); $languages[ $locale ] = ( $languages[ $locale ] ?? 0 ) + 1;
			$canonical = $this->meta->get( $post->ID, 'canonical' ); $robots = strtolower( $this->meta->get( $post->ID, 'robots' ) );
			$base = array( 'object' => get_the_title( $post ) ?: __( '(Untitled)', 'wwb-seo-master' ), 'type' => 'content · ' . $locale, 'edit_url' => get_edit_post_link( $post->ID, 'raw' ) ?: '', 'url' => get_permalink( $post ) );
			if ( $canonical !== '' ) { $canonicalId = url_to_postid( $canonical ); if ( $canonicalId > 0 ) { $targetLocale = (string) apply_filters( 'wwb_seo_post_locale', get_locale(), $canonicalId ); if ( $targetLocale !== $locale ) { $issues[] = $this->issue( $base, 'error', 94, __( 'Canonical points to another language', 'wwb-seo-master' ), __( 'Use a self-referencing canonical for each translated page unless consolidation is intentional.', 'wwb-seo-master' ) ); } } }
			$translationKey = $this->translationKey( $post->ID ); if ( $translationKey !== '' ) { $postsByTranslation[ $translationKey ][] = array( 'locale' => $locale, 'robots' => $robots, 'base' => $base ); }
		}
		foreach ( $postsByTranslation as $variants ) { if ( count( $variants ) < 2 ) { continue; } $indexStates = array_unique( array_map( static fn( $item ) => str_contains( $item['robots'], 'noindex' ) ? 'noindex' : 'index', $variants ) ); if ( count( $indexStates ) > 1 ) { foreach ( $variants as $variant ) { $issues[] = $this->issue( $variant['base'], 'review', 82, __( 'Translation indexability is inconsistent', 'wwb-seo-master' ), __( 'Confirm whether every language version should be indexable, then align the robots settings.', 'wwb-seo-master' ) ); } } }
		usort( $issues, static fn( $a, $b ) => $b['priority'] <=> $a['priority'] ?: strcasecmp( $a['object'], $b['object'] ) );
		$report = array( 'generated' => current_time( 'mysql', true ), 'terms' => $termCount, 'languages' => $languages, 'provider' => $provider, 'issues' => $issues ); update_option( self::REPORT, $report, false ); return $report;
	}

	private function provider(): string { if ( function_exists( 'pll_get_post_translations' ) ) { return 'Polylang'; } if ( defined( 'ICL_SITEPRESS_VERSION' ) ) { return 'WPML'; } if ( defined( 'TRP_PLUGIN_VERSION' ) || defined( 'TRP_LANGUAGE' ) ) { return 'TranslatePress'; } return 'none'; }
	private function translationKey( int $postId ): string {
		if ( function_exists( 'pll_get_post_translations' ) ) { $set = pll_get_post_translations( $postId ); if ( is_array( $set ) && count( $set ) > 1 ) { sort( $set ); return 'pll:' . implode( '-', $set ); } }
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) { $type = get_post_type( $postId );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public filter supplied by WPML.
			$trid = apply_filters( 'wpml_element_trid', null, $postId, 'post_' . $type ); if ( $trid ) { return 'wpml:' . absint( $trid ); } }
		return '';
	}
	private function rememberDuplicate( array &$groups, string $value, array $base, string $field ): void { $value = trim( wp_strip_all_tags( $value ) ); if ( $value === '' ) { return; } $key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value ); $groups[ md5( $field . '|' . $key ) ][] = $base; }
	private function issue( array $base, string $state, int $priority, string $finding, string $action ): array { return array_merge( $base, compact( 'state', 'priority', 'finding', 'action' ) ); }
}
