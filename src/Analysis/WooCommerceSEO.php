<?php
/** @package WWBSEOMA */
namespace WildWebBuilder\SEOMaster\Analysis;
use WildWebBuilder\SEOMaster\Core\Meta;

final class WooCommerceSEO {
	public function __construct( private Meta $meta ) {}
	public function active(): bool { return function_exists( 'wc_get_products' ) && post_type_exists( 'product' ); }
	public function report( int $page = 1, int $perPage = 30, string $filter = 'all' ): array {
		if ( ! $this->active() ) { return array( 'active' => false, 'items' => array(), 'total' => 0, 'pages' => 0, 'summary' => array() ); }
		$result = wc_get_products( array( 'status' => 'publish', 'limit' => min( 50, max( 1, $perPage ) ), 'page' => max( 1, $page ), 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC' ) );
		$items = array();
		foreach ( (array) $result->products as $product ) {
			$item = $this->inspect( $product );
			if ( $filter === 'attention' && empty( $item['issues'] ) ) { continue; }
			if ( $filter === 'outofstock' && $product->get_stock_status() !== 'outofstock' ) { continue; }
			$items[] = $item;
		}
		$counts = wp_count_posts( 'product' );
		return array( 'active' => true, 'items' => $items, 'total' => (int) $result->total, 'pages' => (int) $result->max_num_pages, 'summary' => array( 'published' => (int) ( $counts->publish ?? 0 ), 'shown' => count( $items ), 'variable' => count( array_filter( $items, static fn( $item ) => $item['type'] === 'variable' ) ), 'attention' => count( array_filter( $items, static fn( $item ) => ! empty( $item['issues'] ) ) ) ) );
	}
	private function inspect( object $product ): array {
		$issues = array(); $description = wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() );
		if ( ! $product->get_image_id() ) { $issues[] = __( 'Missing product image', 'wwb-seo-master' ); }
		if ( trim( $description ) === '' ) { $issues[] = __( 'Missing product description', 'wwb-seo-master' ); }
		if ( $product->get_price() === '' && ! $product->is_type( 'variable' ) ) { $issues[] = __( 'Missing price', 'wwb-seo-master' ); }
		if ( $this->meta->get( $product->get_id(), 'description' ) === '' ) { $issues[] = __( 'Missing custom SEO description', 'wwb-seo-master' ); }
		if ( ! $product->get_sku() && ! get_post_meta( $product->get_id(), '_global_unique_id', true ) && ! get_post_meta( $product->get_id(), '_gtin', true ) ) { $issues[] = __( 'Missing SKU or global identifier', 'wwb-seo-master' ); }
		$categories = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $categories ) || empty( $categories ) ) { $issues[] = __( 'Missing product category', 'wwb-seo-master' ); }
		if ( $product->is_type( 'variable' ) && empty( $product->get_children() ) ) { $issues[] = __( 'Variable product has no variations', 'wwb-seo-master' ); }
		return array( 'id' => $product->get_id(), 'name' => $product->get_name(), 'type' => $product->get_type(), 'stock' => $product->get_stock_status(), 'score' => max( 0, 100 - ( count( $issues ) * 14 ) ), 'issues' => $issues, 'edit' => get_edit_post_link( $product->get_id(), 'raw' ), 'view' => get_permalink( $product->get_id() ) );
	}
}
