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

final class NotFoundMonitor {
	public const KEY = 'wwb_seo_v4_404s';

	public function __construct( private Options $options ) {}

	public function log(): void {
		if ( ! $this->options->enabled( 'monitor_404' ) || ! is_404() || is_admin() ) {
			return; }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Query data is discarded; the parsed path is normalized and sanitized below.
		$request  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path     = (string) wp_parse_url( $request, PHP_URL_PATH );
		$url      = esc_url_raw( home_url( $path ? $path : '/' ) );
		$throttle = 'wwb_seo_404_write_' . md5( $url );
		if ( get_transient( $throttle ) !== false ) {
			return;}
		set_transient( $throttle, 1, MINUTE_IN_SECONDS );
		$items         = $this->all();
		$key           = md5( $url );
		$items[ $key ] = array(
			'url'       => $url,
			'hits'      => absint( $items[ $key ]['hits'] ?? 0 ) + 1,
			'last_seen' => current_time( 'mysql' ),
		);
		if ( count( $items ) > 300 ) {
			$items = array_slice( $items, -300, null, true ); }
		update_option( self::KEY, $items, false );
	}

	public function all(): array {
		$items = get_option( self::KEY, array() );
		return is_array( $items ) ? $items : array();
	}

	public function clear(): void {
		delete_option( self::KEY ); }
}
