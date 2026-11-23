<?php
/** Entity and Topical Authority admin experience. @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- GET values filter an authorized, read-only report.

use WildWebBuilder\SEOMaster\Analysis\TopicalAuthority;
use WildWebBuilder\SEOMaster\Core\Capabilities;

final class TopicalAuthorityPage {
	public function __construct( private TopicalAuthority $center ) {}
	public function menu(): void { add_submenu_page( 'wwb-seo-v4', __( 'Entity & Topical Authority Center', 'wwb-seo-master' ), __( 'Topical Authority', 'wwb-seo-master' ), Capabilities::EDIT_CONTENT, 'wwb-seo-topical-authority', array( $this, 'page' ) ); }
	public function assets( string $hook ): void { if ( $hook === 'wwb-seo_page_wwb-seo-topical-authority' ) { wp_enqueue_style( 'wwb-seo-topical-authority', plugins_url( 'assets/admin-topical-authority.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION ); wp_enqueue_style( 'wwb-seo-topical-authority-polish', plugins_url( 'assets/admin-topical-authority-polish.css', WWBSEOMA_FILE ), array( 'wwb-seo-topical-authority' ), WWBSEOMA_VERSION ); } }
	public function refresh(): void { $this->authorize(); $this->center->refresh(); wp_safe_redirect( add_query_arg( array( 'page' => 'wwb-seo-topical-authority', 'refreshed' => 1 ), admin_url( 'admin.php' ) ) ); exit; }

	public function page(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); }
		$report = $this->center->report();
		$status = sanitize_key( wp_unslash( $_GET['authority_status'] ?? 'all' ) );
		$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$page   = max( 1, absint( $_GET['authority_paged'] ?? 1 ) );
		echo '<div class="wrap wwb-authority"><section class="wwb-authority-hero"><div><span>WWB SEO MASTER · ' . esc_html( WWBSEOMA_VERSION ) . '</span><h1>' . esc_html__( 'Entity & Topical Authority Center', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'Turn scattered pages into credible topic ecosystems with one clear pillar, useful supporting coverage, intentional links and verifiable entity signals.', 'wwb-seo-master' ) . '</p></div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_topical_authority_refresh">'; wp_nonce_field( 'wwb_seo_topical_authority_refresh' ); echo '<button class="button button-primary">' . esc_html__( 'Analyze topical authority', 'wwb-seo-master' ) . '</button></form></section>';
		if ( isset( $_GET['refreshed'] ) ) { echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Topical authority analysis refreshed.', 'wwb-seo-master' ) . '</p></div>'; }
		if ( $report['generated'] === '' ) { echo '<section class="wwb-authority-empty"><span class="dashicons dashicons-share-alt2"></span><h2>' . esc_html__( 'See how your expertise connects', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Analyze the site to combine your approved topic map, internal links, page readiness and entity foundations. No content is changed.', 'wwb-seo-master' ) . '</p></section></div>'; return; }
		$this->overview( $report );
		$this->entity( $report['entity'] );
		$clusters = array_values( array_filter( $report['clusters'], static function ( $cluster ) use ( $status, $search ) { if ( $status !== 'all' && $cluster['status'] !== $status ) { return false; } return $search === '' || stripos( $cluster['name'] . ' ' . implode( ' ', array_column( $cluster['members'], 'title' ) ), $search ) !== false; } ) );
		$perPage = 12;
		$totalPages = max( 1, (int) ceil( count( $clusters ) / $perPage ) );
		$page = min( $page, $totalPages );
		$visible = array_slice( $clusters, ( $page - 1 ) * $perPage, $perPage );
		echo '<section class="wwb-authority-work"><header><div><span>' . esc_html__( 'Topic ecosystems', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Build authority where evidence is weakest', 'wwb-seo-master' ) . '</h2></div><p>' . esc_html__( 'Lowest-scoring clusters appear first. Scores guide review; they do not predict or guarantee rankings.', 'wwb-seo-master' ) . '</p></header>';
		echo '<form class="wwb-authority-filters" method="get"><input type="hidden" name="page" value="wwb-seo-topical-authority"><label class="screen-reader-text" for="wwb-authority-search">' . esc_html__( 'Search topic ecosystems', 'wwb-seo-master' ) . '</label><input id="wwb-authority-search" type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search clusters or pages…', 'wwb-seo-master' ) . '"><select name="authority_status">';
		foreach ( array( 'all' => __( 'All stages', 'wwb-seo-master' ), 'building' => __( 'Building', 'wwb-seo-master' ), 'developing' => __( 'Developing', 'wwb-seo-master' ), 'strong' => __( 'Strong', 'wwb-seo-master' ) ) as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $status, $key, false ) . '>' . esc_html( $label ) . '</option>'; }
		/* translators: 1: Number of matching topic clusters, 2: Analysis timestamp. */
		echo '</select><button class="button">' . esc_html__( 'Filter', 'wwb-seo-master' ) . '</button><span>' . esc_html( sprintf( __( '%1$d results · analyzed %2$s UTC', 'wwb-seo-master' ), count( $clusters ), $report['generated'] ) ) . '</span></form><div class="wwb-authority-grid">';
		foreach ( $visible as $cluster ) { $this->cluster( $cluster ); }
		if ( $clusters === array() ) { echo '<div class="wwb-authority-empty compact"><span class="dashicons dashicons-filter"></span><h2>' . esc_html__( 'No topic ecosystems match this view', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Try another search or show every authority stage.', 'wwb-seo-master' ) . '</p><a class="button" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-topical-authority', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Clear filters', 'wwb-seo-master' ) . '</a></div>'; }
		echo '</div>';
		if ( $totalPages > 1 ) { echo '<nav class="wwb-authority-pages" aria-label="' . esc_attr__( 'Topic ecosystem pages', 'wwb-seo-master' ) . '">'; for ( $number = 1; $number <= $totalPages; $number++ ) { $url = add_query_arg( array( 'page' => 'wwb-seo-topical-authority', 'authority_status' => $status, 's' => $search, 'authority_paged' => $number ), admin_url( 'admin.php' ) ); echo '<a class="' . ( $number === $page ? 'is-current' : '' ) . '" ' . ( $number === $page ? 'aria-current="page"' : '' ) . ' href="' . esc_url( $url ) . '">' . esc_html( (string) $number ) . '</a>'; } echo '</nav>'; }
		echo '</section>';
		$this->methodology();
		echo '</div>';
	}

	private function overview( array $report ): void {
		$summary = $report['summary'];
		echo '<section class="wwb-authority-overview"><div class="wwb-authority-ring" style="--score:' . esc_attr( (string) $report['score'] ) . '"><strong>' . esc_html( (string) $report['score'] ) . '</strong><small>/100</small></div><div class="wwb-authority-intro"><span>' . esc_html__( 'Site authority foundation', 'wwb-seo-master' ) . '</span><h2>' . esc_html( $report['status'] === 'strong' ? __( 'Strong, connected expertise', 'wwb-seo-master' ) : ( $report['status'] === 'developing' ? __( 'Developing authority with clear opportunities', 'wwb-seo-master' ) : __( 'Build the foundations first', 'wwb-seo-master' ) ) ) . '</h2><p>' . esc_html__( 'A transparent local score based on structure you control—not a claim about how search engines perceive or rank the site.', 'wwb-seo-master' ) . '</p></div><div class="wwb-authority-stats"><div><strong>' . esc_html( (string) $summary['clusters'] ) . '</strong><span>' . esc_html__( 'ecosystems', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $summary['pages'] ) . '</strong><span>' . esc_html__( 'mapped pages', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $summary['strong'] ) . '</strong><span>' . esc_html__( 'strong clusters', 'wwb-seo-master' ) . '</span></div><div><strong>' . esc_html( (string) $summary['actions'] ) . '</strong><span>' . esc_html__( 'review actions', 'wwb-seo-master' ) . '</span></div></div></section>';
	}

	private function entity( array $entity ): void {
		$gaps = count( array_filter( $entity['checks'], static fn( $check ) => empty( $check['passed'] ) ) );
		echo '<section class="wwb-authority-entity"><div><span class="dashicons dashicons-admin-site-alt3"></span><div><strong>' . esc_html__( 'Entity foundation', 'wwb-seo-master' ) . '</strong><p>' . esc_html__( 'Identity, profiles, schema and discovery policy shared across every topic ecosystem.', 'wwb-seo-master' ) . '</p></div></div><b>' . esc_html( (string) $entity['score'] ) . '/100</b><span class="wwb-authority-badge ' . ( $gaps ? 'is-review' : 'is-good' ) . '">' . esc_html( $gaps ? sprintf( /* translators: %d: Number of entity-foundation gaps. */ _n( '%d gap', '%d gaps', $gaps, 'wwb-seo-master' ), $gaps ) : __( 'Complete', 'wwb-seo-master' ) ) . '</span><a class="button" href="' . esc_url( add_query_arg( 'page', 'wwb-seo-v4', admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Review identity settings', 'wwb-seo-master' ) . '</a></section>';
	}

	private function cluster( array $cluster ): void {
		$labels = array( 'strong' => __( 'Strong', 'wwb-seo-master' ), 'developing' => __( 'Developing', 'wwb-seo-master' ), 'building' => __( 'Building', 'wwb-seo-master' ) );
		$pageLabel = sprintf( /* translators: %d: Number of pages in the topic cluster. */ _n( '%d page', '%d pages', $cluster['pages'], 'wwb-seo-master' ), $cluster['pages'] );
		$linkLabel = sprintf( /* translators: %d: Number of internal links in the topic cluster. */ _n( '%d cluster link', '%d cluster links', $cluster['internal_edges'], 'wwb-seo-master' ), $cluster['internal_edges'] );
		echo '<article class="wwb-authority-card is-' . esc_attr( $cluster['status'] ) . '"><header><div class="wwb-authority-card-score"><strong>' . esc_html( (string) $cluster['score'] ) . '</strong><small>' . esc_html__( 'authority', 'wwb-seo-master' ) . '</small></div><div><span class="wwb-authority-stage">' . esc_html( $labels[ $cluster['status'] ] ?? __( 'Review', 'wwb-seo-master' ) ) . '</span><h3>' . esc_html( $cluster['name'] ) . '</h3><p>' . esc_html( $cluster['pillar_title'] !== '' ? sprintf( /* translators: %s: Pillar page title. */ __( 'Pillar: %s', 'wwb-seo-master' ), $cluster['pillar_title'] ) : __( 'No clear pillar page', 'wwb-seo-master' ) ) . '</p></div><div class="wwb-authority-metrics"><span>' . esc_html( $pageLabel ) . '</span><span>' . esc_html( $linkLabel ) . '</span><span><b>' . esc_html( (string) $cluster['readiness'] ) . '</b> ' . esc_html__( 'readiness', 'wwb-seo-master' ) . '</span></div></header><div class="wwb-authority-components">';
		foreach ( $cluster['components'] as $component ) { $percent = (int) round( $component['points'] / max( 1, $component['max'] ) * 100 ); echo '<div><span><b>' . esc_html( $component['label'] ) . '</b><em>' . esc_html( (string) $component['points'] ) . '/' . esc_html( (string) $component['max'] ) . '</em></span><i><u style="width:' . esc_attr( (string) $percent ) . '%"></u></i></div>'; }
		echo '</div><div class="wwb-authority-actions"><h4>' . esc_html__( 'Best next actions', 'wwb-seo-master' ) . '</h4>';
		if ( $cluster['actions'] === array() ) { echo '<p class="wwb-authority-clear"><span class="dashicons dashicons-yes-alt"></span>' . esc_html__( 'No structural priority detected. Maintain accuracy and refresh content when evidence changes.', 'wwb-seo-master' ) . '</p>'; }
		foreach ( array_slice( $cluster['actions'], 0, 4 ) as $action ) { echo '<a href="' . esc_url( $action['url'] ) . '"><span class="wwb-authority-priority is-' . esc_attr( $action['priority'] ) . '"></span><div><strong>' . esc_html( $action['title'] ) . '</strong><p>' . esc_html( $action['reason'] ) . '</p></div><span class="dashicons dashicons-arrow-right-alt2"></span></a>'; }
		echo '</div><details><summary>' . esc_html( sprintf( /* translators: %d: Number of mapped pages. */ _n( 'View %d mapped page', 'View %d mapped pages', $cluster['pages'], 'wwb-seo-master' ), $cluster['pages'] ) ) . '</summary><div class="wwb-authority-members">';
		foreach ( $cluster['members'] as $member ) { echo '<a href="' . esc_url( $member['edit_url'] ) . '"><div><strong>' . esc_html( $member['title'] ) . '</strong><span>' . esc_html( ucfirst( $member['role'] ) . ' · ' . $member['topic'] ) . '</span></div><span>' . esc_html( sprintf( /* translators: 1: Incoming link count. 2: Readiness score. */ __( '%1$d incoming · %2$d readiness', 'wwb-seo-master' ), $member['incoming'], $member['readiness'] ) ) . '</span></a>'; }
		echo '</div></details></article>';
	}

	private function methodology(): void {
		$keywordMap  = add_query_arg( 'page', 'wwb-seo-keyword-map', admin_url( 'admin.php' ) );
		$linkGraph   = add_query_arg( 'page', 'wwb-seo-link-graph', admin_url( 'admin.php' ) );
		$aiVisibility = add_query_arg( 'page', 'wwb-seo-ai-readiness', admin_url( 'admin.php' ) );
		echo '<section class="wwb-authority-method"><div><span class="dashicons dashicons-privacy"></span><div><h2>' . esc_html__( 'Transparent by design', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Analysis stays inside WordPress. It measures approved topic plans, one clear pillar, coverage depth, internal structure and page readiness. Entity foundations are included in the site score. Nothing is published or rewritten automatically.', 'wwb-seo-master' ) . '</p></div></div><nav><a href="' . esc_url( $keywordMap ) . '">' . esc_html__( 'Keyword Map', 'wwb-seo-master' ) . '</a><a href="' . esc_url( $linkGraph ) . '">' . esc_html__( 'Internal Link Graph', 'wwb-seo-master' ) . '</a><a href="' . esc_url( $aiVisibility ) . '">' . esc_html__( 'AI Visibility', 'wwb-seo-master' ) . '</a></nav></section>';
	}

	private function authorize(): void { if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) { wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) ); } check_admin_referer( 'wwb_seo_topical_authority_refresh' ); }
}
