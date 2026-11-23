<?php
/** Read-only WordPress Abilities API bridge. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Core;

use WildWebBuilder\SEOMaster\Analysis\LinkIntelligence;
use WildWebBuilder\SEOMaster\Analysis\TaxonomyLanguageIntelligence;
use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;

final class SEOAbilities {
	public const OPTION = 'wwb_seo_abilities';
	private const DEFAULTS = array( 'site-summary' => true, 'page-seo' => true, 'link-intelligence' => true, 'taxonomy-language' => true );

	public function __construct( private Meta $meta, private TechnicalScanner $technical, private LinkIntelligence $links, private TaxonomyLanguageIntelligence $taxonomy ) {}
	public function settings(): array { $value = get_option( self::OPTION, self::DEFAULTS ); return is_array( $value ) ? array_merge( self::DEFAULTS, array_map( 'rest_sanitize_boolean', $value ) ) : self::DEFAULTS; }
	public function save( array $values ): void { $clean = array(); foreach ( self::DEFAULTS as $key => $default ) { $clean[ $key ] = ! empty( $values[ $key ] ); } update_option( self::OPTION, $clean, false ); }
	public function registerCategory(): void { if ( function_exists( 'wp_register_ability_category' ) ) { wp_register_ability_category( 'wwb-seo', array( 'label' => __( 'WWB SEO Master', 'wwb-seo-master' ), 'description' => __( 'Permission-aware, read-only SEO evidence from this WordPress site.', 'wwb-seo-master' ) ) ); } }
	public function register(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) { return; } $enabled = $this->settings();
		$emptyInput = array( 'type' => 'object', 'properties' => array(), 'additionalProperties' => false );
		$definitions = array(
			'site-summary' => array( __( 'Get SEO site summary', 'wwb-seo-master' ), __( 'Returns the latest local technical, link and taxonomy-language evidence summary.', 'wwb-seo-master' ), fn() => $this->siteSummary(), $emptyInput ),
			'page-seo' => array( __( 'Get page SEO', 'wwb-seo-master' ), __( 'Returns saved SEO metadata and index controls for one editable post.', 'wwb-seo-master' ), fn( $input ) => $this->pageSeo( is_array( $input ) ? absint( $input['post_id'] ?? 0 ) : 0 ), array( 'type' => 'object', 'properties' => array( 'post_id' => array( 'type' => 'integer', 'minimum' => 1 ) ), 'required' => array( 'post_id' ) ) ),
			'link-intelligence' => array( __( 'Get link intelligence', 'wwb-seo-master' ), __( 'Returns the latest prioritized link findings without starting a new scan.', 'wwb-seo-master' ), fn() => $this->links->report(), $emptyInput ),
			'taxonomy-language' => array( __( 'Get taxonomy and language intelligence', 'wwb-seo-master' ), __( 'Returns the latest taxonomy and multilingual SEO findings without changing content.', 'wwb-seo-master' ), fn() => $this->taxonomy->report(), $emptyInput ),
		);
		foreach ( $definitions as $key => $definition ) { if ( empty( $enabled[ $key ] ) ) { continue; } $args = array( 'label' => $definition[0], 'description' => $definition[1], 'category' => 'wwb-seo', 'execute_callback' => $definition[2], 'permission_callback' => static fn() => current_user_can( Capabilities::VIEW_REPORTS ), 'input_schema' => $definition[3], 'meta' => array( 'public' => true, 'show_in_rest' => true, 'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ) ) ); wp_register_ability( 'wwb-seo/' . $key, $args ); }
	}
	private function siteSummary(): array { $technical = $this->technical->report(); $links = $this->links->report(); $taxonomy = $this->taxonomy->report(); return array( 'plugin_version' => WWBSEOMA_VERSION, 'technical_generated' => $technical['generated'] ?? '', 'technical_findings' => count( $technical['findings'] ?? array() ), 'link_generated' => $links['generated'], 'link_issues' => count( $links['issues'] ), 'taxonomy_language_generated' => $taxonomy['generated'], 'taxonomy_language_issues' => count( $taxonomy['issues'] ) ); }
	private function pageSeo( int $postId ): array|\WP_Error { $post = get_post( $postId ); if ( ! $post || ! current_user_can( 'edit_post', $postId ) ) { return new \WP_Error( 'wwb_seo_forbidden', __( 'The requested post is unavailable.', 'wwb-seo-master' ) ); } $fields = array(); foreach ( Meta::FIELDS as $field ) { if ( in_array( $field, array( 'schema_data', 'schema_json' ), true ) ) { continue; } $fields[ $field ] = $this->meta->get( $postId, $field ); } return array( 'post_id' => $postId, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'status' => $post->post_status, 'seo' => $fields ); }
}
