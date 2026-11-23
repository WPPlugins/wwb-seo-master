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
use WildWebBuilder\SEOMaster\Admin\ContentPortfolioPage;
use WildWebBuilder\SEOMaster\Admin\AccessPage;
use WildWebBuilder\SEOMaster\Admin\TemplatesPage;
use WildWebBuilder\SEOMaster\Admin\SitemapPage;
use WildWebBuilder\SEOMaster\Admin\SchemaDefaultsPage;
use WildWebBuilder\SEOMaster\Admin\SchemaHealthPage;
use WildWebBuilder\SEOMaster\Admin\OpportunityCenterPage;
use WildWebBuilder\SEOMaster\Admin\VersionStatus;
use WildWebBuilder\SEOMaster\Admin\CannibalizationPage;
use WildWebBuilder\SEOMaster\Admin\GrowthCenterPage;
use WildWebBuilder\SEOMaster\Admin\ImpactLabPage;
use WildWebBuilder\SEOMaster\Admin\IndexIntelligencePage;
use WildWebBuilder\SEOMaster\Admin\AutopilotPage;
use WildWebBuilder\SEOMaster\Admin\KeywordMapPage;
use WildWebBuilder\SEOMaster\Admin\InternalLinkGraphPage;
use WildWebBuilder\SEOMaster\Admin\ReleaseGuardPage;
use WildWebBuilder\SEOMaster\Admin\AISearchReadinessPage;
use WildWebBuilder\SEOMaster\Admin\TopicalAuthorityPage;
use WildWebBuilder\SEOMaster\Admin\ContentQualityPage;
use WildWebBuilder\SEOMaster\Admin\LinkIntelligencePage;
use WildWebBuilder\SEOMaster\Admin\TaxonomyLanguagePage;
use WildWebBuilder\SEOMaster\Admin\SEOAbilitiesPage;
use WildWebBuilder\SEOMaster\Admin\ReviewPrompt;
use WildWebBuilder\SEOMaster\Admin\SeoGuidePage;
use WildWebBuilder\SEOMaster\Admin\AboutPage;
use WildWebBuilder\SEOMaster\Admin\Navigation;
use WildWebBuilder\SEOMaster\Admin\WooCommercePage;
use WildWebBuilder\SEOMaster\AI\OpenAIClient;
use WildWebBuilder\SEOMaster\AI\Assistant;
use WildWebBuilder\SEOMaster\Analysis\Analyzer;
use WildWebBuilder\SEOMaster\Analysis\ContentDocument;
use WildWebBuilder\SEOMaster\Analysis\LanguageRegistry;
use WildWebBuilder\SEOMaster\Analysis\TechnicalScanner;
use WildWebBuilder\SEOMaster\Analysis\RenderedInspector;
use WildWebBuilder\SEOMaster\Analysis\InternalLinks;
use WildWebBuilder\SEOMaster\Analysis\ContentPortfolio;
use WildWebBuilder\SEOMaster\Analysis\OpportunityCenter;
use WildWebBuilder\SEOMaster\Analysis\CannibalizationCenter;
use WildWebBuilder\SEOMaster\Analysis\GrowthCenter;
use WildWebBuilder\SEOMaster\Analysis\ImpactLab;
use WildWebBuilder\SEOMaster\Analysis\IndexIntelligence;
use WildWebBuilder\SEOMaster\Analysis\SmartFinisher;
use WildWebBuilder\SEOMaster\Analysis\Autopilot;
use WildWebBuilder\SEOMaster\Analysis\KeywordMap;
use WildWebBuilder\SEOMaster\Analysis\InternalLinkGraph;
use WildWebBuilder\SEOMaster\Analysis\AISearchReadiness;
use WildWebBuilder\SEOMaster\Analysis\TopicalAuthority;
use WildWebBuilder\SEOMaster\Analysis\ContentQuality;
use WildWebBuilder\SEOMaster\Analysis\LinkIntelligence;
use WildWebBuilder\SEOMaster\Analysis\TaxonomyLanguageIntelligence;
use WildWebBuilder\SEOMaster\Analysis\WooCommerceSEO;
use WildWebBuilder\SEOMaster\Frontend\Presenter;
use WildWebBuilder\SEOMaster\Frontend\SchemaGraph;
use WildWebBuilder\SEOMaster\Frontend\ArchivePresenter;
use WildWebBuilder\SEOMaster\Frontend\Breadcrumbs;
use WildWebBuilder\SEOMaster\Frontend\AnswerBlocks;
use WildWebBuilder\SEOMaster\Frontend\SiteVerification;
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
		update_option( 'wwb_seo_schema_version', 5200, false );
		add_option( 'wwb_seo_activated_at', time(), '', false );
		Capabilities::install();
		add_rewrite_rule( '^wwb-seo-sitemap\.xml$', 'index.php?wwb_seo_legacy_sitemap=1', 'top' );
		add_rewrite_rule( '^llms\.txt$', 'index.php?wwb_seo_llms_txt=1', 'top' );
		add_rewrite_rule( '^([a-f0-9]{32})\.txt$', 'index.php?wwb_seo_indexnow_key=$matches[1]', 'top' );
		flush_rewrite_rules();
	}

	public static function deactivate( bool $networkWide = false ): void {
		if ( $networkWide && is_multisite() ) {
			self::forEachSite( array( self::class, 'deactivateSite' ) );
			return;
		}
		self::deactivateSite();
	}

	private static function deactivateSite(): void {
		wp_clear_scheduled_hook( 'wwb_seo_indexnow_process' );
		wp_clear_scheduled_hook( Autopilot::HOOK );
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
		Capabilities::maybeInstall();
		if ( (int) get_option( 'wwb_seo_schema_version', 0 ) >= 5200 ) {
			return;}
		flush_rewrite_rules( false );
		update_option( 'wwb_seo_schema_version', 5200, false );
	}

	private function register(): void {
		$meta              = new Meta();
		$revisions         = new SEORevisions( $meta );
		$releaseGuard      = new ReleaseGuard( $meta );
		$termMeta          = new TermMeta();
		$options           = new Options();
		$templates         = new Templates();
		$sitemapControls   = new SitemapControls();
		$environment       = new Environment();
		$languages         = new LanguageRegistry();
		$analyzer          = new Analyzer( $meta, $languages, new ContentDocument() );
		$breadcrumbs       = new Breadcrumbs( $options );
		$answerBlocks      = new AnswerBlocks();
		$schemaBuilder     = new SchemaBuilder();
		$schemaDefaults    = new SchemaDefaults( $schemaBuilder );
		$indexability      = new Indexability( $meta, $termMeta );
		$indexNow         = new IndexNow( $options, $meta );
		$verification     = new SiteVerification( $options );
		$frontend          = new Presenter( $meta, $options, new SchemaGraph( $meta, $options, $breadcrumbs, $schemaBuilder, $schemaDefaults ), $templates );
		$archives          = new ArchivePresenter( $termMeta, $options );
		$internalLinks     = new InternalLinks( $meta );
		$contentPortfolio  = new ContentPortfolio( $meta );
		$contentPage       = new ContentPortfolioPage( $contentPortfolio, $meta, $revisions );
		$accessPage        = new AccessPage();
		$templatesPage     = new TemplatesPage( $templates );
		$sitemapPage       = new SitemapPage( $sitemapControls );
		$schemaDefaultsPage = new SchemaDefaultsPage( $schemaDefaults, $schemaBuilder );
		$finisher          = new SmartFinisher( $meta, $analyzer, new ContentDocument() );
		$autopilot         = new Autopilot( $meta, $analyzer, $finisher, $revisions );
		$autopilotPage     = new AutopilotPage( $autopilot );
		$keywordMap        = new KeywordMap( $meta );
		$keywordMapPage    = new KeywordMapPage( $keywordMap );
		$linkGraph         = new InternalLinkGraph( $meta, $keywordMap, $contentPortfolio );
		$linkGraphPage     = new InternalLinkGraphPage( $linkGraph );
		$releaseGuardPage  = new ReleaseGuardPage( $releaseGuard );
		$searchConsole     = new SearchConsole();
		$aiReadiness       = new AISearchReadiness( $meta, $options );
		$aiReadinessPage   = new AISearchReadinessPage( $aiReadiness, $searchConsole, $options );
		$topicalAuthority  = new TopicalAuthority( $keywordMap, $linkGraph, $aiReadiness );
		$topicalPage       = new TopicalAuthorityPage( $topicalAuthority );
		$contentQuality    = new ContentQuality( $meta, new ContentDocument(), $keywordMap );
		$contentQualityPage = new ContentQualityPage( $contentQuality );
		$reviewPrompt      = new ReviewPrompt();
		$seoGuidePage      = new SeoGuidePage();
		$aboutPage         = new AboutPage();
		$navigation        = new Navigation( $options );
		$secretStore       = new SecretStore();
		$openAI            = new OpenAIClient( $secretStore );
		$aiAssistant       = new Assistant( $openAI, $meta, $searchConsole, $options );
		$aiSettings        = new AISettingsPage( $openAI );
		$backlinkCenter    = new BacklinkCenter();
		$backlinkPage      = new BacklinkCenterPage( $backlinkCenter, $openAI );
		$editor            = new Editor( $meta, $analyzer, $schemaBuilder, $internalLinks, $finisher, $openAI, $revisions, $schemaDefaults, $releaseGuard );
		$redirects         = new Redirects( $options );
		$redirectCsv       = new RedirectCsv( $redirects );
		$sitemap           = new Sitemap( $options );
		$llms              = new LlmsTxt( $options, $meta, $indexability );
		$crawlerPolicy     = new CrawlerPolicy( $options );
		$monitor           = new NotFoundMonitor( $options );
		$migration         = new Migration( $meta, $revisions );
		$transfer          = new Transfer( $options, $redirects );
		$audit             = new Audit( $analyzer );
		$searchConsolePage = new SearchConsolePage( $searchConsole, $options );
		$technicalScanner  = new TechnicalScanner( $meta, $schemaBuilder, $schemaDefaults, new RenderedInspector() );
		$technicalPage     = new TechnicalAuditPage( $technicalScanner );
		$schemaHealthPage  = new SchemaHealthPage( $technicalScanner );
		$linkIntelligence  = new LinkIntelligence( $meta );
		$linkIntelPage     = new LinkIntelligencePage( $linkIntelligence );
		$taxonomyLanguage  = new TaxonomyLanguageIntelligence( $meta, $termMeta );
		$taxonomyPage      = new TaxonomyLanguagePage( $taxonomyLanguage );
		$seoAbilities      = new SEOAbilities( $meta, $technicalScanner, $linkIntelligence, $taxonomyLanguage );
		$seoAbilitiesPage  = new SEOAbilitiesPage( $seoAbilities );
		$opportunityCenter = new OpportunityCenter( $technicalScanner, $contentPortfolio, $searchConsole );
		$opportunityPage   = new OpportunityCenterPage( $opportunityCenter );
		$versionStatus     = new VersionStatus();
		$cannibalization   = new CannibalizationCenter( $searchConsole );
		$cannibalPage      = new CannibalizationPage( $cannibalization );
		$growthCenter      = new GrowthCenter( $searchConsole, $revisions, $meta );
		$growthPage        = new GrowthCenterPage( $growthCenter );
		$impactLab         = new ImpactLab( $searchConsole, $revisions, $meta, $finisher );
		$impactPage        = new ImpactLabPage( $impactLab );
		$indexCenter       = new IndexIntelligence( $meta, $options, $indexability, $sitemapControls, $searchConsole );
		$indexPage         = new IndexIntelligencePage( $indexCenter );
		$dashboard         = new Dashboard( $options, $environment, $meta, $opportunityCenter, $cannibalization, $growthCenter, $technicalScanner, $monitor );
		$settings          = new Settings( $options, $redirects, $monitor, $migration, $transfer, $redirectCsv, $dashboard );
		$multilingual      = new Multilingual();
		$builders          = new PageBuilders();
		$woocommerce       = new WooCommerce( $options );
		$woocommerceSEO    = new WooCommerceSEO( $meta );
		$woocommercePage   = new WooCommercePage( $woocommerceSEO, $options );

		add_action( 'init', array( $meta, 'register' ) );
		add_action( 'init', array( $breadcrumbs, 'register' ) );
		add_action( 'init', array( $answerBlocks, 'register' ) );
		add_action( 'init', array( $multilingual, 'register' ) );
		add_action( 'init', array( $builders, 'register' ) );
		add_action( 'init', array( $woocommerce, 'register' ) );
		add_action( 'init', array( $termMeta, 'register' ) );
		add_action( 'wp_abilities_api_categories_init', array( $seoAbilities, 'registerCategory' ) );
		add_action( 'wp_abilities_api_init', array( $seoAbilities, 'register' ) );
		add_action( 'init', array( $options, 'migrateV3' ), 5 );
		add_action( 'init', array( self::class, 'maybeUpgrade' ), 99 );
		add_action( 'init', array( $sitemap, 'rewrite' ) );
		add_action( 'init', array( $indexNow, 'rewrite' ) );
		add_action( 'init', array( $llms, 'rewrite' ) );
		add_action( 'admin_init', array( $options, 'register' ) );
		add_action( 'admin_init', array( $templates, 'register' ) );
		add_action( 'admin_init', array( $sitemapControls, 'register' ) );
		add_action( 'admin_init', array( $schemaDefaults, 'register' ) );
		add_filter( 'option_page_capability_wwb_seo_v4', static fn() => Capabilities::MANAGE_SETTINGS );
		add_filter( 'option_page_capability_wwb_seo_templates', static fn() => Capabilities::MANAGE_SETTINGS );
		add_filter( 'option_page_capability_wwb_seo_sitemap_controls', static fn() => Capabilities::MANAGE_SETTINGS );
		add_filter( 'option_page_capability_wwb_seo_schema_defaults', static fn() => Capabilities::MANAGE_SETTINGS );
		add_action( 'admin_init', array( $editor, 'columns' ) );
		add_action( 'admin_enqueue_scripts', array( $editor, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $editor, 'listAssets' ) );
		add_action( 'admin_enqueue_scripts', array( $settings, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $searchConsolePage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $contentPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $templatesPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $opportunityPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $technicalPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $versionStatus, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $cannibalPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $growthPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $impactPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $indexPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $autopilotPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $keywordMapPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $linkGraphPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $releaseGuardPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $aiReadinessPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $topicalPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $contentQualityPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $linkIntelPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $taxonomyPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $seoAbilitiesPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $reviewPrompt, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $seoGuidePage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $aboutPage, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $navigation, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $woocommercePage, 'assets' ) );
		add_action( 'current_screen', array( $navigation, 'contextualHelp' ) );
		add_action( 'admin_enqueue_scripts', array( $dashboard, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( $audit, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( $versionStatus, 'register' ) );
		add_action( 'admin_menu', array( $settings, 'menu' ) );
		add_action( 'admin_menu', array( $dashboard, 'menu' ) );
		add_action( 'admin_menu', array( $audit, 'menu' ) );
		add_action( 'admin_menu', array( $searchConsolePage, 'menu' ) );
		add_action( 'admin_menu', array( $technicalPage, 'menu' ) );
		add_action( 'admin_menu', array( $aiSettings, 'menu' ) );
		add_action( 'admin_menu', array( $backlinkPage, 'menu' ) );
		add_action( 'admin_menu', array( $contentPage, 'menu' ) );
		add_action( 'admin_menu', array( $accessPage, 'menu' ) );
		add_action( 'admin_menu', array( $templatesPage, 'menu' ) );
		add_action( 'admin_menu', array( $sitemapPage, 'menu' ) );
		add_action( 'admin_menu', array( $schemaDefaultsPage, 'menu' ) );
		add_action( 'admin_menu', array( $schemaHealthPage, 'menu' ) );
		add_action( 'admin_menu', array( $opportunityPage, 'menu' ) );
		add_action( 'admin_menu', array( $cannibalPage, 'menu' ) );
		add_action( 'admin_menu', array( $growthPage, 'menu' ) );
		add_action( 'admin_menu', array( $impactPage, 'menu' ) );
		add_action( 'admin_menu', array( $indexPage, 'menu' ) );
		add_action( 'admin_menu', array( $autopilotPage, 'menu' ) );
		add_action( 'admin_menu', array( $keywordMapPage, 'menu' ) );
		add_action( 'admin_menu', array( $linkGraphPage, 'menu' ) );
		add_action( 'admin_menu', array( $releaseGuardPage, 'menu' ) );
		add_action( 'admin_menu', array( $aiReadinessPage, 'menu' ) );
		add_action( 'admin_menu', array( $topicalPage, 'menu' ) );
		add_action( 'admin_menu', array( $contentQualityPage, 'menu' ) );
		add_action( 'admin_menu', array( $linkIntelPage, 'menu' ) );
		add_action( 'admin_menu', array( $taxonomyPage, 'menu' ) );
		add_action( 'admin_menu', array( $seoAbilitiesPage, 'menu' ) );
		add_action( 'admin_menu', array( $seoGuidePage, 'menu' ) );
		add_action( 'admin_menu', array( $aboutPage, 'menu' ) );
		add_action( 'admin_menu', array( $navigation, 'menu' ) );
		add_action( 'admin_menu', array( $woocommercePage, 'menu' ) );
		add_action( 'admin_menu', array( $navigation, 'organize' ), 999 );
		add_filter( 'submenu_file', array( $navigation, 'activeWorkspace' ) );
		add_action( 'admin_notices', array( $reviewPrompt, 'render' ) );
		add_action( 'admin_post_wwb_seo_dismiss_review', array( $reviewPrompt, 'dismiss' ) );
		add_action( 'admin_post_wwb_seo_ai_readiness_refresh', array( $aiReadinessPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_topical_authority_refresh', array( $topicalPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_content_quality_refresh', array( $contentQualityPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_link_intelligence_scan', array( $linkIntelPage, 'scan' ) );
		add_action( 'admin_post_wwb_seo_taxonomy_language_scan', array( $taxonomyPage, 'scan' ) );
		add_action( 'admin_post_wwb_seo_abilities_save', array( $seoAbilitiesPage, 'save' ) );
		add_action( 'admin_post_wwb_seo_release_guard_save', array( $releaseGuardPage, 'save' ) );
		add_action( 'wp_ajax_wwb_seo_release_guard_override', array( $releaseGuardPage, 'logOverride' ) );
		add_action( 'admin_post_wwb_seo_link_graph_refresh', array( $linkGraphPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_link_graph_status', array( $linkGraphPage, 'status' ) );
		add_action( 'admin_post_wwb_seo_keyword_map_refresh', array( $keywordMapPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_keyword_map_save', array( $keywordMapPage, 'save' ) );
		add_action( 'admin_post_wwb_seo_autopilot_scan', array( $autopilotPage, 'scan' ) );
		add_action( 'admin_post_wwb_seo_autopilot_control', array( $autopilotPage, 'control' ) );
		add_action( 'admin_post_wwb_seo_autopilot_apply', array( $autopilotPage, 'apply' ) );
		add_action( 'admin_post_wwb_seo_autopilot_dismiss', array( $autopilotPage, 'dismiss' ) );
		add_action( 'wp_ajax_wwb_seo_autopilot_status', array( $autopilotPage, 'status' ) );
		add_action( Autopilot::HOOK, array( $autopilot, 'processBatch' ) );
		add_action( 'admin_post_wwb_seo_refresh_opportunities', array( $opportunityPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_opportunity_status', array( $opportunityPage, 'updateStatus' ) );
		add_action( 'admin_post_wwb_seo_check_updates', array( $versionStatus, 'check' ) );
		add_action( 'admin_post_wwb_seo_refresh_cannibalization', array( $cannibalPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_update_cannibalization', array( $cannibalPage, 'update' ) );
		add_action( 'admin_post_wwb_seo_refresh_growth', array( $growthPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_refresh_workflow', array( $growthPage, 'updateWorkflow' ) );
		add_action( 'admin_post_wwb_seo_growth_rollback', array( $growthPage, 'rollback' ) );
		add_action( 'admin_post_wwb_seo_impact_create', array( $impactPage, 'create' ) );
		add_action( 'admin_post_wwb_seo_impact_refresh', array( $impactPage, 'refresh' ) );
		add_action( 'admin_post_wwb_seo_impact_decide', array( $impactPage, 'decide' ) );
		add_action( 'admin_post_wwb_seo_impact_rollback', array( $impactPage, 'rollback' ) );
		add_action( 'admin_post_wwb_seo_impact_discard', array( $impactPage, 'discard' ) );
		add_action( 'admin_post_wwb_seo_impact_recommend', array( $impactPage, 'recommend' ) );
		add_action( 'admin_post_wwb_seo_impact_apply', array( $impactPage, 'apply' ) );
		add_action( 'admin_post_wwb_seo_index_scan', array( $indexPage, 'scan' ) );
		add_action( 'admin_post_wwb_seo_index_inspect', array( $indexPage, 'inspect' ) );
		add_action( 'admin_post_wwb_seo_save_access', array( $accessPage, 'save' ) );
		add_action( 'admin_post_wwb_seo_add_redirect', array( $settings, 'addRedirect' ) );
		add_action( 'admin_post_wwb_seo_delete_redirect', array( $settings, 'deleteRedirect' ) );
		add_action( 'admin_post_wwb_seo_redirect_csv_export', array( $settings, 'exportRedirectsCsv' ) );
		add_action( 'admin_post_wwb_seo_redirect_csv_preview', array( $settings, 'previewRedirectsCsv' ) );
		add_action( 'admin_post_wwb_seo_redirect_csv_apply', array( $settings, 'applyRedirectsCsv' ) );
		add_action( 'admin_post_wwb_seo_migrate', array( $settings, 'migrate' ) );
		add_action( 'admin_post_wwb_seo_rollback', array( $settings, 'rollback' ) );
		add_action( 'admin_post_wwb_seo_export', array( $settings, 'export' ) );
		add_action( 'admin_post_wwb_seo_import', array( $settings, 'import' ) );
		add_action( 'admin_post_wwb_seo_clear_404', array( $settings, 'clearNotFound' ) );
		add_action( 'admin_post_wwb_seo_recover_404', array( $settings, 'recoverNotFound' ) );
		add_action( 'admin_post_wwb_seo_dismiss_404', array( $settings, 'dismissNotFound' ) );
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
		add_action( 'admin_post_wwb_seo_rebuild_content', array( $contentPage, 'rebuild' ) );
		add_action( 'admin_post_wwb_seo_bulk_preview', array( $contentPage, 'previewBulk' ) );
		add_action( 'admin_post_wwb_seo_bulk_apply', array( $contentPage, 'applyBulk' ) );
		add_action( 'wp_ajax_wwb_seo_ai_analyze', array( $aiAssistant, 'ajaxAnalyze' ) );
		add_action( 'wp_ajax_wwb_seo_restore_revision', array( $editor, 'restoreRevision' ) );
		add_action( 'wp_ajax_wwb_seo_quick_analyze', array( $editor, 'quickAnalyze' ) );
		add_action( 'wp_ajax_wwb_seo_quick_apply', array( $editor, 'quickApply' ) );
		add_action( 'wp_ajax_wwb_seo_quick_undo', array( $editor, 'quickUndo' ) );
		add_action( 'add_meta_boxes', array( $editor, 'boxes' ) );
		add_action( 'save_post', array( $editor, 'save' ) );
		add_action( 'save_post', array( $releaseGuard, 'capture' ), 70, 2 );
		add_action( 'save_post', array( $contentPortfolio, 'updatePost' ), 40, 2 );
		add_action( 'save_post', array( $indexNow, 'saved' ), 50, 2 );
		add_action( 'before_delete_post', array( $contentPortfolio, 'removePost' ) );
		add_action( 'before_delete_post', array( $indexNow, 'deleting' ) );
		add_action( 'wwb_seo_indexnow_process', array( $indexNow, 'process' ) );
		add_action( 'post_updated', array( $redirects, 'trackPostUpdate' ), 10, 3 );
		add_action( 'edit_form_top', array( $redirects, 'adminNotice' ) );
		add_filter( 'document_title_parts', array( $frontend, 'title' ), 20 );
		add_filter( 'document_title_parts', array( $archives, 'title' ), 21 );
		add_action( 'wp', array( $frontend, 'prepare' ) );
		add_action( 'wp', array( $archives, 'prepare' ) );
		add_action( 'wp_head', array( $frontend, 'render' ), 1 );
		add_action( 'wp_head', array( $archives, 'render' ), 1 );
		add_action( 'wp_head', array( $verification, 'render' ), 2 );
		add_action( 'template_redirect', array( $indexNow, 'keyFile' ), 1 );
		add_filter( 'query_vars', array( $indexNow, 'queryVars' ) );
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
		add_filter( 'wp_sitemaps_post_types', array( $sitemapControls, 'postTypes' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( $sitemapControls, 'taxonomies' ) );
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
