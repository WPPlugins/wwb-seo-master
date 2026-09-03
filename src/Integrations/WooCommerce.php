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

namespace WildWebBuilder\SEOMaster\Integrations;

final class WooCommerce {
	public function register(): void {
		add_filter( 'wwb_seo_schema_graph', array( $this, 'schema' ), 10, 2 ); }

	public function schema( array $schema, int $postId ): array {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) || get_post_type( $postId ) !== 'product' ) {
			return $schema;}
		$product = wc_get_product( $postId );
		if ( ! $product ) {
			return $schema;}
		$short_description = $product->get_short_description();
		$node              = array(
			'@type'       => 'Product',
			'@id'         => get_permalink( $postId ) . '#product',
			'name'        => $product->get_name(),
			'description' => wp_strip_all_tags( $short_description ? $short_description : $product->get_description() ),
			'url'         => get_permalink( $postId ),
			'sku'         => $product->get_sku(),
		);
		$image             = wp_get_attachment_image_url( $product->get_image_id(), 'full' );
		if ( $image ) {
			$node['image'] = $image;}
		if ( $product->is_in_stock() ) {
			$node['offers'] = array(
				'@type'         => 'Offer',
				'url'           => get_permalink( $postId ),
				'priceCurrency' => get_woocommerce_currency(),
				'price'         => (string) $product->get_price(),
				'availability'  => 'https://schema.org/InStock',
			);
		} else {
			$node['offers'] = array(
				'@type'         => 'Offer',
				'url'           => get_permalink( $postId ),
				'priceCurrency' => get_woocommerce_currency(),
				'price'         => (string) $product->get_price(),
				'availability'  => 'https://schema.org/OutOfStock',
			);
		}
		$replaced = false;
		foreach ( $schema['@graph'] ?? array() as $index => $existing ) {
			if ( is_array( $existing ) && ( ( $existing['@id'] ?? '' ) === $node['@id'] || ( $existing['@type'] ?? '' ) === 'Product' ) ) {
				$schema['@graph'][ $index ] = $node;
				$replaced                   = true;
				break;
			}
		}
		if ( ! $replaced ) {
			$schema['@graph'][] = $node;}
		foreach ( $schema['@graph'] ?? array() as $index => $existing ) {
			if ( is_array( $existing ) && ( $existing['@type'] ?? '' ) === 'WebPage' ) {
				$schema['@graph'][ $index ]['mainEntity'] = array( '@id' => $node['@id'] );
				break;}
		}
		return $schema;
	}
}
