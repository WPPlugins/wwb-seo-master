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

namespace WildWebBuilder\SEOMaster\Analysis;

final class LanguageRegistry {
	private array $profiles = array(
		'en' => array( 'weak_headings' => array( 'welcome', 'welcome to', 'home', 'front page', 'start' ) ),
		'nb' => array( 'weak_headings' => array( 'velkommen', 'velkommen til', 'forside', 'hjem', 'start' ) ),
		'nn' => array( 'weak_headings' => array( 'velkomen', 'velkomen til', 'framside', 'heim', 'start' ) ),
		'de' => array( 'weak_headings' => array( 'willkommen', 'willkommen bei', 'startseite', 'home' ) ),
		'fr' => array( 'weak_headings' => array( 'bienvenue', 'bienvenue sur', 'accueil' ) ),
		'es' => array( 'weak_headings' => array( 'bienvenido', 'bienvenidos', 'inicio', 'página principal' ) ),
		'nl' => array( 'weak_headings' => array( 'welkom', 'welkom bij', 'home', 'startpagina' ) ),
		'sv' => array( 'weak_headings' => array( 'välkommen', 'välkommen till', 'hem', 'startsida' ) ),
		'da' => array( 'weak_headings' => array( 'velkommen', 'velkommen til', 'hjem', 'forside' ) ),
	);

	public function detect( int $postId ): string {
		$locale = (string) apply_filters( 'wwb_seo_post_locale', get_locale(), $postId );
		$code   = strtolower( substr( str_replace( '_', '-', $locale ), 0, 2 ) );
		return isset( $this->profiles[ $code ] ) ? $code : 'en';
	}

	public function profile( string $language ): array {
		return $this->profiles[ $language ] ?? $this->profiles['en'];
	}

	public function register( string $language, array $profile ): void {
		$this->profiles[ strtolower( $language ) ] = $profile;
	}
}
