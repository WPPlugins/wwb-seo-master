<?php
/**
 * About WWB SEO Master and Wild Web Builder.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Admin;

use WildWebBuilder\SEOMaster\Core\Capabilities;

final class AboutPage {
	private const WEBSITE = 'https://www.wildwebbuilder.com/';

	public function menu(): void {
		add_submenu_page( 'wwb-seo-v4', __( 'About WWB SEO Master', 'wwb-seo-master' ), __( 'About', 'wwb-seo-master' ), Capabilities::VIEW_REPORTS, 'wwb-seo-about', array( $this, 'page' ) );
	}

	public function assets( string $hook ): void {
		if ( $hook !== 'wwb-seo_page_wwb-seo-about' ) {
			return;
		}
		wp_enqueue_style( 'wwb-seo-about', plugins_url( 'assets/admin-about.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
	}

	public function page(): void {
		if ( ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'wwb-seo-master' ), '', array( 'response' => 403 ) );
		}

		echo '<div class="wrap wwb-about"><section class="wwb-about-hero"><div><span>' . esc_html( sprintf( /* translators: %s: Installed plugin version. */ __( 'WWB SEO MASTER · VERSION %s', 'wwb-seo-master' ), WWBSEOMA_VERSION ) ) . '</span><h1>' . esc_html__( 'Built to make serious SEO easier', 'wwb-seo-master' ) . '</h1><p>' . esc_html__( 'WWB SEO Master is an independent WordPress plugin created around clarity, control, privacy and practical work—not advertising, telemetry or locked essential features.', 'wwb-seo-master' ) . '</p></div><a class="button button-primary" href="' . esc_url( self::WEBSITE ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Visit Wild Web Builder', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a></section>';

		echo '<section class="wwb-about-story"><div><span class="wwb-about-label">' . esc_html__( 'THE STUDIO BEHIND THE PLUGIN', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Wild Web Builder', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Wild Web Builder is a digital studio specializing in custom WordPress websites, plugin development and intelligent web solutions for businesses worldwide.', 'wwb-seo-master' ) . '</p><p>' . esc_html__( 'We combine strategy, user-focused design, development, performance and search-friendly architecture to create digital systems built around real business needs.', 'wwb-seo-master' ) . '</p></div><aside><strong>' . esc_html__( '17+ years', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'of digital experience', 'wwb-seo-master' ) . '</span><strong>' . esc_html__( 'Worldwide', 'wwb-seo-master' ) . '</strong><span>' . esc_html__( 'projects without borders', 'wwb-seo-master' ) . '</span></aside></section>';

		echo '<section class="wwb-about-services" aria-labelledby="wwb-about-services-title"><header><span class="wwb-about-label">' . esc_html__( 'WHAT WE BUILD', 'wwb-seo-master' ) . '</span><h2 id="wwb-about-services-title">' . esc_html__( 'Complete digital solutions—not only websites', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'From the public website to the systems behind it, every solution is shaped around the people, workflows and goals it needs to support.', 'wwb-seo-master' ) . '</p></header><div class="wwb-about-grid">';
		$this->service( 'dashicons-admin-site-alt3', __( 'Custom WordPress websites', 'wwb-seo-master' ), __( 'Responsive, easy-to-manage websites designed around your brand, audience, performance and growth goals.', 'wwb-seo-master' ) );
		$this->service( 'dashicons-admin-plugins', __( 'WordPress plugin development', 'wwb-seo-master' ), __( 'Custom functionality, integrations and admin tools for workflows that standard plugins cannot solve well.', 'wwb-seo-master' ) );
		$this->service( 'dashicons-screenoptions', __( 'Complete systems and web applications', 'wwb-seo-master' ), __( 'Tailored platforms, business tools, APIs and connected systems designed for real operational needs.', 'wwb-seo-master' ) );
		$this->service( 'dashicons-superhero-alt', __( 'AI and automation', 'wwb-seo-master' ), __( 'Practical AI integrations and automated workflows that reduce repetitive work and extend what a website can do.', 'wwb-seo-master' ) );
		$this->service( 'dashicons-performance', __( 'Performance and technical SEO', 'wwb-seo-master' ), __( 'Faster WordPress experiences with strong structure, metadata, structured data and search-friendly foundations.', 'wwb-seo-master' ) );
		$this->service( 'dashicons-update-alt', __( 'Improvement and long-term growth', 'wwb-seo-master' ), __( 'Existing websites and plugins can be improved, expanded and prepared for future content, features and business needs.', 'wwb-seo-master' ) );
		echo '</div></section>';

		echo '<section class="wwb-about-principles"><div><span class="dashicons dashicons-heart" aria-hidden="true"></span><div><h2>' . esc_html__( 'Why this plugin exists', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Building our own tools keeps us close to the same usability, performance, compatibility and maintainability challenges our clients face. WWB SEO Master turns that experience into a transparent SEO workspace for WordPress.', 'wwb-seo-master' ) . '</p></div></div><ul><li>' . esc_html__( 'No advertising or usage telemetry', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Review-first changes and understandable guidance', 'wwb-seo-master' ) . '</li><li>' . esc_html__( 'Built to evolve with WordPress and real websites', 'wwb-seo-master' ) . '</li></ul></section>';

		echo '<section class="wwb-about-cta"><div><span class="wwb-about-label">' . esc_html__( 'HAVE SOMETHING TO BUILD?', 'wwb-seo-master' ) . '</span><h2>' . esc_html__( 'Turn the idea into a practical digital solution', 'wwb-seo-master' ) . '</h2><p>' . esc_html__( 'Whether you need a website, a custom plugin, a complete system or an intelligent integration, Wild Web Builder can help shape and build it.', 'wwb-seo-master' ) . '</p></div><a class="button button-primary button-hero" href="' . esc_url( self::WEBSITE ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Explore Wild Web Builder', 'wwb-seo-master' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wwb-seo-master' ) . '</span></a></section></div>';
	}

	private function service( string $icon, string $title, string $description ): void {
		echo '<article><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $description ) . '</p></article>';
	}
}
