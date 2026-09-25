<?php
/**
 * CSV transfer for redirects.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class RedirectCsv {
	public function __construct( private Redirects $redirects ) {}

	public function export(): string {
		$lines = array( 'source,target,type' );
		foreach ( $this->redirects->all() as $item ) {
			$lines[] = implode( ',', array_map( array( $this, 'csvCell' ), array( (string) $item['from'], (string) $item['to'], (string) $item['code'] ) ) );
		}
		return implode( "\r\n", $lines ) . "\r\n";
	}

	public function preview( string $csv ): array|\WP_Error {
		$lines  = preg_split( '/\R/u', $csv, 1002 );
		$header = is_array( $lines ) && isset( $lines[0] ) ? str_getcsv( $lines[0], ',', '"', '\\' ) : false;
		if ( ! is_array( $header ) ) {
			return new \WP_Error( 'csv_empty', __( 'The CSV file is empty.', 'wwb-seo-master' ) );
		}
		$header = array_map( static fn( $value ) => sanitize_key( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $value ) ), $header );
		$sourceIndex = array_search( 'source', $header, true );
		$targetIndex = array_search( 'target', $header, true );
		$typeIndex   = array_search( 'type', $header, true );
		if ( false === $sourceIndex || false === $targetIndex ) {
			return new \WP_Error( 'csv_header', __( 'CSV headers must include source and target. Type is optional.', 'wwb-seo-master' ) );
		}
		$rows = array();
		foreach ( array_slice( $lines, 1, 1000 ) as $line ) {
			$columns = str_getcsv( $line, ',', '"', '\\' );
			if ( ! is_array( $columns ) || count( array_filter( $columns, static fn( $value ) => trim( (string) $value ) !== '' ) ) === 0 ) {
				continue;
			}
			$source = sanitize_text_field( (string) ( $columns[ $sourceIndex ] ?? '' ) );
			$target = esc_url_raw( (string) ( $columns[ $targetIndex ] ?? '' ) );
			$type   = false !== $typeIndex ? absint( $columns[ $typeIndex ] ?? 301 ) : 301;
			$type   = in_array( $type, array( 301, 302, 307, 308 ), true ) ? $type : 301;
			$error  = $this->validate( $source, $target );
			$rows[] = compact( 'source', 'target', 'type', 'error' );
		}
		return $rows;
	}

	public function apply( array $rows ): array {
		$result = array( 'imported' => 0, 'skipped' => 0 );
		foreach ( array_slice( $rows, 0, 1000 ) as $row ) {
			if ( ! is_array( $row ) || ! empty( $row['error'] ) ) {
				++$result['skipped'];
				continue;
			}
			$added = $this->redirects->add( (string) ( $row['source'] ?? '' ), (string) ( $row['target'] ?? '' ), absint( $row['type'] ?? 301 ), array( 'source' => 'csv' ) );
			if ( is_wp_error( $added ) ) {
				++$result['skipped'];
			} else {
				++$result['imported'];
			}
		}
		return $result;
	}

	private function validate( string $source, string $target ): string {
		$sourcePath = (string) wp_parse_url( $source, PHP_URL_PATH );
		$targetHost = (string) wp_parse_url( $target, PHP_URL_HOST );
		$homeHost   = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( $sourcePath === '' || ! str_starts_with( $sourcePath, '/' ) || $target === '' ) {
			return __( 'Missing or invalid source/target.', 'wwb-seo-master' );
		}
		if ( $targetHost !== '' && strcasecmp( $targetHost, $homeHost ) !== 0 ) {
			return __( 'External targets are not allowed.', 'wwb-seo-master' );
		}
		if ( untrailingslashit( $sourcePath ) === untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) ) ) {
			return __( 'Source and target are identical.', 'wwb-seo-master' );
		}
		return '';
	}

	private function csvCell( string $value ): string {
		return '"' . str_replace( '"', '""', str_replace( array( "\r", "\n" ), '', $value ) ) . '"';
	}
}
