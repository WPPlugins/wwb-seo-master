<?php
/**
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class SecretStore {
	public function encrypt( string $value ): string {
		if ( $value === '' || ! function_exists( 'openssl_encrypt' ) ) {
			return '';}
		try {
			$iv = random_bytes( 16 );
		} catch ( \Throwable ) {
			return '';}
		$key       = $this->key();
		$encrypted = openssl_encrypt( $value, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( ! is_string( $encrypted ) ) {
			return '';}
		$mac = hash_hmac( 'sha256', $iv . $encrypted, $key, true );
		return base64_encode( $iv . $mac . $encrypted );
	}

	public function decrypt( string $value ): string {
		if ( $value === '' || ! function_exists( 'openssl_decrypt' ) ) {
			return '';}
		$decoded = base64_decode( $value, true );
		if ( ! is_string( $decoded ) || strlen( $decoded ) < 49 ) {
			return '';}
		$key       = $this->key();
		$iv        = substr( $decoded, 0, 16 );
		$mac       = substr( $decoded, 16, 32 );
		$encrypted = substr( $decoded, 48 );
		if ( ! hash_equals( $mac, hash_hmac( 'sha256', $iv . $encrypted, $key, true ) ) ) {
			return '';}
		$plain = openssl_decrypt( $encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return is_string( $plain ) ? $plain : '';
	}

	private function key(): string {
		$material = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' );
		return hash( 'sha256', $material, true );
	}
}
