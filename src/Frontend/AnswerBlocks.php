<?php
/**
 * Visible, citation-friendly answer, FAQ and how-to shortcodes.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Frontend;

final class AnswerBlocks {
	public function register(): void {
		add_shortcode( 'wwbseo_answer', array( $this, 'answer' ) );
		add_shortcode( 'wwbseo_faq', array( $this, 'faq' ) );
		add_shortcode( 'wwbseo_howto', array( $this, 'howto' ) );
		add_filter( 'wwb_seo_schema_graph', array( $this, 'schema' ), 15, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets(): void {
		if ( ! is_singular() ) {
			return;}
		$content = (string) get_post_field( 'post_content', get_queried_object_id() );
		if ( ! str_contains( $content, '[wwbseo_' ) ) {
			return;}
		wp_enqueue_style( 'wwb-seo-answer-blocks', plugins_url( 'assets/frontend.css', WWBSEOMA_FILE ), array(), WWBSEOMA_VERSION );
	}

	public function answer( array|string $attributes, string $content = '' ): string {
		$attributes = shortcode_atts(
			array(
				'title'  => __( 'Short answer', 'wwb-seo-master' ),
				'source' => '',
			),
			$attributes,
			'wwbseo_answer'
		);
		// Older AI recommendations stored the English default explicitly, which
		// bypassed WordPress translations on non-English sites. Treat that legacy
		// value as the translatable default while preserving custom titles.
		if ( 'Short answer' === trim( (string) $attributes['title'] ) ) {
			$attributes['title'] = __( 'Short answer', 'wwb-seo-master' );
		}
		$id         = 'wwb-answer-' . substr( md5( (string) $attributes['title'] . $content ), 0, 10 );
		$source     = esc_url( (string) $attributes['source'] );
		return '<aside class="wwb-answer" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id . '-title' ) . '"><h2 id="' . esc_attr( $id . '-title' ) . '">' . esc_html( (string) $attributes['title'] ) . '</h2><div>' . wp_kses_post( wpautop( do_shortcode( $content ) ) ) . '</div>' . ( $source !== '' ? '<p class="wwb-answer-source"><a href="' . $source . '" rel="cite noopener">' . esc_html__( 'Source', 'wwb-seo-master' ) . '</a></p>' : '' ) . '</aside>';
	}

	public function faq( array|string $attributes, string $content = '' ): string {
		$attributes = shortcode_atts( array( 'question' => '' ), $attributes, 'wwbseo_faq' );
		$question   = sanitize_text_field( (string) $attributes['question'] );
		if ( $question === '' || trim( wp_strip_all_tags( $content ) ) === '' ) {
			return '';}
		return '<details class="wwb-faq"><summary>' . esc_html( $question ) . '</summary><div>' . wp_kses_post( wpautop( do_shortcode( $content ) ) ) . '</div></details>';
	}

	public function howto( array|string $attributes, string $content = '' ): string {
		$attributes = shortcode_atts( array( 'title' => __( 'How to', 'wwb-seo-master' ) ), $attributes, 'wwbseo_howto' );
		$steps      = $this->lines( $content );
		if ( $steps === array() ) {
			return '';}
		$html = '<section class="wwb-howto"><h2>' . esc_html( (string) $attributes['title'] ) . '</h2><ol>';
		foreach ( $steps as $step ) {
			$html .= '<li>' . esc_html( $step ) . '</li>';}
		return $html . '</ol></section>';
	}

	public function schema( array $schema, int $postId ): array {
		$content = (string) get_post_field( 'post_content', $postId );
		$faqs    = array();
		if ( preg_match_all( '/\[wwbseo_faq\s+question=(["\'])(.*?)\1[^\]]*\](.*?)\[\/wwbseo_faq\]/isu', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$question = sanitize_text_field( wp_strip_all_tags( $match[2] ) );
				$answer   = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $match[3] ) ) ) ?? '' );
				if ( $question !== '' && $answer !== '' ) {
					$faqs[] = array(
						'@type'          => 'Question',
						'name'           => $question,
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $answer,
						),
					);}
			}
		}
		if ( $faqs !== array() ) {
			$schema['@graph'][] = array(
				'@type'      => 'FAQPage',
				'@id'        => get_permalink( $postId ) . '#faq',
				'mainEntity' => $faqs,
			);}
		if ( preg_match_all( '/\[wwbseo_howto(?:\s+title=(["\'])(.*?)\1)?[^\]]*\](.*?)\[\/wwbseo_howto\]/isu', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$steps = $this->lines( $match[3] );
				if ( $steps === array() ) {
					continue;}
				$schema['@graph'][] = array(
					'@type' => 'HowTo',
					'@id'   => get_permalink( $postId ) . '#howto-' . substr( md5( $match[0] ), 0, 8 ),
					'name'  => sanitize_text_field( $match[2] ? $match[2] : get_the_title( $postId ) ),
					'step'  => array_map(
						static fn( $step )=>array(
							'@type' => 'HowToStep',
							'text'  => $step,
						),
						$steps
					),
				);
			}
		}
		return $schema;
	}

	private function lines( string $content ): array {
		$lines = preg_split( '/\R/u', wp_strip_all_tags( strip_shortcodes( $content ) ) );
		$lines = is_array( $lines ) ? $lines : array();
		return array_values( array_filter( array_map( 'sanitize_text_field', $lines ), static fn( $line )=>$line !== '' ) );
	}
}
