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

final class Transfer {
	public function __construct( private Options $options, private Redirects $redirects ) {}

	public function export(): string {
		return (string) wp_json_encode(
			array(
				'format'    => 'wwb-seo',
				'version'   => 1,
				'created'   => gmdate( 'c' ),
				'options'   => $this->options->all(),
				'redirects' => array_values( $this->redirects->all() ),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
	}

	public function import( string $json ): array|\WP_Error {
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || ( $data['format'] ?? '' ) !== 'wwb-seo' || (int) ( $data['version'] ?? 0 ) !== 1 ) {
			return new \WP_Error( 'invalid_import', 'The file is not a supported WWB SEO export.' );}
		$options = $this->options->sanitize( $data['options'] ?? array() );
		update_option( Options::KEY, $options, false );
		$count = 0;
		foreach ( is_array( $data['redirects'] ?? null ) ? $data['redirects'] : array() as $redirect ) {
			if ( ! is_array( $redirect ) ) {
				continue;}
			$result = $this->redirects->add( (string) ( $redirect['from'] ?? '' ), (string) ( $redirect['to'] ?? '' ), absint( $redirect['code'] ?? 301 ) );
			if ( ! is_wp_error( $result ) ) {
				++$count;}
		}
		return array( 'redirects' => $count );
	}
}
