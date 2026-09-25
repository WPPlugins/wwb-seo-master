<?php
/**
 * Search service verification metadata.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Frontend;

use WildWebBuilder\SEOMaster\Core\Options;

final class SiteVerification {
	public function __construct( private Options $options ) {}

	public function render(): void {
		if ( ! $this->options->enabled( 'metadata' ) ) { return; }
		foreach ( array(
			'google_verification' => 'google-site-verification',
			'bing_verification' => 'msvalidate.01',
			'pinterest_verification' => 'p:domain_verify',
		) as $option => $name ) {
			$value = (string) $this->options->get( $option, '' );
			if ( $value !== '' ) { echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $value ) . '">' . "\n"; }
		}
	}
}
