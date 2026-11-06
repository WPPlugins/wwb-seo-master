<?php
/** @package WWBSEOMA */
namespace WildWebBuilder\SEOMaster\Admin;
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The query arguments only select a validated, read-only report page and filter; no state is changed.
use WildWebBuilder\SEOMaster\Analysis\WooCommerceSEO;
use WildWebBuilder\SEOMaster\Core\Capabilities;
use WildWebBuilder\SEOMaster\Core\Options;

final class WooCommercePage {
	public function __construct( private WooCommerceSEO $analysis, private Options $options ) {}
	public function menu(): void { if ( $this->available() ) { add_submenu_page( 'wwb-seo-v4', __( 'WooCommerce SEO', 'wwb-seo-master' ), __( 'WooCommerce SEO', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-woocommerce', array( $this, 'page' ) ); } }
	public function assets( string $hook ): void { if ( $this->available() && str_contains( $hook, 'wwb-seo-woocommerce' ) ) { wp_enqueue_style( 'wwb-seo-woocommerce', plugins_url( 'assets/admin-woocommerce.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION ); } }
	private function available(): bool { return $this->options->enabled( 'woocommerce' ) && $this->analysis->active(); }
	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		$page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( ! in_array( $filter, array( 'all', 'attention', 'outofstock' ), true ) ) { $filter = 'all'; }
		$report = $this->analysis->report( $page, 30, $filter );
		echo '<div class="wrap wwb-woo"><h1 class="screen-reader-text">' . esc_html__( 'WooCommerce SEO Center', 'wwb-seo-master' ) . '</h1><section class="wwb-woo-hero"><div><small>' . esc_html__( 'WWB SEO MASTER · COMMERCE', 'wwb-seo-master' ) . '</small><h2>' . esc_html__( 'WooCommerce SEO Center', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Review product search readiness, structured data and the issues most likely to weaken product visibility.', 'wwb-seo-master' ) . '</p></div></section>';
		if ( ! $report['active'] ) { echo '<div class="wwb-woo-empty"><h2>' . esc_html__( 'WooCommerce is not active', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Install and activate WooCommerce to analyze products. Standard WWB SEO features continue to work normally.', 'wwb-seo-master' ) . '</p></div></div>'; return; }
		$summary = $report['summary'];
		echo '<div class="wwb-woo-cards"><div><strong>' . esc_html( (string) $summary['published'] ) . '</strong><span>' . esc_html__( 'published products', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $summary['attention'] ) . '</strong><span>' . esc_html__( 'shown with issues', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $summary['variable'] ) . '</strong><span>' . esc_html__( 'variable products shown', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $report['total'] ) . '</strong><span>' . esc_html__( 'products in this view', 'wwb-seo-master' ) . '</span></div></div>';
		echo '<nav class="wwb-woo-tabs">'; foreach ( array( 'all' => __( 'All products', 'wwb-seo-master' ), 'attention' => __( 'Needs attention', 'wwb-seo-master' ), 'outofstock' => __( 'Out of stock', 'wwb-seo-master' ) ) as $key => $label ) { echo '<a class="' . ( $filter === $key ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'wwb-seo-woocommerce', 'status' => $key ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $label ) . '</a>'; } echo '</nav>';
		echo '<div class="wwb-woo-table"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Product', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Readiness', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'What to review', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Action', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		foreach ( $report['items'] as $item ) { $issues = $item['issues'] ? implode( ' · ', $item['issues'] ) : __( 'Core product signals are present.', 'wwb-seo-master' ); echo '<tr><td><strong>' . esc_html( $item['name'] ) . '</strong><small>' . esc_html( ucfirst( $item['type'] ) . ' · ' . $item['stock'] ) . '</small></td><td><span class="wwb-woo-score ' . ( $item['score'] >= 85 ? 'is-good' : 'is-review' ) . '">' . esc_html( (string) $item['score'] ) . '/100</span></td><td>' . esc_html( $issues ) . '</td><td><a class="button button-primary" href="' . esc_url( (string) $item['edit'] ) . '">' . esc_html__( 'Edit product SEO', 'wwb-seo-master' ) . '</a> <a href="' . esc_url( (string) $item['view'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'wwb-seo-master' ) . '</a></td></tr>'; }
		if ( empty( $report['items'] ) ) { echo '<tr><td colspan="4">' . esc_html__( 'No products match this view.', 'wwb-seo-master' ) . '</td></tr>'; }
		echo '</tbody></table></div>';
		if ( $report['pages'] > 1 ) { echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array( 'base' => add_query_arg( array( 'page' => 'wwb-seo-woocommerce', 'status' => $filter, 'paged' => '%#%' ), admin_url( 'admin.php' ) ), 'current' => $page, 'total' => $report['pages'] ) ) ) . '</div></div>'; }
		echo '<p class="description">' . esc_html__( 'Readiness measures controllable product data, not rankings. WWB never invents reviews, prices or stock information.', 'wwb-seo-master' ) . '</p></div>';
	}
}
