<?php
/**
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Query arguments only display post-redirect admin notices; writes verify capability and nonce in save().

use WildWebBuilder\SEOMaster\AI\OpenAIClient;

final class AISettingsPage {
	public function __construct( private OpenAIClient $client ) {}

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'AI Assistant', 'wwb-seo-master' ), __( 'AI Assistant', 'wwb-seo-master' ), Capabilities::MANAGE_SETTINGS, 'wwb-seo-ai', array( $this, 'page' ) );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			return;}
		$settings        = $this->client->settings();
		$saved           = isset( $_GET['saved'] );
		$wordpressClient = $this->client->usesWordPressClient();
		echo '<div class="wrap"><h1>' . esc_html__( 'WWB AI Optimization Assistant', 'wwb-seo-master' ) . '</h1>';
		if ( $saved ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'AI settings saved.', 'wwb-seo-master' ) . '</p></div>';}
		if ( isset( $_GET['error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The API key could not be saved. Check that it begins with “sk-” and that OpenSSL is available.', 'wwb-seo-master' ) . '</p></div>';}
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html__( 'Privacy notice:', 'wwb-seo-master' ) . '</strong> ' . esc_html__( 'When an editor requests a strategy, the public page URL, saved title, bounded content, WWB metadata and up to twelve matching Search Console query rows are sent to the configured AI provider. Nothing is sent automatically. Live competitor web research runs only when the editor explicitly selects it. WordPress 7.0 or newer uses the site’s AI Client connector when compatible; otherwise the optional direct OpenAI fallback uses store:false. Review the selected provider’s current data controls and your own privacy obligations before enabling this feature.', 'wwb-seo-master' ) . '</p></div>';
		if ( $wordpressClient ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'A compatible WordPress AI Client connector is available and will be preferred. The OpenAI key below is optional fallback configuration.', 'wwb-seo-master' ) . '</p></div>';}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wwb_seo_ai_settings">';
		wp_nonce_field( 'wwb_seo_ai_settings' );
		echo '<table class="form-table"><tbody>';
		echo '<tr><th>' . esc_html__( 'Enable assistant', 'wwb-seo-master' ) . '</th><td><label><input type="checkbox" name="enabled" value="1" ' . checked( ! empty( $settings['enabled'] ), true, false ) . '> ' . esc_html__( 'Allow authorized editors to send selected page content to the configured AI provider', 'wwb-seo-master' ) . '</label></td></tr>';
		echo '<tr><th><label for="wwb-ai-key">' . esc_html__( 'OpenAI fallback API key', 'wwb-seo-master' ) . '</label></th><td><input class="regular-text" type="password" autocomplete="new-password" id="wwb-ai-key" name="api_key" placeholder="' . esc_attr( $this->client->hasKey() ? __( 'Saved — leave blank to keep it', 'wwb-seo-master' ) : 'sk-…' ) . '"><p class="description">' . esc_html__( 'Optional on WordPress 7.0+ when a compatible AI Client connector is configured. Required for older WordPress versions. Stored encrypted and never included in configuration exports or browser responses.', 'wwb-seo-master' ) . '</p><label><input type="checkbox" name="clear_key" value="1"> ' . esc_html__( 'Remove the saved key', 'wwb-seo-master' ) . '</label></td></tr>';
		echo '<tr><th><label for="wwb-ai-model">' . esc_html__( 'Model', 'wwb-seo-master' ) . '</label></th><td><select id="wwb-ai-model" name="model">';
		foreach ( array(
			'gpt-5.6-luna'  => __( 'GPT-5.6 Luna — lowest cost', 'wwb-seo-master' ),
			'gpt-5.6-terra' => __( 'GPT-5.6 Terra — balanced', 'wwb-seo-master' ),
			'gpt-5.6-sol'   => __( 'GPT-5.6 Sol — highest capability', 'wwb-seo-master' ),
		) as $model => $label ) {
			echo '<option value="' . esc_attr( $model ) . '" ' . selected( $settings['model'], $model, false ) . '>' . esc_html( $label ) . '</option>';}
		echo '</select><p class="description">' . esc_html__( 'Luna is recommended for direct OpenAI fallback and is passed to the WordPress AI Client as a preference, not a requirement. Provider usage may be billed by the configured provider.', 'wwb-seo-master' ) . '</p></td></tr>';
		echo '<tr><th><label for="wwb-ai-limit">' . esc_html__( 'Daily request limit', 'wwb-seo-master' ) . '</label></th><td><input id="wwb-ai-limit" type="number" min="1" max="100" name="daily_limit" value="' . esc_attr( (string) $settings['daily_limit'] ) . '"></td></tr>';
		echo '<tr><th><label for="wwb-ai-chars">' . esc_html__( 'Maximum characters sent', 'wwb-seo-master' ) . '</label></th><td><input id="wwb-ai-chars" type="number" min="2000" max="30000" step="1000" name="max_input_chars" value="' . esc_attr( (string) $settings['max_input_chars'] ) . '"><p class="description">' . esc_html__( 'Longer input may improve context but increases cost. Content beyond this limit is not transmitted.', 'wwb-seo-master' ) . '</p></td></tr>';
		echo '</tbody></table>';
		submit_button( __( 'Save AI settings', 'wwb-seo-master' ) );
		echo '</form></div>';
	}

	public function save(): void {
		if ( ! current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'Forbidden', 'wwb-seo-master' ), '', array( 'response' => 403 ) );}
		check_admin_referer( 'wwb_seo_ai_settings' );
		$ok = $this->client->saveSettings( is_array( $_POST ) ? wp_unslash( $_POST ) : array() );
		wp_safe_redirect( admin_url( 'admin.php?page=wwb-seo-ai&' . ( $ok ? 'saved=1' : 'error=1' ) ) );
		exit;
	}
}
