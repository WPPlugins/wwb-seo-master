<?php
/**
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\AI;

use WildWebBuilder\SEOMaster\Core\Capabilities;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\SearchConsole;

final class Assistant {
	public function __construct( private OpenAIClient $client, private Meta $meta, private ?SearchConsole $searchConsole = null, private ?Options $options = null ) {}

	public static function capability(): string {
		/** This capability controls access to requests billed to the site's configured AI provider. */
		return (string) apply_filters( 'wwb_seo_ai_capability', Capabilities::USE_AI );
	}

	public function ajaxAnalyze(): void {
		check_ajax_referer( 'wwb_seo_ai', 'nonce' );
		$postId = absint( $_POST['post_id'] ?? 0 );
		if ( ! $postId || ! current_user_can( self::capability() ) || ! current_user_can( 'edit_post', $postId ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot analyze this page.', 'wwb-seo-master' ) ), 403 );}
		$post = get_post( $postId );
		if ( ! $post instanceof \WP_Post ) {
			wp_send_json_error( array( 'message' => __( 'Page not found.', 'wwb-seo-master' ) ), 404 );}
		$settings = $this->client->settings();
		$usage    = $this->usage();
		if ( $usage['count'] >= (int) $settings['daily_limit'] ) {
			wp_send_json_error( array( 'message' => __( "The site's daily AI request limit has been reached.", 'wwb-seo-master' ) ), 429 );}
		$cooldown = 'wwb_seo_ai_cooldown_' . get_current_user_id();
		if ( get_transient( $cooldown ) ) {
			wp_send_json_error( array( 'message' => __( 'Please wait a few seconds before running another analysis.', 'wwb-seo-master' ) ), 429 );}
		$globalLock = 'wwb_seo_ai_global_lock';
		if ( get_transient( $globalLock ) ) {
			wp_send_json_error( array( 'message' => __( 'Another AI optimization is already running. Please wait for it to finish.', 'wwb-seo-master' ) ), 429 );}
		set_transient( $cooldown, 1, 10 );
		set_transient( $globalLock, 1, 90 );
		$content      = trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ), true ) );
		$pageUrl      = (string) get_permalink( $postId );
		$searchEvidence = $this->searchEvidence( $pageUrl );
		$competitorResearch = ! empty( $_POST['competitor_research'] );
		$analyzedMeta = array(
			'seo_title'          => $this->meta->get( $postId, 'title' ),
			'meta_description'   => $this->meta->get( $postId, 'description' ),
			'focus_phrase'       => $this->meta->get( $postId, 'focus_keyword' ),
			'social_title'       => $this->meta->get( $postId, 'og_title' ),
			'social_description' => $this->meta->get( $postId, 'og_description' ),
			'schema_type'        => $this->meta->get( $postId, 'schema_type', 'WebPage' ),
			'primary_topic'      => $this->meta->get( $postId, 'primary_topic' ),
			'search_intent'      => $this->meta->get( $postId, 'search_intent' ),
		);
		$publicName = $this->options ? trim( (string) $this->options->get( 'organization_name' ) ) : '';
		if ( '' === $publicName ) {
			$publicName = trim( (string) get_bloginfo( 'name' ) );
		}
		try {
			$result = $this->client->analyze(
				array(
					'user_id'        => get_current_user_id(),
					'site_name'      => $publicName,
					'language'       => get_locale(),
					'title'          => sanitize_text_field( $post->post_title ),
					'seo_title'      => $analyzedMeta['seo_title'],
					'description'    => $analyzedMeta['meta_description'],
					'focus'          => $analyzedMeta['focus_phrase'],
					'og_title'       => $analyzedMeta['social_title'],
					'og_description' => $analyzedMeta['social_description'],
					'schema_type'    => $analyzedMeta['schema_type'],
					'page_url'       => $pageUrl,
					'search_console_evidence' => $searchEvidence,
					'competitor_research' => $competitorResearch,
					'content'        => $content,
				),
				$competitorResearch
			);
		} finally {
			delete_transient( $globalLock );
		}
		if ( is_wp_error( $result ) ) {
			delete_transient( $cooldown );
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );}
		$result['analyzed_meta'] = $analyzedMeta;
		$this->incrementUsage( $usage );
		wp_send_json_success( $result );
	}

	private function searchEvidence( string $pageUrl ): array {
		if ( ! $this->searchConsole || ! $this->searchConsole->connected() || '' === $this->searchConsole->property() ) {
			return array();
		}
		$tracker = $this->searchConsole->keywordTracker( 28, 250 );
		if ( is_wp_error( $tracker ) ) {
			return array();
		}
		$normalize = static fn( string $url ): string => untrailingslashit( strtolower( $url ) );
		$target = $normalize( $pageUrl );
		$evidence = array();
		foreach ( (array) ( $tracker['rows'] ?? array() ) as $row ) {
			if ( $normalize( (string) ( $row['page'] ?? '' ) ) !== $target ) {
				continue;
			}
			$evidence[] = array(
				'query'           => sanitize_text_field( (string) ( $row['query'] ?? '' ) ),
				'clicks'          => (float) ( $row['clicks'] ?? 0 ),
				'impressions'     => (float) ( $row['impressions'] ?? 0 ),
				'ctr'             => (float) ( $row['ctr'] ?? 0 ),
				'position'        => (float) ( $row['position'] ?? 0 ),
				'position_change' => (float) ( $row['position_change'] ?? 0 ),
			);
			if ( count( $evidence ) >= 12 ) {
				break;
			}
		}
		return $evidence;
	}

	private function usage(): array {
		$today = gmdate( 'Y-m-d' );
		$usage = get_option( 'wwb_seo_ai_usage', array() );
		if ( ! is_array( $usage ) || ( $usage['date'] ?? '' ) !== $today ) {
			return array(
				'date'  => $today,
				'count' => 0,
			);}
		return array(
			'date'  => $today,
			'count' => absint( $usage['count'] ?? 0 ),
		);
	}

	private function incrementUsage( array $usage ): void {
		$usage['count'] = absint( $usage['count'] ?? 0 ) + 1;
		update_option( 'wwb_seo_ai_usage', $usage, false );
	}
}
