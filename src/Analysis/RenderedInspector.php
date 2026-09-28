<?php
/** Rendered front-end HTML inspection. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Analysis;

final class RenderedInspector {
	private const MAX_BYTES = 2097152;

	public function inspectUrl( string $url ): array|\WP_Error {
		$url      = esc_url_raw( $url, array( 'http', 'https' ) );
		$siteHost = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$urlHost  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( $url === '' || $siteHost === '' || ! hash_equals( $siteHost, $urlHost ) ) {
			return new \WP_Error( 'invalid_rendered_url', __( 'Rendered inspection only accepts URLs from this website.', 'wwb-seo-master' ) );
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'redirection'         => 2,
				'limit_response_size' => self::MAX_BYTES,
				'user-agent'          => 'WWB-SEO-Master/' . WWBSEOMA_VERSION . '; ' . home_url( '/' ),
				'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$type   = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
		if ( $status < 200 || $status >= 400 ) {
			return new \WP_Error( 'rendered_http_status', sprintf( 'The rendered page returned HTTP %d.', $status ) );
		}
		if ( $type !== '' && ! str_contains( $type, 'text/html' ) && ! str_contains( $type, 'application/xhtml+xml' ) ) {
			return new \WP_Error( 'rendered_content_type', __( 'The URL did not return an HTML document.', 'wwb-seo-master' ) );
		}
		return $this->analyzeHtml( (string) wp_remote_retrieve_body( $response ), $url, $status );
	}

	public function analyzeHtml( string $html, string $url = '', int $status = 200 ): array {
		$result = array(
			'url'       => esc_url_raw( $url ),
			'status'    => $status,
			'issues'    => array(),
			'summary'   => array( 'h1' => 0, 'hidden_h1' => 0, 'titles' => 0, 'descriptions' => 0, 'canonicals' => 0, 'robots' => 0, 'schema' => 0 ),
			'inspected' => current_time( 'mysql', true ),
		);
		if ( ! class_exists( '\DOMDocument' ) || trim( $html ) === '' ) {
			$this->add( $result, 'warning', 'Rendered HTML unavailable', __( 'WWB could not parse the final HTML document.', 'wwb-seo-master' ), __( 'Open the URL and confirm that it returns a normal HTML page.', 'wwb-seo-master' ) );
			return $result;
		}
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $document->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $loaded ) {
			$this->add( $result, 'warning', 'Rendered HTML unavailable', __( 'WWB could not parse the final HTML document.', 'wwb-seo-master' ), __( 'Validate the page HTML and run the scan again.', 'wwb-seo-master' ) );
			return $result;
		}

		$xpath  = new \DOMXPath( $document );
		$styles = implode( "\n", array_map( static fn( $node ) => (string) $node->textContent, iterator_to_array( $document->getElementsByTagName( 'style' ) ) ) );
		$h1s    = iterator_to_array( $document->getElementsByTagName( 'h1' ) );
		$result['summary']['h1'] = count( $h1s );
		$h1Evidence = array();
		foreach ( $h1s as $heading ) {
			$hidden = $this->hidden( $heading, $styles );
			if ( $hidden ) { ++$result['summary']['hidden_h1']; }
			$h1Evidence[] = ( $hidden ? __( 'Hidden', 'wwb-seo-master' ) : __( 'Visible', 'wwb-seo-master' ) ) . ': “' . $this->short( $heading->textContent ) . '” (' . $this->source( $heading ) . ')';
		}
		if ( count( $h1s ) === 0 ) {
			$this->add( $result, 'warning', 'Rendered page has no H1', __( 'No H1 heading exists in the final page HTML.', 'wwb-seo-master' ), __( 'Add one clear page-level heading that describes the main content.', 'wwb-seo-master' ) );
		} elseif ( count( $h1s ) > 1 ) {
			$this->add( $result, 'warning', 'Multiple H1 headings in rendered page', implode( ' | ', $h1Evidence ), __( 'Keep the main visible H1. Remove duplicate Post Title or heading blocks from the page template instead of only hiding them with CSS.', 'wwb-seo-master' ) );
		} elseif ( $result['summary']['hidden_h1'] === 1 ) {
			$this->add( $result, 'warning', 'Only rendered H1 is hidden', $h1Evidence[0], __( 'Use a visible page-level H1. Removing a template heading is better than hiding it with CSS.', 'wwb-seo-master' ) );
		}

		$this->headingOrder( $result, $xpath );
		$titles = $document->getElementsByTagName( 'title' );
		$result['summary']['titles'] = $titles->length;
		if ( $titles->length !== 1 ) {
			$this->add( $result, 'error', 'Rendered SEO title conflict', sprintf( /* translators: %d: Number of title elements. */ __( 'The final HTML contains %d title elements.', 'wwb-seo-master' ), $titles->length ), __( 'Keep exactly one title element. Check the active theme and other SEO plugins for duplicate output.', 'wwb-seo-master' ) );
		}
		$descriptions = $xpath->query( '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]' );
		$result['summary']['descriptions'] = $descriptions ? $descriptions->length : 0;
		if ( $descriptions && $descriptions->length > 1 ) {
			$this->add( $result, 'warning', 'Duplicate rendered meta description', sprintf( /* translators: %d: Number of meta description elements. */ __( 'The final HTML contains %d meta description elements.', 'wwb-seo-master' ), $descriptions->length ), __( 'Ensure only one SEO system outputs the meta description.', 'wwb-seo-master' ) );
		}
		$canonicals = $xpath->query( '//link[contains(concat(" ",translate(normalize-space(@rel),"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")," ")," canonical ")]' );
		$result['summary']['canonicals'] = $canonicals ? $canonicals->length : 0;
		if ( $canonicals && $canonicals->length > 1 ) {
			$values = array(); foreach ( $canonicals as $node ) { $values[] = $node->getAttribute( 'href' ); }
			$this->add( $result, 'error', 'Multiple rendered canonicals', implode( ' | ', array_filter( $values ) ), __( 'Keep one canonical URL. Disable duplicate canonical output from the theme or another SEO plugin.', 'wwb-seo-master' ) );
		}
		$robots = $xpath->query( '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots"]' );
		$result['summary']['robots'] = $robots ? $robots->length : 0;
		if ( $robots && $robots->length > 1 ) {
			$values = array(); foreach ( $robots as $node ) { $values[] = strtolower( $node->getAttribute( 'content' ) ); }
			$this->add( $result, 'error', 'Multiple rendered robots directives', implode( ' | ', $values ), __( 'Output one unambiguous robots directive and remove conflicting SEO output.', 'wwb-seo-master' ) );
		}
		$schemas = $xpath->query( '//script[translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="application/ld+json"]' );
		$result['summary']['schema'] = $schemas ? $schemas->length : 0;
		if ( $schemas ) {
			foreach ( $schemas as $schema ) {
				if ( json_decode( trim( $schema->textContent ), true ) === null && json_last_error() !== JSON_ERROR_NONE ) {
					$this->add( $result, 'error', 'Invalid rendered JSON-LD', json_last_error_msg(), __( 'Correct or remove the invalid schema block. Check theme and plugin schema output.', 'wwb-seo-master' ) );
				}
			}
		}
		$ids = array();
		foreach ( $xpath->query( '//*[@id]' ) ?: array() as $node ) {
			$id = trim( $node->getAttribute( 'id' ) );
			if ( $id !== '' && isset( $ids[ $id ] ) ) { $this->add( $result, 'info', 'Duplicate rendered HTML ID', sprintf( /* translators: %s: Duplicate HTML ID. */ __( 'The ID “%s” appears more than once.', 'wwb-seo-master' ), $id ), __( 'Use unique IDs to keep anchors, labels and assistive technology reliable.', 'wwb-seo-master' ) ); break; }
			$ids[ $id ] = true;
		}
		return $result;
	}

	private function headingOrder( array &$result, \DOMXPath $xpath ): void {
		$previous = 0;
		foreach ( $xpath->query( '//h1|//h2|//h3|//h4|//h5|//h6' ) ?: array() as $heading ) {
			$level = (int) substr( strtolower( $heading->nodeName ), 1 );
			if ( $previous > 0 && $level > $previous + 1 ) {
				$this->add( $result, 'info', 'Rendered heading level skipped', sprintf( /* translators: 1: Previous heading level. 2: Current heading level. 3: Heading text. */ __( 'Heading order jumps from H%1$d to H%2$d near “%3$s”.', 'wwb-seo-master' ), $previous, $level, $this->short( $heading->textContent ) ), __( 'Use heading levels to describe content hierarchy, not visual size.', 'wwb-seo-master' ) );
				break;
			}
			$previous = $level;
		}
	}

	private function hidden( \DOMElement $element, string $styles ): bool {
		$elementClass = strtolower( $element->getAttribute( 'class' ) );
		for ( $node = $element; $node instanceof \DOMElement; $node = $node->parentNode ) {
			$style = strtolower( preg_replace( '/\s+/', '', $node->getAttribute( 'style' ) ) ?? '' );
			$class = strtolower( $node->getAttribute( 'class' ) );
			if ( $node->hasAttribute( 'hidden' ) || strtolower( $node->getAttribute( 'aria-hidden' ) ) === 'true' || str_contains( $style, 'display:none' ) || str_contains( $style, 'visibility:hidden' ) || str_contains( $style, 'opacity:0' ) || preg_match( '/(?:^|\s)(?:hidden|screen-reader-text|visually-hidden|sr-only)(?:\s|$)/', $class ) ) {
				return true;
			}
			if ( str_contains( $elementClass, 'wp-block-post-title' ) && ( str_contains( $class, 'hide-page-title' ) || str_contains( $class, 'title-hidden' ) ) ) { return true; }
		}
		$class = trim( $elementClass );
		$id    = trim( $element->getAttribute( 'id' ) );
		$selectors = array( strtolower( $element->nodeName ) );
		foreach ( preg_split( '/\s+/', $class ) ?: array() as $name ) { if ( $name !== '' ) { $selectors[] = '.' . preg_quote( $name, '/' ); } }
		if ( $id !== '' ) { $selectors[] = '#' . preg_quote( $id, '/' ); }
		foreach ( $selectors as $selector ) {
			if ( preg_match( '/(?:^|[},\s])' . $selector . '[^{]*\{[^}]*?(?:display\s*:\s*none|visibility\s*:\s*hidden|opacity\s*:\s*0)(?:\s*!important)?[^}]*\}/is', $styles ) ) { return true; }
		}
		return false;
	}

	private function source( \DOMElement $element ): string {
		$class = $element->getAttribute( 'class' );
		if ( str_contains( $class, 'wp-block-post-title' ) ) { return __( 'theme/template Post Title block', 'wwb-seo-master' ); }
		if ( str_contains( $class, 'elementor-' ) ) { return __( 'Elementor content', 'wwb-seo-master' ); }
		if ( str_contains( $class, 'wp-block-' ) ) { return __( 'WordPress block content', 'wwb-seo-master' ); }
		$id = $element->getAttribute( 'id' );
		return $id !== '' ? '#' . sanitize_html_class( $id ) : __( 'rendered page content', 'wwb-seo-master' );
	}

	private function short( string $value ): string {
		$value = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $value ) ) ?? '' );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 100 ) : substr( $value, 0, 100 );
	}

	private function add( array &$result, string $severity, string $type, string $message, string $recommendation ): void {
		$key = md5( $severity . '|' . $type . '|' . $message );
		$result['issues'][ $key ] = compact( 'severity', 'type', 'message', 'recommendation' );
	}
}
