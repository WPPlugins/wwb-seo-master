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

use WildWebBuilder\SEOMaster\Core\Options;
use WildWebBuilder\SEOMaster\Core\TermMeta;

final class ArchivePresenter {
	public function __construct( private TermMeta $terms, private Options $options ) {}

	public function title( array $parts ): array {
		$context = $this->context();
		if ( $context === null || $this->conflict() ) {
			return $parts; }
		$parts['title'] = $context['title'];
		return $parts;
	}

	public function prepare(): void {
		if ( ! $this->options->enabled( 'metadata' ) || $this->conflict() || $this->context() === null ) {
			return;}
		remove_action( 'wp_head', 'wp_robots', 1 );
	}

	public function render(): void {
		if ( ! $this->options->enabled( 'metadata' ) || $this->conflict() ) {
			return; }
		$context = $this->context();
		if ( $context === null ) {
			return; }
		echo "\n<!-- WWB SEO Master Archive -->\n";
		if ( $context['description'] !== '' ) {
			echo '<meta name="description" content="' . esc_attr( $context['description'] ) . '">' . "\n"; }
		echo '<link rel="canonical" href="' . esc_url( $context['canonical'] ) . '">' . "\n";
		echo '<meta name="robots" content="' . esc_attr( $context['robots'] ) . '">' . "\n";
		if ( $this->options->enabled( 'social' ) ) {
			echo '<meta property="og:type" content="website">' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $context['title'] ) . '">' . "\n";
			echo '<meta property="og:description" content="' . esc_attr( $context['description'] ) . '">' . "\n";
			echo '<meta property="og:url" content="' . esc_url( $context['canonical'] ) . '">' . "\n";
			echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary">' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $context['title'] ) . '">' . "\n";
			echo '<meta name="twitter:description" content="' . esc_attr( $context['description'] ) . '">' . "\n";
		}
		if ( $this->options->enabled( 'schema' ) ) {
			$schema = array(
				'@context'    => 'https://schema.org',
				'@type'       => 'CollectionPage',
				'name'        => $context['title'],
				'description' => $context['description'],
				'url'         => $context['canonical'],
				'inLanguage'  => get_bloginfo( 'language' ),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
		}
		echo "<!-- /WWB SEO Master Archive -->\n";
	}

	public function redirectDisabledAuthorArchive(): void {
		if ( ! is_author() || $this->options->get( 'author_archives', 'index' ) !== 'disable' ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	public function redirectDisabledDateArchive(): void {
		if ( ! is_date() || $this->options->get( 'date_archives', 'index' ) !== 'disable' ) {
			return;
		}
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	public function redirectAttachmentPage(): void {
		if ( ! is_attachment() || $this->options->get( 'attachment_pages', 'keep' ) !== 'redirect' ) {
			return;
		}
		$attachment = get_queried_object();
		if ( ! $attachment instanceof \WP_Post ) {
			return;
		}
		$target = '';
		if ( $attachment->post_parent > 0 && get_post_status( $attachment->post_parent ) === 'publish' ) {
			$target = (string) get_permalink( $attachment->post_parent );
		}
		if ( $target === '' ) {
			$target = (string) wp_get_attachment_url( $attachment->ID );
		}
		if ( $target === '' ) {
			return;
		}
		wp_safe_redirect( $target, 301 );
		exit;
	}

	public function filterSitemapProvider( mixed $provider, string $name ): mixed {
		if ( $name === 'users' && $this->options->get( 'author_archives', 'index' ) !== 'index' ) {
			return false;
		}
		return $provider;
	}

	private function context(): ?array {
		if ( is_singular() || is_404() ) {
			return null; }
		$title       = get_the_archive_title();
		$description = '';
		$canonical   = $this->currentUrl();
		$robots      = get_option( 'blog_public' ) ? 'index,follow,max-image-preview:large' : 'noindex,nofollow';
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( ! $term instanceof \WP_Term ) {
				return null; }
			$title       = $this->terms->get( $term->term_id, 'title', single_term_title( '', false ) );
			$description = $this->terms->get( $term->term_id, 'description', wp_strip_all_tags( term_description( $term ) ) );
			$termLink    = get_term_link( $term );
			$canonical   = $this->terms->get( $term->term_id, 'canonical', is_wp_error( $termLink ) ? $this->currentUrl() : $termLink );
			$robots      = $this->terms->get( $term->term_id, 'robots', $robots );
		} elseif ( is_search() ) {
			$title       = sprintf( 'Search results for: %s', get_search_query() );
			$description = '';
			$robots      = 'noindex,follow';
		} elseif ( is_author() ) {
			$author      = get_queried_object();
			$title       = $author instanceof \WP_User ? $author->display_name : $title;
			$description = $author instanceof \WP_User ? (string) get_the_author_meta( 'description', $author->ID ) : '';
			if ( $this->options->get( 'author_archives', 'index' ) === 'noindex' ) {
				$robots = 'noindex,follow';
			}
		} elseif ( is_home() ) {
			$postsPage = (int) get_option( 'page_for_posts' );
			$title     = $postsPage ? get_the_title( $postsPage ) : get_bloginfo( 'name' );
		} elseif ( is_date() ) {
			if ( $this->options->get( 'date_archives', 'index' ) === 'noindex' ) {
				$robots = 'noindex,follow';
			}
		} elseif ( ! is_post_type_archive() ) {
			return null; }
		if ( ! get_option( 'blog_public' ) ) {
			$robots = 'noindex,nofollow';
		}
		return compact( 'title', 'description', 'canonical', 'robots' );
	}

	private function currentUrl(): string {
		$page = max( 1, (int) get_query_var( 'paged' ) );
		return (string) get_pagenum_link( $page );
	}

	private function conflict(): bool {
		return $this->options->get( 'conflict_protection', 1 ) && ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) );
	}
}
