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

namespace WildWebBuilder\SEOMaster\Frontend;

use WildWebBuilder\SEOMaster\Core\Meta;
use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\Templates;

final class Presenter {
	public function __construct( private Meta $meta, private Options $options, private SchemaGraph $schema, private ?Templates $templates = null ) {
		$this->templates ??= new Templates();
	}

	public function title( array $parts ): array {
		if ( ! $this->options->enabled( 'metadata' ) || ! is_singular() || $this->conflict() ) {
			return $parts; }
		$id    = get_queried_object_id();
		$post  = get_post( $id );
		$title = $this->meta->get( $id, 'title' );
		if ( $title === '' && $post instanceof \WP_Post ) {
			$title = $this->templates->title( $post, '' );
		}
		if ( $title !== '' ) {
			$parts['title'] = $title; }
		return $parts;
	}

	public function prepare(): void {
		if ( ! $this->options->enabled( 'metadata' ) || ! is_singular() || $this->conflict() ) {
			return;}
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_robots', 1 );
	}

	public function render(): void {
		if ( ! $this->options->enabled( 'metadata' ) || ! is_singular() || $this->conflict() ) {
			return; }
		$id   = get_queried_object_id();
		$post = get_post( $id );
		if ( ! $post ) {
			return; }
		$titleFallback       = $this->templates->title( $post, wp_get_document_title() );
		$descriptionFallback = $this->templates->description( $post, wp_trim_words( wp_strip_all_tags( $post->post_content ), 28 ) );
		$title               = $this->meta->get( $id, 'title', $titleFallback );
		$description         = $this->meta->get( $id, 'description', $descriptionFallback );
		$canonical   = $this->meta->get( $id, 'canonical', get_permalink( $id ) );
		$robots      = $this->meta->get( $id, 'robots', 'index,follow,max-image-preview:large' );
		if ( is_attachment() && $this->options->get( 'attachment_pages', 'keep' ) === 'noindex' ) {
			$robots = 'noindex,follow';
		}
		if ( ! get_option( 'blog_public' ) ) {
			$robots = 'noindex,nofollow';
		}
		echo "\n<!-- WWB SEO Master -->\n";
		echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
		echo '<meta name="robots" content="' . esc_attr( $robots ) . '">' . "\n";
		if ( $this->options->enabled( 'social' ) ) {
			echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $this->meta->get( $id, 'og_title', $title ) ) . '">' . "\n";
			echo '<meta property="og:description" content="' . esc_attr( $this->meta->get( $id, 'og_description', $description ) ) . '">' . "\n";
			echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
			echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
			echo '<meta property="og:locale" content="' . esc_attr( str_replace( '-', '_', apply_filters( 'wwb_seo_post_locale', get_bloginfo( 'language' ), $id ) ) ) . '">' . "\n";
			if ( is_singular( 'post' ) ) {
				echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . "\n";
				echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $id ) ) . '">' . "\n";
				$authorId = (int) $post->post_author;
				if ( $authorId > 0 ) {
					echo '<meta property="article:author" content="' . esc_url( get_author_posts_url( $authorId ) ) . '">' . "\n";}
			}
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $this->meta->get( $id, 'og_title', $title ) ) . '">' . "\n";
			echo '<meta name="twitter:description" content="' . esc_attr( $this->meta->get( $id, 'og_description', $description ) ) . '">' . "\n";
			$image = $this->meta->get( $id, 'og_image' );
			if ( $image === '' && has_post_thumbnail( $id ) ) {
				$image = (string) wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'full' );}
			if ( $image !== '' ) {
				echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
				echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
				$attachmentId = attachment_url_to_postid( $image );
				if ( $attachmentId > 0 ) {
					$metadata = wp_get_attachment_metadata( $attachmentId );
					if ( is_array( $metadata ) && ! empty( $metadata['width'] ) && ! empty( $metadata['height'] ) ) {
						echo '<meta property="og:image:width" content="' . esc_attr( (string) absint( $metadata['width'] ) ) . '">' . "\n";
						echo '<meta property="og:image:height" content="' . esc_attr( (string) absint( $metadata['height'] ) ) . '">' . "\n";
					}
					$alt = (string) get_post_meta( $attachmentId, '_wp_attachment_image_alt', true );
					if ( $alt !== '' ) {
						echo '<meta property="og:image:alt" content="' . esc_attr( $alt ) . '">' . "\n";
						echo '<meta name="twitter:image:alt" content="' . esc_attr( $alt ) . '">' . "\n";}
				}
			}
		}
		if ( $this->options->enabled( 'schema' ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $this->schema->build( $id, $title, $description, $canonical ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
		}
		echo "<!-- /WWB SEO Master -->\n";
	}

	private function conflict(): bool {
		return $this->options->get( 'conflict_protection', 1 ) && ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) );
	}
}
