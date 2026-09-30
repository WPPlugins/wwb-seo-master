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

final class Breadcrumbs {
	public function __construct( private Options $options ) {}

	public function register(): void {
		add_shortcode( 'wwb_seo_breadcrumbs', array( $this, 'shortcode' ) );
	}

	public function shortcode(): string {
		if ( ! $this->options->enabled( 'breadcrumbs' ) ) {
			return '';}
		$items = $this->items();
		if ( count( $items ) < 2 ) {
			return '';}
		$html = '<nav class="wwb-seo-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'wwb-seo-master' ) . '"><ol>';
		$last = array_key_last( $items );
		foreach ( $items as $index => $item ) {
			$html .= '<li>';
			$html .= $index === $last ? '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>' : '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
			$html .= '</li>';
		}
		return $html . '</ol></nav>';
	}

	public function items(): array {
		$items = array(
			array(
				'name' => $this->siteName(),
				'url'  => home_url( '/' ),
			),
		);
		// The front page has no parent trail. Avoid two entries pointing to the
		// same URL and do not emit an artificial BreadcrumbList for it.
		if ( is_front_page() ) {
			return $items;
		}
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof \WP_Post ) {
				return $items;}
			if ( is_singular( 'post' ) ) {
				$categories = get_the_category( $post->ID );
				if ( $categories ) {
					$category = $categories[0];
					foreach ( array_reverse( get_ancestors( $category->term_id, 'category', 'taxonomy' ) ) as $ancestor ) {
						$term = get_term( $ancestor, 'category' );
						$link = $term && ! is_wp_error( $term ) ? get_term_link( $term ) : new \WP_Error();
						if ( $term && ! is_wp_error( $term ) && ! is_wp_error( $link ) ) {
							$items[] = array(
								'name' => $term->name,
								'url'  => $link,
							);}
					}
					$link = get_term_link( $category );
					if ( ! is_wp_error( $link ) ) {
						$items[] = array(
							'name' => $category->name,
							'url'  => $link,
						);}
				}
			} elseif ( $post->post_parent ) {
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
					$items[] = array(
						'name' => get_the_title( $ancestor ),
						'url'  => get_permalink( $ancestor ),
					);}
			}
			$items[] = array(
				'name' => get_the_title( $post ),
				'url'  => get_permalink( $post ),
			);
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor ) {
					$parent = get_term( $ancestor, $term->taxonomy );
					$link   = $parent && ! is_wp_error( $parent ) ? get_term_link( $parent ) : new \WP_Error();
					if ( $parent && ! is_wp_error( $parent ) && ! is_wp_error( $link ) ) {
						$items[] = array(
							'name' => $parent->name,
							'url'  => $link,
						);}
				}
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$items[] = array(
						'name' => $term->name,
						'url'  => $link,
					);}
			}
		}
		return $items;
	}

	private function siteName(): string {
		$name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		if ( $name === '' ) {
			$name = trim( wp_strip_all_tags( (string) $this->options->get( 'organization_name', '' ) ) );
		}
		if ( $name !== '' ) {
			return $name;
		}

		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return preg_replace( '/^www\./i', '', $host ) ?: home_url( '/' );
	}

	public function schema(): ?array {
		if ( ! $this->options->enabled( 'breadcrumbs' ) ) {
			return null;}
		$items = $this->items();
		if ( count( $items ) < 2 ) {
			return null;}
		return array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array_map(
				static fn( $item, $index )=>array(
					'@type'    => 'ListItem',
					'position' => $index + 1,
					'name'     => $item['name'],
					'item'     => $item['url'],
				),
				$items,
				array_keys( $items )
			),
		);
	}
}
