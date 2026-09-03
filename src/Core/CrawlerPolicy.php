<?php
/**
 * Role-aware AI crawler controls.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class CrawlerPolicy {
	public function __construct( private Options $options ) {}

	public function robots( string $output, bool $public ): string {
		if ( ! $public || ! $this->options->enabled( 'crawler_controls' ) ) {
			return $output;}
		$groups = array(
			'ai_search'   => array( 'OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot' ),
			'ai_user'     => array( 'ChatGPT-User', 'Claude-User', 'Perplexity-User' ),
			'ai_training' => array( 'GPTBot', 'ClaudeBot', 'Google-Extended', 'CCBot' ),
		);
		foreach ( $groups as $setting => $agents ) {
			$policy = (string) $this->options->get( $setting, 'allow' );
			foreach ( $agents as $agent ) {
				$marker = 'User-agent: ' . $agent;
				if ( str_contains( $output, $marker ) ) {
					continue;}
				$output .= "\n" . $marker . "\n" . ( $policy === 'block' ? 'Disallow: /' : 'Allow: /' ) . "\n";
			}
		}
		return $output;
	}
}
