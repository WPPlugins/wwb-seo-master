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
use WildWebBuilder\SEOMaster\Core\SchemaDefaults;

final class SchemaGraph {
	public function __construct( private Meta $meta, private Options $options, private ?Breadcrumbs $breadcrumbs = null, private ?\WildWebBuilder\SEOMaster\Core\SchemaBuilder $builder = null, private ?SchemaDefaults $defaults = null ) {
		$this->defaults ??= new SchemaDefaults( $this->builder );
	}

	public function build( int $postId, string $title, string $description, string $canonical ): array {
		$custom = json_decode( $this->meta->get( $postId, 'schema_json' ), true );
		if ( is_array( $custom ) ) {
			return $custom; }
		$siteId           = trailingslashit( home_url( '/' ) ) . '#website';
		$orgId            = trailingslashit( home_url( '/' ) ) . '#organization';
		$pageId           = $canonical . '#webpage';
		$identityType     = $this->options->get( 'site_type', 'organization' ) === 'person' ? 'Person' : 'Organization';
		$organizationName = $this->siteName();
		$organization     = array(
			'@type' => $identityType,
			'@id'   => $orgId,
			'name'  => $organizationName,
			'url'   => home_url( '/' ),
		);
		$logo             = (string) $this->options->get( 'organization_logo', '' );
		if ( $logo !== '' ) {
			$logoId                = trailingslashit( home_url( '/' ) ) . '#logo';
			$organization['logo']  = array( '@id' => $logoId );
			$organization['image'] = array( '@id' => $logoId );
		}
		$sameAsValue = $this->options->get( 'organization_same_as', array() );
		$splitSameAs = is_string( $sameAsValue ) ? preg_split( '/\R/u', $sameAsValue, -1, PREG_SPLIT_NO_EMPTY ) : array();
		$sameAs      = is_array( $sameAsValue ) ? $sameAsValue : ( is_array( $splitSameAs ) ? $splitSameAs : array() );
		if ( $sameAs !== array() ) {
			$organization['sameAs'] = array_values( $sameAs );}
		$email     = (string) $this->options->get( 'organization_email', '' );
		$telephone = (string) $this->options->get( 'organization_telephone', '' );
		if ( $email !== '' || $telephone !== '' ) {
			$organization['contactPoint'] = array_filter(
				array(
					'@type'     => 'ContactPoint',
					'email'     => $email,
					'telephone' => $telephone,
				)
			);}
		$website = array(
			'@type'      => 'WebSite',
			'@id'        => $siteId,
			'url'        => home_url( '/' ),
			'name'       => $organizationName,
			'publisher'  => array( '@id' => $orgId ),
			'inLanguage' => apply_filters( 'wwb_seo_post_locale', get_bloginfo( 'language' ), $postId ),
		);
		$page    = array(
			'@type'         => 'WebPage',
			'@id'           => $pageId,
			'url'           => $canonical,
			'name'          => $title,
			'description'   => $description,
			'isPartOf'      => array( '@id' => $siteId ),
			'inLanguage'    => apply_filters( 'wwb_seo_post_locale', get_bloginfo( 'language' ), $postId ),
			'datePublished' => get_the_date( 'c', $postId ),
			'dateModified'  => get_the_modified_date( 'c', $postId ),
		);
		$graph   = array( $organization );
		if ( $logo !== '' ) {
			$graph[] = array(
				'@type'      => 'ImageObject',
				'@id'        => $logoId,
				'url'        => $logo,
				'contentUrl' => $logo,
			);}
		$graph[]   = $website;
		$graph[]   = $page;
		$pageIndex = array_key_last( $graph );
		if ( $this->builder ) {
			$fallback = $this->defaults->typeForPost( $postId );
			$type     = $this->meta->get( $postId, 'schema_type', $fallback );
			$node     = $this->builder->node( $postId, $type, $this->builder->data( $postId ), $canonical, $title, $description );
			if ( $node !== array() ) {
				$graph[]                           = $node;
				$graph[ $pageIndex ]['mainEntity'] = array( '@id' => $node['@id'] );
			}
		}
		$breadcrumbs = $this->breadcrumbs?->schema();
		if ( $breadcrumbs ) {
			$breadcrumbs['@id']                = $canonical . '#breadcrumb';
			$graph[]                           = $breadcrumbs;
			$graph[ $pageIndex ]['breadcrumb'] = array( '@id' => $breadcrumbs['@id'] );}
		return apply_filters(
			'wwb_seo_schema_graph',
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			$postId
		);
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
}
