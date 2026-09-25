<?php
/** Potential keyword cannibalization analysis. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\SearchConsole;

final class CannibalizationCenter {
	public const REPORT_OPTION = 'wwb_seo_cannibalization_report';
	public const STATE_OPTION  = 'wwb_seo_cannibalization_states';

	public function __construct( private SearchConsole $searchConsole ) {}

	public function refresh(): array {
		$cases = $this->localCases();
		$error = '';
		if ( $this->searchConsole->connected() && $this->searchConsole->property() !== '' ) {
			$remote = $this->searchConsole->cannibalization( 28, 25 );
			if ( is_wp_error( $remote ) ) {
				$error = $remote->get_error_message();
			} else {
				$cases = array_merge( $this->searchCases( $remote ), $cases );
			}
		}
		$cases = $this->unique( $cases );
		usort( $cases, static fn( $a, $b ) => ( $b['opportunity_score'] <=> $a['opportunity_score'] ) ?: strcmp( $a['query'], $b['query'] ) );
		$report = array( 'generated' => current_time( 'mysql', true ), 'cases' => array_slice( $cases, 0, 100 ), 'error' => sanitize_text_field( $error ) );
		update_option( self::REPORT_OPTION, $report, false );
		return $report;
	}

	public function report(): array {
		$value = get_option( self::REPORT_OPTION, array() );
		return is_array( $value ) ? $value : array();
	}

	public function cases(): array {
		$states = $this->states();
		$cases  = is_array( $this->report()['cases'] ?? null ) ? $this->report()['cases'] : array();
		foreach ( $cases as &$case ) {
			$state = is_array( $states[ $case['id'] ] ?? null ) ? $states[ $case['id'] ] : array();
			$case['status']        = sanitize_key( (string) ( $state['status'] ?? 'open' ) );
			$case['preferred_url'] = esc_url_raw( (string) ( $state['preferred_url'] ?? $case['suggested_url'] ?? '' ) );
		}
		unset( $case );
		return $cases;
	}

	public function update( string $id, string $status, string $preferredUrl ): bool {
		$status = sanitize_key( $status );
		if ( ! in_array( $status, array( 'open', 'monitoring', 'resolved', 'ignored' ), true ) ) { return false; }
		$known = array_column( $this->cases(), null, 'id' );
		if ( ! isset( $known[ $id ] ) ) { return false; }
		$allowed = array_column( $known[ $id ]['pages'], 'url' );
		$preferredUrl = esc_url_raw( $preferredUrl );
		if ( $preferredUrl !== '' && ! in_array( $preferredUrl, $allowed, true ) ) { return false; }
		$states = $this->states();
		$states[ $id ] = array( 'status' => $status, 'preferred_url' => $preferredUrl, 'updated' => time() );
		update_option( self::STATE_OPTION, $states, false );
		return true;
	}

	private function searchCases( array $rows ): array {
		$cases = array();
		foreach ( $rows as $row ) {
			$query = sanitize_text_field( (string) ( $row['query'] ?? '' ) );
			$pages = array();
			foreach ( is_array( $row['pages'] ?? null ) ? $row['pages'] : array() as $url => $impressions ) {
				$postId  = url_to_postid( (string) $url );
				$pages[] = array( 'url' => esc_url_raw( (string) $url ), 'post_id' => $postId, 'title' => $postId > 0 ? get_the_title( $postId ) : (string) $url, 'impressions' => (float) $impressions, 'important' => $postId > 0 && get_post_meta( $postId, Meta::PREFIX . 'cornerstone', true ) === '1' );
			}
			if ( count( $pages ) < 2 ) { continue; }
			usort( $pages, static fn( $a, $b ) => $b['impressions'] <=> $a['impressions'] );
			$total     = max( 1, (float) ( $row['impressions'] ?? array_sum( array_column( $pages, 'impressions' ) ) ) );
			$important = array_values( array_filter( $pages, static fn( $page ) => $page['important'] ) );
			$suggested = count( $important ) === 1 ? $important[0]['url'] : $pages[0]['url'];
			$share     = (float) $pages[0]['impressions'] / $total;
			$risk      = $share < 0.6 ? 'high' : 'medium';
			$cases[]   = $this->makeCase( 'search-console', $query, $pages, $total, $risk, $suggested, $risk === 'high' ? __( 'Visibility is split relatively evenly between multiple pages. Review whether they satisfy the same intent.', 'wwb-seo-master' ) : __( 'One page leads, but another page also receives meaningful visibility for the same query.', 'wwb-seo-master' ) );
		}
		return $cases;
	}

	private function localCases(): array {
		$ids = get_posts( array( 'post_type' => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ), 'post_status' => 'publish', 'posts_per_page' => 500, 'fields' => 'ids', 'no_found_rows' => true, 'update_post_meta_cache' => true, 'update_post_term_cache' => false ) );
		$groups = array();
		foreach ( $ids as $postId ) {
			$focus = trim( (string) get_post_meta( (int) $postId, Meta::PREFIX . 'focus_keyword', true ) );
			$key   = $this->normalize( $focus );
			if ( $key === '' ) { continue; }
			$groups[ $key ]['query'] = $focus;
			$groups[ $key ]['ids'][] = (int) $postId;
		}
		$cases = array();
		foreach ( $groups as $group ) {
			if ( count( $group['ids'] ) < 2 ) { continue; }
			$pages = array();
			foreach ( $group['ids'] as $postId ) {
				$pages[] = array( 'url' => get_permalink( $postId ), 'post_id' => $postId, 'title' => get_the_title( $postId ), 'impressions' => 0.0, 'important' => get_post_meta( $postId, Meta::PREFIX . 'cornerstone', true ) === '1' );
			}
			$important = array_values( array_filter( $pages, static fn( $page ) => $page['important'] ) );
			$suggested = count( $important ) === 1 ? $important[0]['url'] : '';
			$cases[] = $this->makeCase( 'focus-phrase', (string) $group['query'], $pages, 0, 'review', $suggested, __( 'These published pages use the same focus phrase. This is a planning warning, not proof that rankings are being harmed.', 'wwb-seo-master' ) );
		}
		return $cases;
	}

	private function makeCase( string $source, string $query, array $pages, float $impressions, string $risk, string $suggested, string $reason ): array {
		$urls = array_column( $pages, 'url' ); sort( $urls );
		$opportunity = $this->opportunityScore( $source, $pages, $impressions, $risk, $suggested );
		$decision    = $this->decision( $source, $pages, $impressions, $risk, $suggested );
		return array( 'id' => md5( $source . '|' . $this->normalize( $query ) . '|' . implode( '|', $urls ) ), 'source' => $source, 'query' => $query, 'pages' => $pages, 'impressions' => $impressions, 'risk' => $risk, 'score' => $opportunity, 'opportunity_score' => $opportunity, 'decision' => $decision, 'suggested_url' => $suggested, 'reason' => $reason );
	}

	/** Produce a transparent 0-100 priority score; it estimates opportunity, not ranking certainty. */
	private function opportunityScore( string $source, array $pages, float $impressions, string $risk, string $suggested ): int {
		$pagePoints = min( 15, max( 0, count( $pages ) - 1 ) * 5 );
		if ( $source !== 'search-console' ) {
			return min( 55, 25 + $pagePoints + ( $suggested === '' ? 10 : 5 ) );
		}
		$visibilityPoints = min( 35, (int) round( log10( max( 1, $impressions ) + 1 ) * 11 ) );
		$top              = (float) ( $pages[0]['impressions'] ?? 0 );
		$topShare         = $impressions > 0 ? $top / $impressions : 1;
		$splitPoints      = min( 30, (int) round( max( 0, 1 - $topShare ) * 60 ) );
		$riskPoints       = $risk === 'high' ? 15 : 8;
		return min( 100, $visibilityPoints + $splitPoints + $pagePoints + $riskPoints + ( $suggested === '' ? 5 : 0 ) );
	}

	/** Build a conservative, evidence-led next-step recommendation. */
	private function decision( string $source, array $pages, float $impressions, string $risk, string $suggested ): array {
		$important = array_values( array_filter( $pages, static fn( $page ) => ! empty( $page['important'] ) ) );
		if ( $suggested === '' ) {
			return array( 'action' => 'choose-primary', 'label' => __( 'Choose the primary page first', 'wwb-seo-master' ), 'why' => __( 'There is not enough evidence to select a safe winner automatically. Choose the page that best satisfies the main intent before changing content.', 'wwb-seo-master' ), 'steps' => array( __( 'Compare intent, conversions and content quality.', 'wwb-seo-master' ), __( 'Select the strongest page as primary.', 'wwb-seo-master' ), __( 'Then decide whether the other pages should be differentiated or consolidated.', 'wwb-seo-master' ) ) );
		}
		if ( count( $important ) === 1 ) {
			return array( 'action' => 'strengthen-primary', 'label' => __( 'Strengthen the important page', 'wwb-seo-master' ), 'why' => __( 'One competing page is already marked as important content, making it the safest primary-page candidate.', 'wwb-seo-master' ), 'steps' => array( __( 'Keep the important page as the primary result.', 'wwb-seo-master' ), __( 'Link to it from the competing pages with descriptive anchor text.', 'wwb-seo-master' ), __( 'Merge or refocus only pages that satisfy the same intent.', 'wwb-seo-master' ) ) );
		}
		$topShare = $impressions > 0 ? (float) ( $pages[0]['impressions'] ?? 0 ) / $impressions : 0;
		if ( $source === 'search-console' && $risk === 'high' ) {
			return array( 'action' => 'consolidate-or-differentiate', 'label' => __( 'Consolidate or separate the intent', 'wwb-seo-master' ), 'why' => __( 'Visibility is split between multiple pages, so search engines may lack a clear primary result.', 'wwb-seo-master' ), 'steps' => array( __( 'Confirm whether the pages answer the same search intent.', 'wwb-seo-master' ), __( 'If yes, merge the strongest material and redirect the weaker URL.', 'wwb-seo-master' ), __( 'If no, rewrite titles, headings and internal links to clarify each intent.', 'wwb-seo-master' ) ) );
		}
		/* translators: %s: Percentage of measured search visibility owned by the leading page. */
		return array( 'action' => 'protect-leader', 'label' => __( 'Protect the leading page', 'wwb-seo-master' ), 'why' => sprintf( __( 'The leading page owns approximately %s%% of measured visibility. Reinforce it before considering consolidation.', 'wwb-seo-master' ), number_format_i18n( $topShare * 100, 0 ) ), 'steps' => array( __( 'Keep the suggested page as primary.', 'wwb-seo-master' ), __( 'Point relevant internal links toward it.', 'wwb-seo-master' ), __( 'Give competing pages a narrower intent and monitor the next 28 days.', 'wwb-seo-master' ) ) );
	}

	private function unique( array $cases ): array {
		$unique = array();
		foreach ( $cases as $case ) {
			$key = $this->normalize( $case['query'] );
			if ( ! isset( $unique[ $key ] ) || $case['source'] === 'search-console' ) { $unique[ $key ] = $case; }
		}
		return array_values( $unique );
	}

	private function normalize( string $value ): string {
		$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value ) : strtolower( $value );
		return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value ) );
	}

	private function states(): array {
		$value = get_option( self::STATE_OPTION, array() );
		return is_array( $value ) ? $value : array();
	}
}
