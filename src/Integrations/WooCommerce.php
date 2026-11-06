<?php
/** @package WWBSEOMA */
namespace WildWebBuilder\SEOMaster\Integrations;
use WildWebBuilder\SEOMaster\Core\Options;

/** Adds server-rendered WooCommerce product data to the shared schema graph. */
final class WooCommerce {
	public function __construct( private Options $options ) {}
	public function register(): void { if ( $this->options->enabled( 'woocommerce' ) && function_exists( 'wc_get_product' ) ) { add_filter( 'wwb_seo_schema_graph', array( $this, 'schema' ), 10, 2 ); } }
	public function schema( array $schema, int $postId ): array {
		if ( ! function_exists( 'wc_get_product' ) || get_post_type( $postId ) !== 'product' ) { return $schema; }
		$product = wc_get_product( $postId );
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) { return $schema; }
		$node = $product->is_type( 'variable' ) ? $this->variableNode( $product ) : $this->productNode( $product );
		if ( empty( $node['name'] ) ) { return $schema; }
		$graph = isset( $schema['@graph'] ) && is_array( $schema['@graph'] ) ? $schema['@graph'] : array();
		$replaced = false;
		foreach ( $graph as $index => $existing ) {
			if ( is_array( $existing ) && ( ( $existing['@id'] ?? '' ) === $node['@id'] || in_array( $existing['@type'] ?? '', array( 'Product', 'ProductGroup' ), true ) ) ) { $graph[ $index ] = $node; $replaced = true; break; }
		}
		if ( ! $replaced ) { $graph[] = $node; }
		foreach ( $graph as $index => $existing ) {
			if ( is_array( $existing ) && ( $existing['@type'] ?? '' ) === 'WebPage' ) { $graph[ $index ]['mainEntity'] = array( '@id' => $node['@id'] ); break; }
		}
		$schema['@graph'] = $graph;
		return $schema;
	}
	private function productNode( object $product ): array {
		$url = get_permalink( $product->get_id() );
		$node = array( '@type' => 'Product', '@id' => $url . '#product', 'name' => $product->get_name(), 'description' => wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ), 'url' => $url, 'sku' => $product->get_sku(), 'image' => $this->images( $product ), 'category' => $this->category( $product->get_id() ), 'offers' => $this->offer( $product, $url ) );
		$this->addIdentifier( $node, $product ); $this->addBrand( $node, $product ); $this->addRating( $node, $product );
		return $this->clean( $node );
	}
	private function variableNode( object $product ): array {
		$url = get_permalink( $product->get_id() ); $varies = array(); $variants = array();
		foreach ( $product->get_variation_attributes() as $name => $values ) { $property = $this->variationProperty( (string) $name ); if ( $property !== 'additionalProperty' ) { $varies[] = 'https://schema.org/' . $property; } }
		foreach ( array_slice( $product->get_children(), 0, 50 ) as $variationId ) {
			$variation = wc_get_product( $variationId );
			if ( ! $variation || ! $variation->is_visible() ) { continue; }
			$variant = $this->productNode( $variation ); $variant['isVariantOf'] = array( '@id' => $url . '#product' ); $variant['url'] = $variation->get_permalink(); $variant['@id'] = $variant['url'] . '#product';
			foreach ( $variation->get_attributes() as $key => $value ) { $property = $this->variationProperty( (string) $key ); if ( $property === 'additionalProperty' ) { $variant['additionalProperty'][] = $this->attributeLabel( (string) $key, (string) $value ); } else { $variant[ $property ] = $this->attributeLabel( (string) $key, (string) $value ); } }
			$variants[] = $this->clean( $variant );
		}
		$node = array( '@type' => 'ProductGroup', '@id' => $url . '#product', 'name' => $product->get_name(), 'description' => wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ), 'url' => $url, 'productGroupID' => $product->get_sku() ?: (string) $product->get_id(), 'variesBy' => array_values( array_unique( $varies ) ), 'hasVariant' => $variants, 'image' => $this->images( $product ), 'category' => $this->category( $product->get_id() ) );
		$this->addBrand( $node, $product ); $this->addRating( $node, $product ); return $this->clean( $node );
	}
	private function offer( object $product, string $url ): array {
		$price = $product->get_price(); if ( $price === '' ) { return array(); }
		$status = method_exists( $product, 'get_stock_status' ) ? $product->get_stock_status() : 'outofstock'; $map = array( 'instock' => 'InStock', 'outofstock' => 'OutOfStock', 'onbackorder' => 'BackOrder' );
		return array( '@type' => 'Offer', 'url' => $url, 'priceCurrency' => get_woocommerce_currency(), 'price' => wc_format_decimal( $price, wc_get_price_decimals() ), 'availability' => 'https://schema.org/' . ( $map[ $status ] ?? 'OutOfStock' ), 'itemCondition' => 'https://schema.org/NewCondition' );
	}
	private function images( object $product ): array { $urls = array(); foreach ( array_slice( array_unique( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ), 0, 10 ) as $id ) { $url = wp_get_attachment_image_url( $id, 'full' ); if ( $url ) { $urls[] = $url; } } return $urls; }
	private function addIdentifier( array &$node, object $product ): void {
		$id = method_exists( $product, 'get_global_unique_id' ) ? $product->get_global_unique_id() : '';
		foreach ( array( '_global_unique_id', '_gtin', '_ean' ) as $key ) { $id = $id ?: (string) get_post_meta( $product->get_id(), $key, true ); }
		if ( $id !== '' ) { $digits = preg_replace( '/\D+/', '', $id ); $node[ in_array( strlen( $digits ), array( 8, 12, 13, 14 ), true ) ? 'gtin' . strlen( $digits ) : 'mpn' ] = $id; }
	}
	private function addBrand( array &$node, object $product ): void {
		$brand = $product->get_attribute( 'pa_brand' ) ?: $product->get_attribute( 'brand' );
		if ( ! $brand && taxonomy_exists( 'product_brand' ) ) { $terms = wp_get_post_terms( $product->get_id(), 'product_brand', array( 'fields' => 'names' ) ); $brand = ! is_wp_error( $terms ) ? implode( ', ', $terms ) : ''; }
		if ( $brand ) { $node['brand'] = array( '@type' => 'Brand', 'name' => $brand ); }
	}
	private function addRating( array &$node, object $product ): void { $count = (int) $product->get_review_count(); $rating = (float) $product->get_average_rating(); if ( $count > 0 && $rating > 0 ) { $node['aggregateRating'] = array( '@type' => 'AggregateRating', 'ratingValue' => (string) $rating, 'reviewCount' => $count ); } }
	private function category( int $postId ): string { $terms = wp_get_post_terms( $postId, 'product_cat', array( 'fields' => 'names' ) ); return is_wp_error( $terms ) ? '' : implode( ' > ', $terms ); }
	private function variationProperty( string $name ): string { $name = strtolower( preg_replace( '/^attribute_|^pa_/', '', $name ) ); $map = array( 'colour' => 'color', 'color' => 'color', 'size' => 'size', 'material' => 'material', 'pattern' => 'pattern', 'age_group' => 'suggestedAge', 'gender' => 'suggestedGender' ); return $map[ $name ] ?? 'additionalProperty'; }
	private function attributeLabel( string $name, string $value ): mixed { $property = $this->variationProperty( $name ); if ( $property !== 'additionalProperty' ) { $term = taxonomy_exists( $name ) ? get_term_by( 'slug', $value, $name ) : false; return $term ? $term->name : $value; } return array( '@type' => 'PropertyValue', 'name' => wc_attribute_label( $name ), 'value' => $value ); }
	private function clean( array $value ): array { foreach ( $value as $key => $item ) { if ( is_array( $item ) ) { $item = $this->clean( $item ); } if ( $item === '' || $item === array() || $item === null ) { unset( $value[ $key ] ); } else { $value[ $key ] = $item; } } return $value; }
}
