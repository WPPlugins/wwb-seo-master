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

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Explicit administrator cache clearing must remove a bounded plugin-owned transient prefix immediately.

final class SearchConsole {
	public const CREDENTIALS = 'wwb_seo_search_console_credentials';
	public const TOKENS      = 'wwb_seo_search_console_tokens';
	public const PROPERTY    = 'wwb_seo_search_console_property';
	public const RANK_HISTORY = 'wwb_seo_search_console_rank_history';
	private const SCOPE      = 'https://www.googleapis.com/auth/webmasters.readonly';

	public function redirectUri(): string {
		return admin_url( 'admin-post.php?action=wwb_seo_search_console_callback' );
	}

	public function configured(): bool {
		$credentials = $this->credentials();
		return $credentials['client_id'] !== '' && $credentials['client_secret'] !== '';
	}

	public function connected(): bool {
		$tokens = $this->tokens();
		return $tokens['access_token'] !== '' || $tokens['refresh_token'] !== '';
	}

	public function credentials(): array {
		$stored = get_option( self::CREDENTIALS, array() );
		if ( ! is_array( $stored ) ) {
			return array(
				'client_id'     => '',
				'client_secret' => '',
			);}
		return array(
			'client_id'     => sanitize_text_field( (string) ( $stored['client_id'] ?? '' ) ),
			'client_secret' => $this->decrypt( (string) ( $stored['client_secret'] ?? '' ) ),
		);
	}

	public function saveCredentials( string $clientId, string $clientSecret ): bool {
		$current   = $this->credentials();
		$secret    = trim( $clientSecret ) !== '' ? trim( $clientSecret ) : $current['client_secret'];
		$encrypted = $this->encrypt( $secret );
		if ( trim( $clientId ) === '' || $secret === '' || $encrypted === '' ) {
			return false;}
		update_option(
			self::CREDENTIALS,
			array(
				'client_id'     => sanitize_text_field( trim( $clientId ) ),
				'client_secret' => $encrypted,
			),
			false
		);
		return true;
	}

	public function authorizationUrl(): string|\WP_Error {
		$credentials = $this->credentials();
		if ( $credentials['client_id'] === '' || $credentials['client_secret'] === '' ) {
			return new \WP_Error( 'not_configured', __( 'Save the Google OAuth client ID and secret first.', 'wwb-seo-master' ) );
		}
		return add_query_arg(
			array(
				'client_id'              => $credentials['client_id'],
				'redirect_uri'           => $this->redirectUri(),
				'response_type'          => 'code',
				'scope'                  => self::SCOPE,
				'access_type'            => 'offline',
				'prompt'                 => 'consent',
				'include_granted_scopes' => 'true',
				'state'                  => wp_create_nonce( 'wwb_seo_search_console_oauth' ),
			),
			'https://accounts.google.com/o/oauth2/v2/auth'
		);
	}

	public function exchangeCode( string $code ): bool|\WP_Error {
		$credentials = $this->credentials();
		if ( $credentials['client_id'] === '' || $credentials['client_secret'] === '' ) {
			return new \WP_Error( 'not_configured', __( 'Save the Google OAuth client ID and secret first.', 'wwb-seo-master' ) );}
		$response = wp_safe_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'timeout'             => 20,
				'redirection'         => 0,
				'reject_unsafe_urls'  => true,
				'limit_response_size' => 1048576,
				'body'                => array(
					'code'          => $code,
					'client_id'     => $credentials['client_id'],
					'client_secret' => $credentials['client_secret'],
					'redirect_uri'  => $this->redirectUri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);
		$data     = $this->responseData( $response );
		if ( is_wp_error( $data ) ) {
			return $data;}
		if ( empty( $data['access_token'] ) ) {
			return new \WP_Error( 'oauth_token', __( 'Google did not return an access token.', 'wwb-seo-master' ) );}
		$this->storeTokens( $data );
		return true;
	}

	public function disconnect(): void {
		delete_option( self::TOKENS );
		delete_option( self::PROPERTY );
		delete_option( self::RANK_HISTORY );
		$this->clearCache();
	}

	public function property(): string {
		return sanitize_text_field( (string) get_option( self::PROPERTY, '' ) );
	}

	public function setProperty( string $property ): bool|\WP_Error {
		$sites = $this->sites();
		if ( is_wp_error( $sites ) ) {
			return $sites;}
		$allowed = array_column( $sites, 'siteUrl' );
		if ( ! in_array( $property, $allowed, true ) ) {
			return new \WP_Error( 'invalid_property', __( 'Select a Search Console property available to the connected account.', 'wwb-seo-master' ) );}
		update_option( self::PROPERTY, $property, false );
		$this->clearCache();
		return true;
	}

	public function sites(): array|\WP_Error {
		$cached = get_transient( 'wwb_seo_sc_sites' );
		if ( is_array( $cached ) ) {
			return $cached;}
		$data = $this->request( 'GET', 'https://www.googleapis.com/webmasters/v3/sites' );
		if ( is_wp_error( $data ) ) {
			return $data;}
		$sites = array();
		foreach ( is_array( $data['siteEntry'] ?? null ) ? $data['siteEntry'] : array() as $site ) {
			if ( ! is_array( $site ) || empty( $site['siteUrl'] ) ) {
				continue;}
			$sites[] = array(
				'siteUrl'         => sanitize_text_field( (string) $site['siteUrl'] ),
				'permissionLevel' => sanitize_key( (string) ( $site['permissionLevel'] ?? '' ) ),
			);
		}
		set_transient( 'wwb_seo_sc_sites', $sites, HOUR_IN_SECONDS );
		return $sites;
	}

	public function analytics( string $dimension, int $days = 28, int $limit = 10 ): array|\WP_Error {
		$days  = max( 2, min( 90, $days ) );
		$end   = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$start = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 1 ) . ' days' ) );
		return $this->analyticsRange( $dimension, $start, $end, $limit );
	}

	public function analyticsRange( string $dimension, string $start, string $end, int $limit = 10 ): array|\WP_Error {
		if ( ! in_array( $dimension, array( 'query', 'page', 'date', 'device', 'country' ), true ) ) {
			return new \WP_Error( 'invalid_dimension', __( 'Unsupported Search Console dimension.', 'wwb-seo-master' ) );}
		$property = $this->property();
		if ( $property === '' ) {
			return new \WP_Error( 'missing_property', __( 'Choose a Search Console property first.', 'wwb-seo-master' ) );}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) || $start > $end ) {
			return new \WP_Error( 'invalid_dates', __( 'Use a valid Search Console date range.', 'wwb-seo-master' ) );}
		$limit    = max( 1, min( 1000, $limit ) );
		$cacheKey = 'wwb_seo_sc_' . md5( $property . '|' . $dimension . '|' . $start . '|' . $end . '|' . $limit );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) {
			return $cached;}
		$url  = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( $property ) . '/searchAnalytics/query';
		$data = $this->request(
			'POST',
			$url,
			array(
				'startDate'       => $start,
				'endDate'         => $end,
				'dimensions'      => array( $dimension ),
				'type'            => 'web',
				'aggregationType' => 'auto',
				'rowLimit'        => $limit,
				'dataState'       => 'final',
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;}
		$rows = array();
		foreach ( is_array( $data['rows'] ?? null ) ? $data['rows'] : array() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;}
			$rows[] = array(
				'key'         => sanitize_text_field( (string) ( $row['keys'][0] ?? '' ) ),
				'clicks'      => (float) ( $row['clicks'] ?? 0 ),
				'impressions' => (float) ( $row['impressions'] ?? 0 ),
				'ctr'         => (float) ( $row['ctr'] ?? 0 ),
				'position'    => (float) ( $row['position'] ?? 0 ),
			);
		}
		set_transient( $cacheKey, $rows, HOUR_IN_SECONDS );
		return $rows;
	}

	public function totals( int $days = 28 ): array|\WP_Error {
		$rows = $this->analytics( 'date', $days, 100 );
		return is_wp_error( $rows ) ? $rows : $this->sumRows( $rows );
	}

	public function comparison( int $days = 28 ): array|\WP_Error {
		$days          = max( 2, min( 90, $days ) );
		$currentEnd    = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$currentStart  = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 1 ) . ' days' ) );
		$previousEnd   = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 2 ) . ' days' ) );
		$previousStart = gmdate( 'Y-m-d', strtotime( '-' . ( ( $days * 2 ) + 1 ) . ' days' ) );
		$current       = $this->analyticsRange( 'date', $currentStart, $currentEnd, 100 );
		if ( is_wp_error( $current ) ) {
			return $current;}
		$previous = $this->analyticsRange( 'date', $previousStart, $previousEnd, 100 );
		if ( is_wp_error( $previous ) ) {
			return $previous;}
		return array(
			'current'  => $this->sumRows( $current ),
			'previous' => $this->sumRows( $previous ),
		);
	}

	/**
	 * Return the new first-party Search Analytics discovery reports.
	 *
	 * Empty responses are deliberately marked unavailable instead of being
	 * represented as zero traffic. Google only exposes branded classification
	 * for eligible top-level properties with sufficient volume.
	 */
	public function discoveryReports( int $days = 28 ): array|\WP_Error {
		$days     = max( 2, min( 90, $days ) );
		$end      = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$start    = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 1 ) . ' days' ) );
		$branded  = $this->analyticsSpecial( array( 'brandedClassification' ), $start, $end, 'web', 10 );
		$multimodal = $this->analyticsSpecial( array( 'page' ), $start, $end, 'webMultimodal', 25 );

		if ( is_wp_error( $branded ) && is_wp_error( $multimodal ) ) {
			return $branded;
		}

		return array(
			'period_start' => $start,
			'period_end'   => $end,
			'branded'      => $this->availabilityReport( $branded ),
			'multimodal'   => $this->availabilityReport( $multimodal ),
		);
	}

	/**
	 * Query a combined set of countries or devices using Google's filterLists.
	 *
	 * @param string[] $countries ISO 3166-1 alpha-3 country codes.
	 * @param string[] $devices   DESKTOP, MOBILE and/or TABLET.
	 */
	public function filteredTotals( array $countries = array(), array $devices = array(), int $days = 28 ): array|\WP_Error {
		$countries = array_values( array_unique( array_filter( array_map( static function ( $country ) {
			$country = strtoupper( sanitize_text_field( (string) $country ) );
			return preg_match( '/^[A-Z]{3}$/', $country ) ? $country : '';
		}, $countries ) ) ) );
		$devices = array_values( array_intersect( array_unique( array_map( static fn( $device ) => strtoupper( sanitize_key( (string) $device ) ), $devices ) ), array( 'DESKTOP', 'MOBILE', 'TABLET' ) ) );
		if ( array() === $countries && array() === $devices ) {
			return new \WP_Error( 'missing_filters', __( 'Choose at least one country or device.', 'wwb-seo-master' ) );
		}
		$days  = max( 2, min( 90, $days ) );
		$end   = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$start = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 1 ) . ' days' ) );
		$lists = array();
		if ( $countries !== array() ) { $lists[] = array( 'dimension' => 'country', 'expressions' => $countries ); }
		if ( $devices !== array() ) { $lists[] = array( 'dimension' => 'device', 'expressions' => $devices ); }
		$rows = $this->analyticsSpecial( array( 'date' ), $start, $end, 'web', 100, array( array( 'groupType' => 'and', 'filterLists' => $lists ) ) );
		return is_wp_error( $rows ) ? $rows : $this->sumRows( $rows );
	}

	public function opportunities( int $days = 28, int $limit = 10 ): array|\WP_Error {
		$rows = $this->analytics( 'query', $days, 100 );
		if ( is_wp_error( $rows ) ) {
			return $rows;}
		$opportunities = array();
		foreach ( $rows as $row ) {
			$reasons = array();
			if ( $row['position'] >= 4 && $row['position'] <= 15 ) {
				$reasons[] = __( 'Ranking 4–15: strengthen content and relevant internal links.', 'wwb-seo-master' );}
			if ( $row['impressions'] >= 50 && $row['ctr'] < 0.03 ) {
				$reasons[] = __( 'High visibility but low CTR: improve the title and meta description.', 'wwb-seo-master' );}
			if ( $reasons === array() ) {
				continue;}
			$row['recommendation']    = implode( ' ', $reasons );
			$row['opportunity_score'] = $row['impressions'] * ( 16 - min( 15, max( 4, $row['position'] ) ) ) * ( 1.1 - min( 1, $row['ctr'] ) );
			$opportunities[]          = $row;
		}
		usort( $opportunities, static fn( $a, $b )=>$b['opportunity_score'] <=> $a['opportunity_score'] );
		return array_slice( $opportunities, 0, max( 1, min( 25, $limit ) ) );
	}

	public function contentDecay( int $days = 28, int $limit = 10 ): array|\WP_Error {
		$days = max( 7, min( 90, $days ) );
		$currentEnd = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$currentStart = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 1 ) . ' days' ) );
		$previousEnd = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 2 ) . ' days' ) );
		$previousStart = gmdate( 'Y-m-d', strtotime( '-' . ( ( $days * 2 ) + 1 ) . ' days' ) );
		$current = $this->analyticsRange( 'page', $currentStart, $currentEnd, 1000 );
		$previous = $this->analyticsRange( 'page', $previousStart, $previousEnd, 1000 );
		if ( is_wp_error( $current ) ) { return $current; }
		if ( is_wp_error( $previous ) ) { return $previous; }
		return array_slice( $this->contentDecayFromRows( $current, $previous ), 0, max( 1, min( 25, $limit ) ) );
	}

	public function contentDecayFromRows( array $current, array $previous ): array {
		$now = array_column( $current, null, 'key' );
		$items = array();
		foreach ( $previous as $old ) {
			$key = (string) ( $old['key'] ?? '' );
			$new = $now[ $key ] ?? array( 'clicks' => 0, 'impressions' => 0, 'position' => 0 );
			$oldClicks = (float) ( $old['clicks'] ?? 0 );
			$newClicks = (float) ( $new['clicks'] ?? 0 );
			$drop = $oldClicks > 0 ? ( $oldClicks - $newClicks ) / $oldClicks : 0;
			if ( $drop < 0.30 || ( $oldClicks < 5 && (float) ( $old['impressions'] ?? 0 ) < 100 ) ) { continue; }
			$items[] = array(
				'key'                  => $key,
				'previous_clicks'      => $oldClicks,
				'clicks'               => $newClicks,
				'previous_impressions' => (float) ( $old['impressions'] ?? 0 ),
				'impressions'          => (float) ( $new['impressions'] ?? 0 ),
				'previous_ctr'         => (float) ( $old['ctr'] ?? 0 ),
				'ctr'                  => (float) ( $new['ctr'] ?? 0 ),
				'previous_position'    => (float) ( $old['position'] ?? 0 ),
				'position'             => (float) ( $new['position'] ?? 0 ),
				'drop'                 => $drop,
			);
		}
		usort( $items, static fn( $a, $b ) => ( $b['previous_clicks'] - $b['clicks'] ) <=> ( $a['previous_clicks'] - $a['clicks'] ) );
		return $items;
	}

	public function pageMetrics( string $url, string $start, string $end ): array|\WP_Error {
		$property = $this->property();
		$url      = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( $property === '' || $url === '' ) {
			return new \WP_Error( 'missing_page', __( 'Choose a Search Console property and a valid page.', 'wwb-seo-master' ) );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) || $start > $end ) {
			return new \WP_Error( 'invalid_dates', __( 'Use a valid Search Console date range.', 'wwb-seo-master' ) );
		}
		$cacheKey = 'wwb_seo_sc_' . md5( $property . '|page-metrics|' . $url . '|' . $start . '|' . $end );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$data = $this->request(
			'POST',
			'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( $property ) . '/searchAnalytics/query',
			array(
				'startDate'             => $start,
				'endDate'               => $end,
				'dimensions'            => array( 'date' ),
				'type'                  => 'web',
				'aggregationType'       => 'byPage',
				'rowLimit'              => 100,
				'dataState'             => 'final',
				'dimensionFilterGroups' => array(
					array(
						'groupType' => 'and',
						'filters'   => array(
							array( 'dimension' => 'page', 'operator' => 'equals', 'expression' => $url ),
						),
					),
				),
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$rows    = array();
		$rawRows = is_array( $data['rows'] ?? null ) ? $data['rows'] : array();
		foreach ( $rawRows as $row ) {
			$rows[] = array(
				'clicks'      => (float) ( $row['clicks'] ?? 0 ),
				'impressions' => (float) ( $row['impressions'] ?? 0 ),
				'ctr'         => (float) ( $row['ctr'] ?? 0 ),
				'position'    => (float) ( $row['position'] ?? 0 ),
			);
		}
		$result = $this->sumRows( $rows );
		set_transient( $cacheKey, $result, HOUR_IN_SECONDS );
		return $result;
	}

	public function cannibalization( int $days = 28, int $limit = 10 ): array|\WP_Error {
		$rows = $this->analyticsDimensions( array( 'query', 'page' ), $days, 500 );
		if ( is_wp_error( $rows ) ) { return $rows; }
		return array_slice( $this->cannibalizationFromRows( $rows ), 0, max( 1, min( 25, $limit ) ) );
	}

	public function cannibalizationFromRows( array $rows ): array {
		$groups = array();
		foreach ( $rows as $row ) {
			$query = (string) ( $row['keys'][0] ?? '' );
			$page = (string) ( $row['keys'][1] ?? '' );
			if ( $query === '' || $page === '' ) { continue; }
			$groups[ $query ][ $page ] = ( $groups[ $query ][ $page ] ?? 0 ) + (float) ( $row['impressions'] ?? 0 );
		}
		$items = array();
		foreach ( $groups as $query => $pages ) {
			arsort( $pages );
			$total = array_sum( $pages );
			if ( count( $pages ) < 2 || $total < 50 ) { continue; }
			$items[] = array( 'query' => $query, 'pages' => array_slice( $pages, 0, 3, true ), 'impressions' => $total );
		}
		usort( $items, static fn( $a, $b ) => $b['impressions'] <=> $a['impressions'] );
		return $items;
	}

	/**
	 * Compare query-to-page performance across two equal finalized periods.
	 *
	 * Positive position_change means the query improved (for example 8 to 5 = +3).
	 */
	public function keywordTracker( int $days = 28, int $limit = 250 ): array|\WP_Error {
		$days          = max( 7, min( 90, $days ) );
		$limit         = max( 10, min( 500, $limit ) );
		$currentEnd    = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$currentStart  = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 1 ) . ' days' ) );
		$previousEnd   = gmdate( 'Y-m-d', strtotime( '-' . ( $days + 2 ) . ' days' ) );
		$previousStart = gmdate( 'Y-m-d', strtotime( '-' . ( ( $days * 2 ) + 1 ) . ' days' ) );
		$current       = $this->analyticsDimensionsRange( array( 'query', 'page' ), $currentStart, $currentEnd, $limit );
		if ( is_wp_error( $current ) ) {
			return $current;
		}
		$previous = $this->analyticsDimensionsRange( array( 'query', 'page' ), $previousStart, $previousEnd, $limit );
		if ( is_wp_error( $previous ) ) {
			return $previous;
		}

		$rows = $this->keywordChangesFromRows( $current, $previous );
		return array(
			'rows'            => $rows,
			'current_start'   => $currentStart,
			'current_end'     => $currentEnd,
			'previous_start'  => $previousStart,
			'previous_end'    => $previousEnd,
			'summary'         => array(
				'tracked' => count( $rows ),
				'gained'  => count( array_filter( $rows, static fn( $row ) => 'gained' === $row['status'] ) ),
				'lost'    => count( array_filter( $rows, static fn( $row ) => 'lost' === $row['status'] ) ),
				'new'     => count( array_filter( $rows, static fn( $row ) => 'new' === $row['status'] ) ),
			),
		);
	}

	public function keywordChangesFromRows( array $current, array $previous ): array {
		$now = $this->aggregateQueryPageRows( $current );
		$old = $this->aggregateQueryPageRows( $previous );
		$queries = array_unique( array_merge( array_keys( $now ), array_keys( $old ) ) );
		$items = array();
		foreach ( $queries as $query ) {
			$new = $now[ $query ] ?? null;
			$before = $old[ $query ] ?? null;
			$currentPosition = (float) ( $new['position'] ?? 0 );
			$previousPosition = (float) ( $before['position'] ?? 0 );
			$positionChange = $new && $before ? $previousPosition - $currentPosition : 0.0;
			$status = 'steady';
			if ( $new && ! $before ) {
				$status = 'new';
			} elseif ( ! $new && $before ) {
				$status = 'lost';
			} elseif ( $positionChange >= 1.0 ) {
				$status = 'gained';
			} elseif ( $positionChange <= -1.0 ) {
				$status = 'lost';
			}
			$items[] = array(
				'query'             => $query,
				'page'              => (string) ( $new['page'] ?? '' ),
				'previous_page'     => (string) ( $before['page'] ?? '' ),
				'page_changed'      => $new && $before && $new['page'] !== $before['page'],
				'clicks'            => (float) ( $new['clicks'] ?? 0 ),
				'previous_clicks'   => (float) ( $before['clicks'] ?? 0 ),
				'impressions'       => (float) ( $new['impressions'] ?? 0 ),
				'ctr'               => (float) ( $new['ctr'] ?? 0 ),
				'position'          => $currentPosition,
				'previous_position' => $previousPosition,
				'position_change'   => $positionChange,
				'status'            => $status,
			);
		}
		usort( $items, static function ( $a, $b ) {
			$priority = array( 'new' => 3, 'gained' => 2, 'lost' => 1, 'steady' => 0 );
			return ( $priority[ $b['status'] ] <=> $priority[ $a['status'] ] ) ?: ( $b['impressions'] <=> $a['impressions'] );
		} );
		return $items;
	}

	public function captureRankSnapshot( array $tracker ): void {
		if ( empty( $tracker['rows'] ) || ! is_array( $tracker['rows'] ) ) {
			return;
		}
		$history = get_option( self::RANK_HISTORY, array() );
		$history = is_array( $history ) ? $history : array();
		$key = gmdate( 'Y-m-d' ) . '|' . md5( $this->property() );
		$history[ $key ] = array(
			'captured_at' => time(),
			'property'    => $this->property(),
			'period_end'  => sanitize_text_field( (string) ( $tracker['current_end'] ?? '' ) ),
			'rows'        => array_slice( $tracker['rows'], 0, 250 ),
		);
		if ( count( $history ) > 26 ) {
			$history = array_slice( $history, -26, null, true );
		}
		update_option( self::RANK_HISTORY, $history, false );
	}

	public function rankHistoryCount(): int {
		$history = get_option( self::RANK_HISTORY, array() );
		return is_array( $history ) ? count( $history ) : 0;
	}

	private function aggregateQueryPageRows( array $rows ): array {
		$queries = array();
		foreach ( $rows as $row ) {
			$query = sanitize_text_field( (string) ( $row['keys'][0] ?? '' ) );
			$page  = esc_url_raw( (string) ( $row['keys'][1] ?? '' ), array( 'http', 'https' ) );
			if ( '' === $query || '' === $page ) {
				continue;
			}
			if ( ! isset( $queries[ $query ] ) ) {
				$queries[ $query ] = array( 'clicks' => 0.0, 'impressions' => 0.0, 'weighted_position' => 0.0, 'pages' => array() );
			}
			$impressions = max( 0.0, (float) ( $row['impressions'] ?? 0 ) );
			$queries[ $query ]['clicks'] += max( 0.0, (float) ( $row['clicks'] ?? 0 ) );
			$queries[ $query ]['impressions'] += $impressions;
			$queries[ $query ]['weighted_position'] += max( 0.0, (float) ( $row['position'] ?? 0 ) ) * $impressions;
			$queries[ $query ]['pages'][ $page ] = ( $queries[ $query ]['pages'][ $page ] ?? 0 ) + $impressions;
		}
		foreach ( $queries as &$item ) {
			arsort( $item['pages'] );
			$item['page'] = (string) array_key_first( $item['pages'] );
			$item['ctr'] = $item['impressions'] > 0 ? $item['clicks'] / $item['impressions'] : 0.0;
			$item['position'] = $item['impressions'] > 0 ? $item['weighted_position'] / $item['impressions'] : 0.0;
			unset( $item['weighted_position'], $item['pages'] );
		}
		unset( $item );
		return $queries;
	}

	private function analyticsDimensions( array $dimensions, int $days, int $limit ): array|\WP_Error {
		$end = gmdate( 'Y-m-d', strtotime( '-2 days' ) );
		$start = gmdate( 'Y-m-d', strtotime( '-' . ( max( 2, min( 90, $days ) ) + 1 ) . ' days' ) );
		return $this->analyticsDimensionsRange( $dimensions, $start, $end, $limit );
	}

	private function analyticsDimensionsRange( array $dimensions, string $start, string $end, int $limit ): array|\WP_Error {
		$allowed = array( 'query', 'page', 'date', 'device', 'country' );
		$dimensions = array_values( array_intersect( array_map( 'sanitize_key', $dimensions ), $allowed ) );
		if ( empty( $dimensions ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) || $start > $end ) {
			return new \WP_Error( 'invalid_analytics_request', __( 'Use valid Search Console dimensions and dates.', 'wwb-seo-master' ) );
		}
		$property = $this->property();
		if ( $property === '' ) { return new \WP_Error( 'missing_property', __( 'Choose a Search Console property first.', 'wwb-seo-master' ) ); }
		$limit = max( 1, min( 500, $limit ) );
		$cacheKey = 'wwb_seo_sc_' . md5( $property . '|' . implode( ',', $dimensions ) . '|' . $start . '|' . $end . '|' . $limit );
		$cached = get_transient( $cacheKey );
		if ( is_array( $cached ) ) { return $cached; }
		$data = $this->request( 'POST', 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( $property ) . '/searchAnalytics/query', array( 'startDate' => $start, 'endDate' => $end, 'dimensions' => $dimensions, 'type' => 'web', 'aggregationType' => 'auto', 'rowLimit' => $limit, 'dataState' => 'final' ) );
		if ( is_wp_error( $data ) ) { return $data; }
		$rows = array();
		foreach ( is_array( $data['rows'] ?? null ) ? $data['rows'] : array() as $row ) {
			$rows[] = array( 'keys' => array_map( 'sanitize_text_field', (array) ( $row['keys'] ?? array() ) ), 'clicks' => (float) ( $row['clicks'] ?? 0 ), 'impressions' => (float) ( $row['impressions'] ?? 0 ), 'ctr' => (float) ( $row['ctr'] ?? 0 ), 'position' => (float) ( $row['position'] ?? 0 ) );
		}
		set_transient( $cacheKey, $rows, HOUR_IN_SECONDS );
		return $rows;
	}

	private function analyticsSpecial( array $dimensions, string $start, string $end, string $type, int $limit, array $filterGroups = array() ): array|\WP_Error {
		$allowedDimensions = array( 'query', 'page', 'date', 'device', 'country', 'brandedClassification' );
		$dimensions = array_values( array_intersect( array_map( 'strval', $dimensions ), $allowedDimensions ) );
		if ( empty( $dimensions ) || ! in_array( $type, array( 'web', 'webMultimodal' ), true ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) || $start > $end ) {
			return new \WP_Error( 'invalid_analytics_request', __( 'Use valid Search Console dimensions and dates.', 'wwb-seo-master' ) );
		}
		$property = $this->property();
		if ( '' === $property ) {
			return new \WP_Error( 'missing_property', __( 'Choose a Search Console property first.', 'wwb-seo-master' ) );
		}
		$limit    = max( 1, min( 1000, $limit ) );
		$cacheKey = 'wwb_seo_sc_' . md5( $property . '|' . implode( ',', $dimensions ) . '|' . $start . '|' . $end . '|' . $type . '|' . $limit . '|' . wp_json_encode( $filterGroups ) );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$body = array(
			'startDate'       => $start,
			'endDate'         => $end,
			'dimensions'      => $dimensions,
			'type'            => $type,
			'aggregationType' => 'auto',
			'rowLimit'        => $limit,
			'dataState'       => 'final',
		);
		if ( $filterGroups !== array() ) {
			$body['dimensionFilterGroups'] = $filterGroups;
		}
		$data = $this->request( 'POST', 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( $property ) . '/searchAnalytics/query', $body );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$rows = array();
		foreach ( is_array( $data['rows'] ?? null ) ? $data['rows'] : array() as $row ) {
			if ( ! is_array( $row ) ) { continue; }
			$keys = array_map( 'sanitize_text_field', (array) ( $row['keys'] ?? array() ) );
			$rows[] = array(
				'key'         => (string) ( $keys[0] ?? '' ),
				'keys'        => $keys,
				'clicks'      => (float) ( $row['clicks'] ?? 0 ),
				'impressions' => (float) ( $row['impressions'] ?? 0 ),
				'ctr'         => (float) ( $row['ctr'] ?? 0 ),
				'position'    => (float) ( $row['position'] ?? 0 ),
			);
		}
		set_transient( $cacheKey, $rows, HOUR_IN_SECONDS );
		return $rows;
	}

	private function availabilityReport( array|\WP_Error $rows ): array {
		if ( is_wp_error( $rows ) ) {
			return array( 'status' => 'unavailable', 'rows' => array(), 'totals' => array(), 'message' => $rows->get_error_message() );
		}
		if ( array() === $rows ) {
			return array( 'status' => 'unavailable', 'rows' => array(), 'totals' => array(), 'message' => '' );
		}
		return array( 'status' => 'available', 'rows' => $rows, 'totals' => $this->sumRows( $rows ), 'message' => '' );
	}

	private function sumRows( array $rows ): array {
		$totals         = array(
			'clicks'      => 0.0,
			'impressions' => 0.0,
			'ctr'         => 0.0,
			'position'    => 0.0,
		);
		$positionWeight = 0.0;
		foreach ( $rows as $row ) {
			$totals['clicks']      += $row['clicks'];
			$totals['impressions'] += $row['impressions'];
			$totals['position']    += $row['position'] * $row['impressions'];
			$positionWeight        += $row['impressions'];
		}
		$totals['ctr']      = $totals['impressions'] > 0 ? $totals['clicks'] / $totals['impressions'] : 0;
		$totals['position'] = $positionWeight > 0 ? $totals['position'] / $positionWeight : 0;
		return $totals;
	}

	public function inspect( string $url ): array|\WP_Error {
		$url      = esc_url_raw( $url, array( 'http', 'https' ) );
		$property = $this->property();
		if ( $url === '' || $property === '' ) {
			return new \WP_Error( 'invalid_inspection', __( 'Choose a property and enter a valid URL.', 'wwb-seo-master' ) );}
		$allowed = false;
		if ( str_starts_with( $property, 'sc-domain:' ) ) {
			$propertyHost = substr( $property, 10 );
			$urlHost      = (string) wp_parse_url( $url, PHP_URL_HOST );
			$allowed      = $urlHost === $propertyHost || str_ends_with( $urlHost, '.' . $propertyHost );
		} else {
			$propertyParts = wp_parse_url( $property );
			$urlParts      = wp_parse_url( $url );
			$propertyPath  = '/' . ltrim( (string) ( $propertyParts['path'] ?? '' ), '/' );
			$propertyPath  = $propertyPath === '/' ? '/' : trailingslashit( $propertyPath );
			$urlPath       = '/' . ltrim( (string) ( $urlParts['path'] ?? '' ), '/' );
			$allowed       = is_array( $propertyParts ) && is_array( $urlParts )
				&& in_array( (string) ( $urlParts['scheme'] ?? '' ), array( 'http', 'https' ), true )
				&& strcasecmp( (string) ( $urlParts['scheme'] ?? '' ), (string) ( $propertyParts['scheme'] ?? '' ) ) === 0
				&& strcasecmp( (string) ( $urlParts['host'] ?? '' ), (string) ( $propertyParts['host'] ?? '' ) ) === 0
				&& (int) ( $urlParts['port'] ?? 0 ) === (int) ( $propertyParts['port'] ?? 0 )
				&& ( $propertyPath === '/' || str_starts_with( trailingslashit( $urlPath ), $propertyPath ) );
		}
		if ( ! $allowed ) {
			return new \WP_Error( 'outside_property', __( 'The inspection URL must belong to the selected Search Console property.', 'wwb-seo-master' ) );}
		$cacheKey = 'wwb_seo_sc_inspect_' . md5( $property . '|' . $url );
		$cached   = get_transient( $cacheKey );
		if ( is_array( $cached ) ) {
			return $cached;}
		$data = $this->request(
			'POST',
			'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect',
			array(
				'inspectionUrl' => $url,
				'siteUrl'       => $property,
				'languageCode'  => str_replace( '_', '-', get_locale() ),
			)
		);
		if ( is_wp_error( $data ) ) {
			return $data;}
		$status = is_array( $data['inspectionResult']['indexStatusResult'] ?? null ) ? $data['inspectionResult']['indexStatusResult'] : array();
		$result = array(
			'url'             => $url,
			'verdict'         => sanitize_key( (string) ( $status['verdict'] ?? 'VERDICT_UNSPECIFIED' ) ),
			'coverageState'   => sanitize_text_field( (string) ( $status['coverageState'] ?? '' ) ),
			'robotsTxtState'  => sanitize_key( (string) ( $status['robotsTxtState'] ?? '' ) ),
			'indexingState'   => sanitize_key( (string) ( $status['indexingState'] ?? '' ) ),
			'pageFetchState'  => sanitize_key( (string) ( $status['pageFetchState'] ?? '' ) ),
			'lastCrawlTime'   => sanitize_text_field( (string) ( $status['lastCrawlTime'] ?? '' ) ),
			'googleCanonical' => esc_url_raw( (string) ( $status['googleCanonical'] ?? '' ) ),
			'userCanonical'   => esc_url_raw( (string) ( $status['userCanonical'] ?? '' ) ),
		);
		set_transient( $cacheKey, $result, 6 * HOUR_IN_SECONDS );
		return $result;
	}

	public function clearCache(): void {
		global $wpdb;
		$like        = $wpdb->esc_like( '_transient_wwb_seo_sc_' ) . '%';
		$timeoutLike = $wpdb->esc_like( '_transient_timeout_wwb_seo_sc_' ) . '%';
		$optionNames = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $timeoutLike ) );
		$transients  = array();
		foreach ( $optionNames as $optionName ) {
			$prefix = str_starts_with( $optionName, '_transient_timeout_' ) ? '_transient_timeout_' : '_transient_';
			$transients[ substr( $optionName, strlen( $prefix ) ) ] = true;
		}
		foreach ( array_keys( $transients ) as $transient ) {
			delete_transient( $transient );}
	}

	private function request( string $method, string $url, array $body = array() ): array|\WP_Error {
		$token = $this->accessToken();
		if ( is_wp_error( $token ) ) {
			return $token;}
		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/json',
			),
		);
		if ( $method === 'POST' ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$args['redirection']         = 0;
		$args['reject_unsafe_urls']  = true;
		$args['limit_response_size'] = 1048576;
		return $this->responseData( wp_safe_remote_request( $url, $args ) );
	}

	private function accessToken(): string|\WP_Error {
		$tokens = $this->tokens();
		if ( $tokens['access_token'] !== '' && $tokens['expires_at'] > time() + 60 ) {
			return $tokens['access_token'];}
		if ( $tokens['refresh_token'] === '' ) {
			return new \WP_Error( 'not_connected', __( 'Connect a Google Search Console account first.', 'wwb-seo-master' ) );}
		$credentials = $this->credentials();
		$response    = wp_safe_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'timeout'             => 20,
				'redirection'         => 0,
				'reject_unsafe_urls'  => true,
				'limit_response_size' => 1048576,
				'body'                => array(
					'client_id'     => $credentials['client_id'],
					'client_secret' => $credentials['client_secret'],
					'refresh_token' => $tokens['refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);
		$data        = $this->responseData( $response );
		if ( is_wp_error( $data ) ) {
			return $data;}
		if ( empty( $data['access_token'] ) ) {
			return new \WP_Error( 'oauth_token', __( 'Google did not return an access token.', 'wwb-seo-master' ) );}
		$data['refresh_token'] = $tokens['refresh_token'];
		$this->storeTokens( $data );
		return (string) $data['access_token'];
	}

	private function responseData( mixed $response ): array|\WP_Error {
		if ( is_wp_error( $response ) ) {
			return $response;}
		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status < 200 || $status >= 300 ) {
			$message = is_array( $data ) ? (string) ( $data['error']['message'] ?? $data['error_description'] ?? __( 'Google API request failed.', 'wwb-seo-master' ) ) : __( 'Google API request failed.', 'wwb-seo-master' );
			return new \WP_Error( 'google_api', sanitize_text_field( $message ) );
		}
		return is_array( $data ) ? $data : array();
	}

	private function tokens(): array {
		$stored = get_option( self::TOKENS, array() );
		if ( ! is_array( $stored ) ) {
			return array(
				'access_token'  => '',
				'refresh_token' => '',
				'expires_at'    => 0,
			);}
		return array(
			'access_token'  => $this->decrypt( (string) ( $stored['access_token'] ?? '' ) ),
			'refresh_token' => $this->decrypt( (string) ( $stored['refresh_token'] ?? '' ) ),
			'expires_at'    => absint( $stored['expires_at'] ?? 0 ),
		);
	}

	private function storeTokens( array $data ): void {
		$current = $this->tokens();
		update_option(
			self::TOKENS,
			array(
				'access_token'  => $this->encrypt( (string) ( $data['access_token'] ?? '' ) ),
				'refresh_token' => $this->encrypt( (string) ( $data['refresh_token'] ?? $current['refresh_token'] ) ),
				'expires_at'    => time() + max( 60, absint( $data['expires_in'] ?? 3600 ) ),
			),
			false
		);
	}

	private function encrypt( string $value ): string {
		return ( new SecretStore() )->encrypt( $value );
	}

	private function decrypt( string $value ): string {
		return ( new SecretStore() )->decrypt( $value );
	}
}
