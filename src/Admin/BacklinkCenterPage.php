<?php
/** @package WWBSEOMA */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;

// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- All writes call guard() before processing input; remaining query arguments are read-only notices/tabs.
// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Unslashed array inputs are validated and sanitized by BacklinkCenter before storage.

use WildWebBuilder\SEOMaster\Core\BacklinkCenter;
use WildWebBuilder\SEOMaster\AI\OpenAIClient;

final class BacklinkCenterPage {
	public function __construct( private BacklinkCenter $center, private OpenAIClient $ai ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'Backlink Center', 'wwb-seo-master' ), __( 'Backlink Center', 'wwb-seo-master' ), Capabilities::EDIT_CONTENT, 'wwb-seo-backlinks', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) ) {
			return;}
		$data = $this->center->all();
		echo '<div class="wrap"><h1>' . esc_html__( 'Backlink Center', 'wwb-seo-master' ) . '</h1>';
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Backlink Center saved.', 'wwb-seo-master' ) . '</p></div>';}
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'This is a manual planning workspace. It never creates, posts or purchases backlinks, sends outreach, runs background checks, or connects to Google Analytics or Site Kit.', 'wwb-seo-master' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_settings">';
		wp_nonce_field( 'wwb_seo_backlink_settings' );
		echo '<h2>' . esc_html__( 'Module and Backlink Strategy', 'wwb-seo-master' ) . '</h2><p><label><input type="checkbox" name="enabled" value="1" ' . checked( ! empty( $data['enabled'] ), true, false ) . '> ' . esc_html__( 'Enable the optional Backlink Center workspace', 'wwb-seo-master' ) . '</label></p>';
		echo '<p><label for="wwb-backlink-strategy"><strong>' . esc_html__( 'Strategy notes', 'wwb-seo-master' ) . '</strong></label></p><textarea class="large-text" rows="5" id="wwb-backlink-strategy" name="strategy" maxlength="5000">' . esc_textarea( (string) $data['strategy'] ) . '</textarea>';
		submit_button( __( 'Save module and strategy', 'wwb-seo-master' ) );
		echo '</form>';
		if ( empty( $data['enabled'] ) ) {
			echo '<p>' . esc_html__( 'Enable the module to use its planning tools. The module adds no frontend or background processing while disabled.', 'wwb-seo-master' ) . '</p></div>';
			return;}
		$this->ideas( $data );
		$this->aiSuggestions( $data );
		$types = array(
			'opportunity' => __( 'Link Opportunities', 'wwb-seo-master' ),
			'partner'     => __( 'Partner Links', 'wwb-seo-master' ),
			'citation'    => __( 'Citation Builder', 'wwb-seo-master' ),
			'outreach'    => __( 'Outreach Manager', 'wwb-seo-master' ),
		);
		foreach ( $types as $type => $title ) {
			$this->section( $type, $title );}
		echo '<h2>' . esc_html__( 'Link Health', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Health is recorded manually through each item status. “Broken” and “Removed” items need attention; the plugin performs no automatic requests to partner sites.', 'wwb-seo-master' ) . '</p>';
		echo '<h2>' . esc_html__( 'Backlink Quality Score', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Score: relevance 35%, authority 25%, estimated traffic 15%, placement 15%, and inverse spam risk 10%. These are planning estimates, not Google metrics.', 'wwb-seo-master' ) . '</p></div>';
	}

	private function aiSuggestions( array $data ): void {
		echo '<hr><h2>' . esc_html__( 'AI backlink candidates', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'On request, AI searches the web for relevant organizations and websites. Suggestions are not endorsements and must be checked by you. Nothing is contacted or submitted automatically.', 'wwb-seo-master' ) . '</p>';
		if ( isset( $_GET['ai_error'] ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'AI could not create backlink candidates. Check the AI settings and try again.', 'wwb-seo-master' ) . '</p></div>';}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_ai">';
		wp_nonce_field( 'wwb_seo_backlink_ai' );
		submit_button( __( 'Find candidates with AI', 'wwb-seo-master' ), 'primary', 'submit', false );
		echo ' <span class="description">' . esc_html__( 'Uses one manual AI request with web search through the WordPress AI Client when supported, or the configured OpenAI fallback.', 'wwb-seo-master' ) . '</span></form>';
		$items = is_array( $data['ai_candidates'] ?? null ) ? $data['ai_candidates'] : array();
		if ( $items === array() ) {
			return;}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_ai_adopt">';
		wp_nonce_field( 'wwb_seo_backlink_ai_adopt' );
		echo '<table class="widefat striped"><thead><tr><th></th><th>' . esc_html__( 'Candidate', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Why it may fit', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Suggested approach', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Review', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
		foreach ( $items as $index => $item ) {
			/* translators: 1: Relevance score from 0 to 100, 2: Backlink risk level. */
			$review = sprintf( __( 'Relevance %1$d/100 · Risk: %2$s · Verify manually', 'wwb-seo-master' ), (int) $item['relevance'], (string) $item['risk'] );
			echo '<tr><td><input type="checkbox" name="candidates[]" value="' . esc_attr( (string) $index ) . '" aria-label="' . esc_attr__( 'Select candidate', 'wwb-seo-master' ) . '"></td><td><strong>' . esc_html( (string) $item['name'] ) . '</strong><br><a href="' . esc_url( (string) $item['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) $item['url'] ) . '</a><br><small>' . esc_html( ucfirst( (string) $item['type'] ) ) . '</small></td><td>' . esc_html( (string) $item['reason'] ) . '</td><td>' . esc_html( (string) $item['approach'] ) . '</td><td>' . esc_html( $review ) . '</td></tr>';
		}
		echo '</tbody></table>';
		submit_button( __( 'Add selected candidates to my plan', 'wwb-seo-master' ) );
		echo '</form>';
	}

	private function ideas( array $data ): void {
		$profile = is_array( $data['profile'] ?? null ) ? $data['profile'] : array();
		echo '<hr><h2>' . esc_html__( 'Get simple backlink ideas', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Tell us who you want to reach. WWB reviews up to 12 recently updated public pages locally and creates a short, prioritized action plan.', 'wwb-seo-master' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_ideas">';
		wp_nonce_field( 'wwb_seo_backlink_ideas' );
		echo '<table class="form-table"><tbody><tr><th><label for="wwb-link-goal">' . esc_html__( 'Main goal', 'wwb-seo-master' ) . '</label></th><td><select id="wwb-link-goal" name="goal">';
		foreach ( array(
			'authority' => __( 'Build recognition and trust', 'wwb-seo-master' ),
			'local'     => __( 'Become more visible locally', 'wwb-seo-master' ),
			'services'  => __( 'Promote important services', 'wwb-seo-master' ),
			'content'   => __( 'Get more attention for content', 'wwb-seo-master' ),
		) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( (string) ( $profile['goal'] ?? 'authority' ), $value, false ) . '>' . esc_html( $label ) . '</option>';}
		echo '</select></td></tr><tr><th><label for="wwb-link-audience">' . esc_html__( 'Ideal audience', 'wwb-seo-master' ) . '</label></th><td><input id="wwb-link-audience" class="regular-text" maxlength="120" name="audience" value="' . esc_attr( (string) ( $profile['audience'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'e.g. small business owners', 'wwb-seo-master' ) . '"></td></tr><tr><th><label for="wwb-link-location">' . esc_html__( 'Area (optional)', 'wwb-seo-master' ) . '</label></th><td><input id="wwb-link-location" class="regular-text" maxlength="120" name="location" value="' . esc_attr( (string) ( $profile['location'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'e.g. Oslo or Norway', 'wwb-seo-master' ) . '"></td></tr></tbody></table>';
		submit_button( __( 'Create my action plan', 'wwb-seo-master' ) );
		echo '</form>';
		$ideas = is_array( $data['ideas'] ?? null ) ? $data['ideas'] : array();
		if ( $ideas === array() ) {
			echo '<p>' . esc_html__( 'Create the plan to see concrete recommendations here.', 'wwb-seo-master' ) . '</p>';
			return;}
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px">';
		foreach ( $ideas as $index => $idea ) {
			/* translators: %d: Backlink action-plan priority number. */
			$priorityLabel = sprintf( __( 'Priority %d', 'wwb-seo-master' ), (int) ( $idea['priority'] ?? 0 ) );
			echo '<div class="card" style="max-width:none"><p><strong>' . esc_html( $priorityLabel ) . '</strong></p><h3>' . esc_html( (string) ( $idea['title'] ?? '' ) ) . '</h3><p>' . esc_html( (string) ( $idea['why'] ?? '' ) ) . '</p><p><strong>' . esc_html__( 'What to do:', 'wwb-seo-master' ) . '</strong> ' . esc_html( (string) ( $idea['steps'] ?? '' ) ) . '</p>';
			if ( ! empty( $idea['url'] ) ) {
				echo '<p><a href="' . esc_url( (string) $idea['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open suggested page', 'wwb-seo-master' ) . '</a></p>';}
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_adopt"><input type="hidden" name="idea" value="' . esc_attr( (string) $index ) . '">';
			wp_nonce_field( 'wwb_seo_backlink_adopt_' . (string) $index );
			submit_button( __( 'Add to my plan', 'wwb-seo-master' ), 'secondary', 'submit', false );
			echo '</form></div>';}
		echo '</div>';
	}

	private function section( string $type, string $title ): void {
		echo '<hr><h2>' . esc_html( $title ) . '</h2>';
		$items = $this->center->items( $type );
		if ( $items === array() ) {
			echo '<p>' . esc_html__( 'No entries yet.', 'wwb-seo-master' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Name', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'URL / contact', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Status', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Quality', 'wwb-seo-master' ) . '</th><th>' . esc_html__( 'Action', 'wwb-seo-master' ) . '</th></tr></thead><tbody>';
			foreach ( $items as $item ) {
				$quality = BacklinkCenter::qualityScore( $item );
				echo '<tr><td><strong>' . esc_html( (string) $item['name'] ) . '</strong><br>' . esc_html( (string) $item['notes'] ) . '</td><td>';
				if ( ! empty( $item['url'] ) ) {
					echo '<a href="' . esc_url( (string) $item['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) $item['url'] ) . '</a><br>';}
				echo esc_html( (string) $item['contact'] ) . '</td><td>' . esc_html( ucfirst( (string) $item['status'] ) ) . '</td><td><strong>' . esc_html( (string) $quality['score'] ) . '/100</strong> — ' . esc_html( (string) $quality['label'] ) . '</td><td>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_delete"><input type="hidden" name="id" value="' . esc_attr( (string) $item['id'] ) . '">';
				wp_nonce_field( 'wwb_seo_backlink_delete_' . (string) $item['id'] );
				submit_button( __( 'Delete', 'wwb-seo-master' ), 'delete small', 'submit', false );
				echo '</form></td></tr>';}
			echo '</tbody></table>';}
		echo '<details><summary><strong>' . esc_html__( 'Add entry', 'wwb-seo-master' ) . '</strong></summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_backlink_save"><input type="hidden" name="type" value="' . esc_attr( $type ) . '">';
		wp_nonce_field( 'wwb_seo_backlink_save' );
		echo '<table class="form-table"><tbody><tr><th><label>' . esc_html__( 'Name', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" required maxlength="200" name="name"></td></tr><tr><th><label>' . esc_html__( 'URL', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" type="url" name="url"></td></tr><tr><th><label>' . esc_html__( 'Contact email', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" type="email" name="contact"></td></tr><tr><th>' . esc_html__( 'Status', 'wwb-seo-master' ) . '</th><td><select name="status">';
		foreach ( array( 'planned', 'contacted', 'active', 'won', 'lost', 'broken', 'removed' ) as $status ) {
			echo '<option value="' . esc_attr( $status ) . '">' . esc_html( ucfirst( $status ) ) . '</option>';}
		echo '</select></td></tr><tr><th>' . esc_html__( 'Quality inputs (0–100)', 'wwb-seo-master' ) . '</th><td>';
		foreach ( array(
			'relevance' => __( 'Relevance', 'wwb-seo-master' ),
			'authority' => __( 'Authority', 'wwb-seo-master' ),
			'traffic'   => __( 'Estimated traffic', 'wwb-seo-master' ),
			'placement' => __( 'Placement', 'wwb-seo-master' ),
			'spam_risk' => __( 'Spam risk', 'wwb-seo-master' ),
		) as $key => $label ) {
			echo '<label style="display:inline-block;margin-right:12px">' . esc_html( $label ) . ' <input type="number" min="0" max="100" name="' . esc_attr( $key ) . '" value="50" style="width:70px"></label>';}
		echo '</td></tr><tr><th><label>' . esc_html__( 'Notes', 'wwb-seo-master' ) . '</label></th><td><textarea class="large-text" rows="3" maxlength="2000" name="notes"></textarea></td></tr></tbody></table>';
		submit_button( __( 'Add entry', 'wwb-seo-master' ) );
		echo '</form></details>';
	}

	public function saveSettings(): void {
		$this->guard( 'wwb_seo_backlink_settings' );
		$this->center->saveSettings( is_array( $_POST ) ? wp_unslash( $_POST ) : array() );
		$this->redirect();}
	public function saveItem(): void {
		$this->guard( 'wwb_seo_backlink_save' );
		$this->center->saveItem( is_array( $_POST ) ? wp_unslash( $_POST ) : array() );
		$this->redirect();}
	public function deleteItem(): void {
		$id = sanitize_key( (string) ( $_POST['id'] ?? '' ) );
		$this->guard( 'wwb_seo_backlink_delete_' . $id );
		$this->center->deleteItem( $id );
		$this->redirect();}
	public function generateIdeas(): void {
		$this->guard( 'wwb_seo_backlink_ideas' );
		$this->center->generateIdeas( is_array( $_POST ) ? wp_unslash( $_POST ) : array() );
		$this->redirect();}
	public function adoptIdea(): void {
		$index = absint( $_POST['idea'] ?? 0 );
		$this->guard( 'wwb_seo_backlink_adopt_' . $index );
		$this->center->adoptIdea( $index );
		$this->redirect();}
	public function generateAICandidates(): void {
		$this->guard( 'wwb_seo_backlink_ai', Capabilities::USE_AI );
		$settings = $this->ai->settings();
		$today    = gmdate( 'Y-m-d' );
		$usage    = get_option( 'wwb_seo_ai_usage', array() );
		if ( ! is_array( $usage ) || ( $usage['date'] ?? '' ) !== $today ) {
			$usage = array(
				'date'  => $today,
				'count' => 0,
			);}
		if ( absint( $usage['count'] ?? 0 ) >= (int) $settings['daily_limit'] ) {
			$this->redirect( 'ai_error=1' );}
		$lock = 'wwb_seo_backlink_ai_lock';
		if ( get_transient( $lock ) ) {
			$this->redirect( 'ai_error=1' );
		}set_transient( $lock, 1, 90 );
		try {
			$result = $this->ai->suggestBacklinks( $this->center->aiContext() );
		} finally {
			delete_transient( $lock );
		}if ( is_wp_error( $result ) ) {
			$this->redirect( 'ai_error=1' );}
		$usage['count'] = absint( $usage['count'] ?? 0 ) + 1;
		update_option( 'wwb_seo_ai_usage', $usage, false );
		$this->center->saveAICandidates( $result );
		$this->redirect( 'saved=1' );
	}
	public function adoptAICandidates(): void {
		$this->guard( 'wwb_seo_backlink_ai_adopt', Capabilities::USE_AI );
		$selected = isset( $_POST['candidates'] ) && is_array( $_POST['candidates'] ) ? wp_unslash( $_POST['candidates'] ) : array();
		$this->center->adoptAICandidates( $selected );
		$this->redirect( 'saved=1' );}
	private function guard( string $nonce, string $capability = Capabilities::EDIT_CONTENT ): void {
		if ( ! current_user_can( Capabilities::EDIT_CONTENT ) || ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}check_admin_referer( $nonce );}
	private function redirect( string $query = 'saved=1' ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-backlinks&' . $query ) );
		exit;}
}
