<?php
/** Local AI-search readiness analysis. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Options;

final class AISearchReadiness {
	public const REPORT = 'wwb_seo_ai_readiness';

	public function __construct( private Meta $meta, private Options $options ) {}

	public function report(): array {
		$value = get_option( self::REPORT, array() );
		return is_array( $value ) ? wp_parse_args( $value, array( 'generated' => '', 'score' => 0, 'site' => array(), 'items' => array(), 'summary' => array() ) ) : array( 'generated' => '', 'score' => 0, 'site' => array(), 'items' => array(), 'summary' => array() );
	}

	public function refresh(): array {
		$site = $this->siteChecks();
		$ids  = get_posts( array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ), 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids', 'orderby' => 'modified', 'order' => 'DESC', 'no_found_rows' => true, 'update_post_meta_cache' => true, 'update_post_term_cache' => false ) );
		$items = array_map( fn( $id ) => $this->page( (int) $id ), $ids );
		usort( $items, static fn( $a, $b ) => $a['score'] <=> $b['score'] );
		$average = $items === array() ? 0 : (int) round( array_sum( array_column( $items, 'score' ) ) / count( $items ) );
		$siteScore = (int) round( array_sum( array_column( $site, 'points' ) ) / max( 1, array_sum( array_column( $site, 'max' ) ) ) * 100 );
		$score = $items === array() ? $siteScore : (int) round( ( $average * .75 ) + ( $siteScore * .25 ) );
		$summary = array( 'strong' => 0, 'review' => 0, 'weak' => 0, 'pages' => count( $items ), 'limited' => count( $ids ) >= 500 );
		foreach ( $items as $item ) { ++$summary[ $item['status'] ]; }
		$report = compact( 'score', 'site', 'items', 'summary' );
		$report['generated'] = current_time( 'mysql', true );
		update_option( self::REPORT, $report, false );
		return $report;
	}

	private function siteChecks(): array {
		$name = trim( (string) $this->options->get( 'organization_name', '' ) );
		$logo = trim( (string) $this->options->get( 'organization_logo', '' ) );
		$same = (array) $this->options->get( 'organization_same_as', array() );
		return array(
			$this->check( 'identity', __( 'Public identity', 'wwb-seo-master' ), $name !== '', 20, __( 'Define the organization or person represented by the website.', 'wwb-seo-master' ) ),
			$this->check( 'logo', __( 'Entity image', 'wwb-seo-master' ), $logo !== '', 10, __( 'Add a stable logo or profile image URL to the knowledge graph settings.', 'wwb-seo-master' ) ),
			$this->check( 'profiles', __( 'Verified profiles', 'wwb-seo-master' ), count( array_filter( $same ) ) > 0, 15, __( 'Add official public profile URLs that help disambiguate the entity.', 'wwb-seo-master' ) ),
			$this->check( 'schema', __( 'Connected schema graph', 'wwb-seo-master' ), $this->options->enabled( 'schema' ), 20, __( 'Enable the connected schema graph.', 'wwb-seo-master' ) ),
			$this->check( 'llms', __( 'AI discovery file', 'wwb-seo-master' ), $this->options->enabled( 'llms_txt' ), 15, __( 'Enable the optional llms.txt discovery file.', 'wwb-seo-master' ) ),
			$this->check( 'crawler', __( 'AI search crawler access', 'wwb-seo-master' ), (string) $this->options->get( 'ai_search', 'allow' ) === 'allow', 20, __( 'Allow AI search crawlers only when that matches your publishing policy.', 'wwb-seo-master' ) ),
		);
	}

	private function page( int $postId ): array {
		$post = get_post( $postId );
		$content = $post instanceof \WP_Post ? (string) $post->post_content : '';
		$text = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
		preg_match_all( '/[\p{L}\p{N}]+/u', $text, $wordMatches );
		$words = count( $wordMatches[0] ?? array() );
		$description = $this->meta->get( $postId, 'description' );
		$topic = $this->meta->get( $postId, 'primary_topic', $this->meta->get( $postId, 'focus_keyword' ) );
		$schema = $this->meta->get( $postId, 'schema_type', 'WebPage' );
		$external = preg_match_all( '/<a\b[^>]*href=["\']https?:\/\/[^"\']+["\']/i', $content );
		$homeHost = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$internal = preg_match_all( '/<a\b[^>]*href=["\'](?:\/|https?:\/\/' . preg_quote( $homeHost, '/' ) . '(?=[:\/]))[^"\']*["\']/i', $content );
		$questions = preg_match_all( '/<h[2-4][^>]*>[^<]*(?:\?|how|what|why|when|hvordan|hva|hvorfor|når)[^<]*<\/h[2-4]>/iu', $content );
		$concise = preg_match( '/<p[^>]*>(?:\s*<[^>]+>)*[^<]{120,650}(?:<\/[^>]+>\s*)*<\/p>/iu', $content ) === 1;
		$age = $post instanceof \WP_Post ? max( 0, (int) floor( ( time() - strtotime( $post->post_modified_gmt . ' UTC' ) ) / DAY_IN_SECONDS ) ) : 0;
		$checks = array(
			$this->check( 'indexable', __( 'Indexable', 'wwb-seo-master' ), ! str_contains( $this->meta->get( $postId, 'robots' ), 'noindex' ), 15, __( 'Only evaluate AI discovery for content intended for public search.', 'wwb-seo-master' ) ),
			$this->check( 'summary', __( 'Clear search summary', 'wwb-seo-master' ), $description !== '', 10, __( 'Add an accurate meta description that summarizes the page.', 'wwb-seo-master' ) ),
			$this->check( 'topic', __( 'Defined topic and intent', 'wwb-seo-master' ), $topic !== '' && $this->meta->get( $postId, 'search_intent' ) !== '', 15, __( 'Confirm the primary topic and search intent in Keyword Map.', 'wwb-seo-master' ) ),
			$this->check( 'depth', __( 'Useful content depth', 'wwb-seo-master' ), $words >= 300, 10, __( 'Cover the subject sufficiently; do not add filler merely to increase length.', 'wwb-seo-master' ) ),
			$this->check( 'answer', __( 'Concise answer passage', 'wwb-seo-master' ), $concise, 15, __( 'Add a self-contained paragraph that directly answers the page’s main question.', 'wwb-seo-master' ) ),
			$this->check( 'questions', __( 'Question coverage', 'wwb-seo-master' ), $questions > 0, 10, __( 'Use descriptive question headings where they genuinely help readers.', 'wwb-seo-master' ) ),
			$this->check( 'evidence', __( 'Supporting references', 'wwb-seo-master' ), $external > 0, 10, __( 'Cite an authoritative primary source when the page makes factual claims.', 'wwb-seo-master' ) ),
			$this->check( 'links', __( 'Contextual internal links', 'wwb-seo-master' ), $internal > 0, 5, __( 'Connect the page to its relevant topic cluster and primary page.', 'wwb-seo-master' ) ),
			$this->check( 'schema', __( 'Specific structured data', 'wwb-seo-master' ), $schema !== '' && $schema !== 'WebPage', 5, __( 'Use a specific schema type only when it accurately describes the page.', 'wwb-seo-master' ) ),
			$this->check( 'freshness', __( 'Freshness evidence', 'wwb-seo-master' ), $age <= 365, 5, __( 'Review old factual content and update it only when something has changed.', 'wwb-seo-master' ) ),
		);
		$score = (int) round( array_sum( array_column( $checks, 'points' ) ) / 100 * 100 );
		$status = $score >= 75 ? 'strong' : ( $score >= 50 ? 'review' : 'weak' );
		return array( 'post_id' => $postId, 'title' => get_the_title( $postId ), 'url' => get_permalink( $postId ), 'edit_url' => get_edit_post_link( $postId, 'raw' ) ?: '', 'score' => $score, 'status' => $status, 'checks' => $checks, 'words' => $words, 'age' => $age );
	}

	private function check( string $id, string $label, bool $passed, int $max, string $action ): array {
		return array( 'id' => $id, 'label' => $label, 'passed' => $passed, 'points' => $passed ? $max : 0, 'max' => $max, 'action' => $action );
	}
}
