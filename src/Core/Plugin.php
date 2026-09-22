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

namespace WildWebBuilder\SEOMaster\Core;

use WildWebBuilder\SEOMaster\Admin\Editor;
use WildWebBuilder\SEOMaster\Admin\Dashboard;
use WildWebBuilder\SEOMaster\Admin\Settings;
use WildWebBuilder\SEOMaster\Admin\Audit;
use WildWebBuilder\SEOMaster\Admin\SearchConsolePage;
use WildWebBuilder\SEOMaster\Admin\TechnicalAuditPage;
use WildWebBuilder\SEOMaster\Admin\AISettingsPage;
use WildWebBuilder\SEOMaster\Admin\BacklinkCenterPage;
use WildWebBuilder\SEOMaster\AI\OpenAIClient;
use WildWebBuilder\SEOMaster\AI\Assistant;
use WildWebBuilder\SEOMaster\Analysis\Analyzer;
use WildWebBuilder\SEOMaster\Analysis\ContentDocument;
use WildWebBuilder\SEOMaster\Analysis\LanguageRegistry;
use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;
use WildWebBuilder\SEOMaster\Analysis\InternalLinks;
use WildWebBuilder\SEOMaster\Analysis\SmartFinisher;
use WildWebBuilder\SEOMaster\Frontend\Presenter;
use WildWebBuilder\SEOMaster\Frontend\SchemaGraph;
use WildWebBuilder\SEOMaster\Frontend\ArchivePresenter;
use WildWebBuilder\SEOMaster\Frontend\Breadcrumbs;
use WildWebBuilder\SEOMaster\Frontend\AnswerBlocks;
use WildWebBuilder\SEOMaster\Integrations\Multilingual;
use WildWebBuilder\SEOMaster\Integrations\PageBuilders;
use WildWebBuilder\SEOMaster\Integrations\WooCommerce;

final class Plugin {
	private static ?self $instance = null;

	public static function boot(): void {
		if ( self::$instance ) {
			return; }
		self::$instance = new self();
		self::$instance->register();
	}

	public static function activate( bool $networkWide = false ): void {
		if ( $networkWide && is_multisite() ) {
			self::forEachSite( array( self::class, 'activateSite' ) );
			return;
		}
		self::activateSite();
	}

	private static function activateSite(): void {
		update_option( 'wwb_seo_schema_version', 571, false );
		add_rewrite_rule( '^wwb-seo-sitemap\.xml$', 'index.php?wwb_seo_legacy_sitemap=1', 'top' );
		add_rewrite_rule( '^llms\.txt$', 'index.php?wwb_seo_llms_txt=1', 'top' );
		flush_rewrite_rules();
	}

	public static function deactivate( bool $networkWide = false ): void {
		if ( $networkWide && is_multisite() ) {
			self::forEachSite( 'flush_rewrite_rules' );
			return;
		}
		flush_rewrite_rules();
	}

	private static function forEachSite( callable $callback ): void {
		$offset = 0;
		do {
			$siteIds = get_sites(
				array(
					'fields' => 'ids',
					'number' => 100,
					'offset' => $offset,
				)
			);
			foreach ( $siteIds as $siteId ) {
				switch_to_blog( (int) $siteId );
				try {
					call_user_func( $callback );
				} finally {
					restore_current_blog();}
			}
			$count   = count( $siteIds );
			$offset += $count;
		} while ( $count === 100 );
	}

	public static function maybeUpgrade(): void {
		if ( (int) get_option( 'wwb_seo_schema_version', 0 ) >= 571 ) {
			return;}
		flush_rewrite_rules( false );
		update_option( 'wwb_seo_schema_version', 571, false );
	}

	private function register(): void {
		$meta              = new Meta();
		$termMeta          = new TermMeta();
		$options           = new Options();
		$environment       = new Environment();
		$languages         = new LanguageRegistry();
		$analyzer          = new Analyzer( $meta, $languages, new ContentDocument() );
		$breadcrumbs       = new Breadcrumbs( $options );
		$answerBlocks      = new AnswerBlocks();
		$schemaBuilder     = new SchemaBuilder();
		$indexability      = new Indexability( $meta, $termMeta );
		$frontend          = new Presenter( $meta, $options, new SchemaGraph( $meta, $options, $breadcrumbs, $schemaBuilder ) );
		$archives          = new ArchivePresenter( $termMeta, $options );
		$internalLinks     = new InternalLinks( $meta );
		$finisher          = new SmartFinisher( $meta, $analyzer, new ContentDocument() );
		$secretStore       = new SecretStore();
		$openAI            = new OpenAIClient( $secretStore );
		$aiAssistant       = new Assistant( $openAI, $meta );
		$aiSettings        = new AISettingsPage( $openAI );
		$backlinkCenter    = new BacklinkCenter();
		$backlinkPage      = new BacklinkCenterPage( $backlinkCenter, $openAI );
		$editor            = new Editor( $meta, $analyzer, $schemaBuilder, $internalLinks, $finisher, $openAI );
		$redirects         = new Redirects( $options );
		$sitemap           = new Sitemap( $options );
		$llms              = new LlmsTxt( $options, $meta, $indexability );
		$crawlerPolicy     = new CrawlerPolicy( $options );
		$monitor           = new NotFoundMonitor( $options );
		$migration         = new Migration( $meta );
		$transfer          = new Transfer( $options, $redirects );
		$settings          = new Settings( $options, $redirects, $monitor, $migration, $transfer );
		$audit             = new Audit( $analyzer );
		$searchConsole     = new SearchConsole();
		$searchConsolePage = new SearchConsolePage( $searchConsole, $options );
		$technicalScanner  = new TechnicalScanner( $meta, $schemaBuilder );
		$technicalPage     = new TechnicalAuditPage( $technicalScanner );
		$dashboard         = new Dashboard( $options, $environment, $meta );
		$multilingual      = new Multilingual();
		$builders          = new PageBuilders();
		$woocommerce       = new WooCommerce();

		add_action( 'init', array( $meta, 'register' ) );
		add_action( 'init', array( $breadcrumbs, 'register' ) );
		add_action( 'init', array( $answerBlocks, 'register' ) );
		add_action( 'init', array( $multilingual, 'register' ) );
		add_action( 'init', array( $builders, 'register' ) );
		add_action( 'init', array( $woocommerce, 'register' ) );
		add_action( 'init', array( $termMeta, 'register' ) );
		add_action( 'init', array( $options, 'migrateV3' ), 5 );
		add_action( 'init', array( self::class, 'maybeUpgrade' ), 99 );
		add_action( 'init', array( $sitemap, 'rewrite' ) );
		add_action( 'init', array( $llms, 'rewrite' ) );
		add_action( 'admin_init', array( $options, 'register' ) );
		add_action( 'admin_init', array( $editor, 'columns' ) );
		add_action( 'admin_enqueue_scripts', array( $editor, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $settings, 'assets' ) );
		add_action( 'admin_menu', array( $settings, 'menu' ) );
		add_action( 'admin_menu', array( $dashboard, 'menu' ) );
		add_action( 'admin_menu', array( $audit, 'menu' ) );
		add_action( 'admin_menu', array( $searchConsolePage, 'menu' ) );
		add_action( 'admin_menu', array( $technicalPage, 'menu' ) );
		add_action( 'admin_menu', array( $aiSettings, 'menu' ) );
		add_action( 'admin_menu', array( $backlinkPage, 'menu' ) );
		add_action( 'admin_post_wwb_seo_add_redirect', array( $settings, 'addRedirect' ) );
		add_action( 'admin_post_wwb_seo_delete_redirect', array( $settings, 'deleteRedirect' ) );
		add_action( 'admin_post_wwb_seo_migrate', array( $settings, 'migrate' ) );
		add_action( 'admin_post_wwb_seo_rollback', array( $settings, 'rollback' ) );
		add_action( 'admin_post_wwb_seo_export', array( $settings, 'export' ) );
		add_action( 'admin_post_wwb_seo_import', array( $settings, 'import' ) );
		add_action( 'admin_post_wwb_seo_clear_404', array( $settings, 'clearNotFound' ) );
		add_action( 'admin_post_wwb_seo_rebuild_audit', array( $audit, 'rebuild' ) );
		add_action( 'admin_post_wwb_seo_search_console_credentials', array( $searchConsolePage, 'saveCredentials' ) );
		add_action( 'admin_post_wwb_seo_search_console_callback', array( $searchConsolePage, 'callback' ) );
		add_action( 'admin_post_wwb_seo_search_console_property', array( $searchConsolePage, 'saveProperty' ) );
		add_action( 'admin_post_wwb_seo_search_console_disconnect', array( $searchConsolePage, 'disconnect' ) );
		add_action( 'admin_post_wwb_seo_search_console_refresh', array( $searchConsolePage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_search_console_inspect', array( $searchConsolePage, 'inspect' ) );
		add_action( 'admin_post_wwb_seo_technical_scan', array( $technicalPage, 'scan' ) );
		add_action( 'admin_post_wwb_seo_save_setup', array( $dashboard, 'saveSetup' ) );
		add_action( 'admin_post_wwb_seo_ai_settings', array( $aiSettings, 'save' ) );
		add_action( 'admin_post_wwb_seo_backlink_settings', array( $backlinkPage, 'saveSettings' ) );
		add_action( 'admin_post_wwb_seo_backlink_save', array( $backlinkPage, 'saveItem' ) );
		add_action( 'admin_post_wwb_seo_backlink_delete', array( $backlinkPage, 'deleteItem' ) );
		add_action( 'admin_post_wwb_seo_backlink_ideas', array( $backlinkPage, 'generateIdeas' ) );
		add_action( 'admin_post_wwb_seo_backlink_adopt', array( $backlinkPage, 'adoptIdea' ) );
		add_action( 'admin_post_wwb_seo_backlink_ai', array( $backlinkPage, 'generateAICandidates' ) );
		add_action( 'admin_post_wwb_seo_backlink_ai_adopt', array( $backlinkPage, 'adoptAICandidates' ) );
		add_action( 'wp_ajax_wwb_seo_ai_analyze', array( $aiAssistant, 'ajaxAnalyze' ) );
		add_action( 'add_meta_boxes', array( $editor, 'boxes' ) );
		add_action( 'save_post', array( $editor, 'save' ) );
		add_action( 'post_updated', array( $redirects, 'trackPostUpdate' ), 10, 3 );
		add_action( 'edit_form_top', array( $redirects, 'adminNotice' ) );
		add_filter( 'document_title_parts', array( $frontend, 'title' ), 20 );
		add_filter( 'document_title_parts', array( $archives, 'title' ), 21 );
		add_action( 'wp', array( $frontend, 'prepare' ) );
		add_action( 'wp', array( $archives, 'prepare' ) );
		add_action( 'wp_head', array( $frontend, 'render' ), 1 );
		add_action( 'wp_head', array( $archives, 'render' ), 1 );
		add_action( 'template_redirect', array( $redirects, 'handle' ), 0 );
		add_action( 'template_redirect', array( $archives, 'redirectDisabledAuthorArchive' ), 0 );
		add_action( 'template_redirect', array( $archives, 'redirectDisabledDateArchive' ), 0 );
		add_action( 'template_redirect', array( $archives, 'redirectAttachmentPage' ), 0 );
		add_action( 'template_redirect', array( $sitemap, 'legacyRedirect' ), 1 );
		add_action( 'template_redirect', array( $llms, 'render' ), 2 );
		add_action( 'template_redirect', array( $monitor, 'log' ), 99 );
		add_filter( 'robots_txt', array( $sitemap, 'robots' ), 10, 2 );
		add_filter( 'robots_txt', array( $crawlerPolicy, 'robots' ), 20, 2 );
		add_filter( 'wp_sitemaps_enabled', array( $sitemap, 'enabled' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $archives, 'filterSitemapProvider' ), 10, 2 );
		add_filter( 'wp_sitemaps_posts_query_args', array( $indexability, 'filterPostQuery' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( $indexability, 'filterTermQuery' ), 10, 2 );
		add_action( 'save_post', array( $indexability, 'invalidatePost' ), 30 );
		add_action( 'edited_term', array( $indexability, 'invalidateTerm' ), 30, 3 );
		add_action( 'delete_term', array( $indexability, 'invalidateTerm' ), 30, 3 );
		add_action( 'before_delete_post', array( $analyzer, 'invalidate' ) );
		add_action( 'init', array( $redirects, 'migrateV3' ), 20 );
		do_action( 'wwb_seo_modules_loaded', $meta, $languages, $analyzer, $options, $redirects );
	}
}
