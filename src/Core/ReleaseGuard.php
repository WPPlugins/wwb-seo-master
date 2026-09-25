<?php
/** Pre-publish SEO regression guard. @package WWBSEOMA */
namespace WildWebBuilder\SEOMaster\Core;

final class ReleaseGuard {
	public const BASELINE = '_wwb_seo_release_baseline';
	public const SETTINGS = 'wwb_seo_release_guard';
	public const LOG = 'wwb_seo_release_guard_log';
	public const RULES = array( 'new_noindex', 'canonical_changed', 'title_removed', 'description_removed', 'schema_removed' );
	public function __construct( private Meta $meta ) {}
	public function baseline( int $postId ): array {
		$value = get_post_meta( $postId, self::BASELINE, true );
		return is_array( $value ) ? wp_parse_args( $value, $this->snapshot( $postId ) ) : $this->snapshot( $postId );
	}
	public function snapshot( int $postId ): array { return array( 'robots' => $this->meta->get( $postId, 'robots' ), 'canonical' => $this->meta->get( $postId, 'canonical' ), 'title' => $this->meta->get( $postId, 'title' ), 'description' => $this->meta->get( $postId, 'description' ), 'schema_type' => $this->meta->get( $postId, 'schema_type' ), 'url' => (string) get_permalink( $postId ) ); }
	public function capture( int $postId, \WP_Post $post ): void { if ( wp_is_post_revision( $postId ) || wp_is_post_autosave( $postId ) || $post->post_status !== 'publish' ) { return; } update_post_meta( $postId, self::BASELINE, $this->snapshot( $postId ) ); }
	public function settings(): array { $value=get_option(self::SETTINGS,array()); return array( 'blocking' => array_values( array_intersect( is_array($value['blocking']??null)?$value['blocking']:array(), self::RULES ) ) ); }
	public function saveSettings( array $rules ): void { update_option( self::SETTINGS, array( 'blocking' => array_values( array_intersect( array_map( 'sanitize_key', array_filter( $rules, 'is_scalar' ) ), self::RULES ) ) ), false ); }
	public function logOverride( int $postId, array $rules ): void { $log=get_option(self::LOG,array());$log=is_array($log)?$log:array();array_unshift($log,array('created'=>current_time('mysql',true),'post_id'=>$postId,'user_id'=>get_current_user_id(),'rules'=>array_values(array_intersect(array_map('sanitize_key',array_filter($rules,'is_scalar')),self::RULES))));update_option(self::LOG,array_slice($log,0,100),false); }
	public function log(): array { $value=get_option(self::LOG,array()); return is_array($value)?$value:array(); }
}
