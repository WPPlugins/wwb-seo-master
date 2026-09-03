<?php
/**
 * Dynamic llms.txt discovery document.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class LlmsTxt {
	public function __construct( private Options $options, private Meta $meta, private Indexability $indexability ) {}

	public function rewrite(): void {
		add_rewrite_rule( '^llms\.txt$', 'index.php?wwb_seo_llms_txt=1', 'top' );
		add_rewrite_tag( '%wwb_seo_llms_txt%', '1' );
	}

	public function render(): void {
		if ( ! get_query_var( 'wwb_seo_llms_txt' ) || ! $this->options->enabled( 'llms_txt' ) ) {
			return;}
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Deliberate text/plain response; content is sanitized in content().
		echo $this->content();
		exit;
	}

	public function content(): string {
		$name        = (string) $this->options->get( 'organization_name', get_bloginfo( 'name' ) );
		$description = trim( (string) get_bloginfo( 'description' ) );
		$lines       = array( '# ' . $name );
		if ( $description !== '' ) {
			$lines[] = '';
			$lines[] = '> ' . $this->plain( $description );}
		$lines[] = '';
		$lines[] = '## Important pages';
		$ids     = get_posts(
			array(
				'post_type'      => array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) ),
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => max( 5, min( 50, (int) $this->options->get( 'llms_limit', 20 ) ) ),
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( ! $this->indexability->postIsIndexable( $id ) ) {
				continue;}
			$title   = $this->plain( $this->meta->get( $id, 'title', get_the_title( $id ) ) );
			$summary = $this->plain( $this->meta->get( $id, 'description', wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ), 24 ) ) );
			$line    = '- [' . $title . '](' . get_permalink( $id ) . ')';
			if ( $summary !== '' ) {
				$line .= ': ' . $summary;}
			$lines[] = $line;
		}
		$custom = trim( (string) $this->options->get( 'llms_custom', '' ) );
		if ( $custom !== '' ) {
			$lines[] = '';
			$lines[] = '## Additional information';
			$lines[] = $custom;}
		$lines[] = '';
		$lines[] = '## Discovery';
		$lines[] = '- [XML sitemap](' . home_url( '/wp-sitemap.xml' ) . ')';
		$lines[] = '- [Website](' . home_url( '/' ) . ')';
		$lines[] = '';
		$lines[] = '<!-- llms.txt is an emerging convention and does not guarantee inclusion or citation by AI systems. -->';
		return implode( "\n", $lines ) . "\n";
	}

	private function plain( string $value ): string {
		$value = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $value ) ) ?? '' );
		return str_replace( array( '[', ']', '(', ')' ), array( '\\[', '\\]', '\\(', '\\)' ), $value );
	}
}
