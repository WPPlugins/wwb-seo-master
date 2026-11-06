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

/**
 * Plugin Name: WWB SEO Master – Complete WordPress SEO Toolkit
 * Plugin URI: https://www.wildwebbuilder.com/
 * Description: WordPress SEO plugin with guided priorities, metadata, schema, XML sitemaps, redirects, internal links and optional review-first AI.
 * Version: 5.52.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Wild Web Builder
 * Author URI: https://www.wildwebbuilder.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wwb-seo-master
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	return;
}

define( 'WWBSEOMA_VERSION', '5.52.0' );
define( 'WWBSEOMA_FILE', __FILE__ );
define( 'WWBSEOMA_DIR', plugin_dir_path( __FILE__ ) );

add_action(
	'plugins_loaded',
	static function (): void {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Required for the reviewed translations bundled with the release; WordPress.org language packs remain compatible.
		load_plugin_textdomain( 'wwb-seo-master', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	5
);

require_once WWBSEOMA_DIR . 'src/Core/Meta.php';
require_once WWBSEOMA_DIR . 'src/Core/Capabilities.php';
require_once WWBSEOMA_DIR . 'src/Core/SEOAbilities.php';
require_once WWBSEOMA_DIR . 'src/Core/Templates.php';
require_once WWBSEOMA_DIR . 'src/Core/SEORevisions.php';
require_once WWBSEOMA_DIR . 'src/Core/ReleaseGuard.php';
require_once WWBSEOMA_DIR . 'src/Core/Environment.php';
require_once WWBSEOMA_DIR . 'src/Core/TermMeta.php';
require_once WWBSEOMA_DIR . 'src/Core/Options.php';
require_once WWBSEOMA_DIR . 'src/Core/SecretStore.php';
require_once WWBSEOMA_DIR . 'src/Core/Redirects.php';
require_once WWBSEOMA_DIR . 'src/Core/RedirectCsv.php';
require_once WWBSEOMA_DIR . 'src/Core/NotFoundMonitor.php';
require_once WWBSEOMA_DIR . 'src/Core/Migration.php';
require_once WWBSEOMA_DIR . 'src/Core/Transfer.php';
require_once WWBSEOMA_DIR . 'src/Core/SearchConsole.php';
require_once WWBSEOMA_DIR . 'src/Core/SchemaBuilder.php';
require_once WWBSEOMA_DIR . 'src/Core/SchemaDefaults.php';
require_once WWBSEOMA_DIR . 'src/Core/Sitemap.php';
require_once WWBSEOMA_DIR . 'src/Core/SitemapControls.php';
require_once WWBSEOMA_DIR . 'src/Core/Indexability.php';
require_once WWBSEOMA_DIR . 'src/Core/IndexNow.php';
require_once WWBSEOMA_DIR . 'src/Core/LlmsTxt.php';
require_once WWBSEOMA_DIR . 'src/Core/CrawlerPolicy.php';
require_once WWBSEOMA_DIR . 'src/Core/BacklinkCenter.php';
require_once WWBSEOMA_DIR . 'src/Analysis/LanguageRegistry.php';
require_once WWBSEOMA_DIR . 'src/Analysis/ContentDocument.php';
require_once WWBSEOMA_DIR . 'src/Analysis/Analyzer.php';
require_once WWBSEOMA_DIR . 'src/Analysis/RenderedInspector.php';
require_once WWBSEOMA_DIR . 'src/Analysis/TechnicalScanner.php';
require_once WWBSEOMA_DIR . 'src/Analysis/CommandHealth.php';
require_once WWBSEOMA_DIR . 'src/Analysis/InternalLinks.php';
require_once WWBSEOMA_DIR . 'src/Analysis/ContentPortfolio.php';
require_once WWBSEOMA_DIR . 'src/Analysis/OpportunityCenter.php';
require_once WWBSEOMA_DIR . 'src/Analysis/CannibalizationCenter.php';
require_once WWBSEOMA_DIR . 'src/Analysis/GrowthCenter.php';
require_once WWBSEOMA_DIR . 'src/Analysis/ImpactLab.php';
require_once WWBSEOMA_DIR . 'src/Analysis/IndexIntelligence.php';
require_once WWBSEOMA_DIR . 'src/Analysis/SmartFinisher.php';
require_once WWBSEOMA_DIR . 'src/Analysis/Autopilot.php';
require_once WWBSEOMA_DIR . 'src/Analysis/KeywordMap.php';
require_once WWBSEOMA_DIR . 'src/Analysis/InternalLinkGraph.php';
require_once WWBSEOMA_DIR . 'src/Analysis/AISearchReadiness.php';
require_once WWBSEOMA_DIR . 'src/Analysis/TopicalAuthority.php';
require_once WWBSEOMA_DIR . 'src/Analysis/ContentQuality.php';
require_once WWBSEOMA_DIR . 'src/Analysis/LinkIntelligence.php';
require_once WWBSEOMA_DIR . 'src/Analysis/TaxonomyLanguageIntelligence.php';
require_once WWBSEOMA_DIR . 'src/Analysis/WooCommerceSEO.php';
require_once WWBSEOMA_DIR . 'src/AI/OpenAIClient.php';
require_once WWBSEOMA_DIR . 'src/AI/Assistant.php';
require_once WWBSEOMA_DIR . 'src/Frontend/SchemaGraph.php';
require_once WWBSEOMA_DIR . 'src/Frontend/Breadcrumbs.php';
require_once WWBSEOMA_DIR . 'src/Frontend/Presenter.php';
require_once WWBSEOMA_DIR . 'src/Frontend/ArchivePresenter.php';
require_once WWBSEOMA_DIR . 'src/Frontend/AnswerBlocks.php';
require_once WWBSEOMA_DIR . 'src/Frontend/SiteVerification.php';
require_once WWBSEOMA_DIR . 'src/Admin/WorkflowHelp.php';
require_once WWBSEOMA_DIR . 'src/Admin/Editor.php';
require_once WWBSEOMA_DIR . 'src/Admin/Dashboard.php';
require_once WWBSEOMA_DIR . 'src/Admin/Settings.php';
require_once WWBSEOMA_DIR . 'src/Admin/Audit.php';
require_once WWBSEOMA_DIR . 'src/Admin/SearchConsolePage.php';
require_once WWBSEOMA_DIR . 'src/Admin/TechnicalAuditPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/AISettingsPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/BacklinkCenterPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/ContentPortfolioPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/AccessPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/TemplatesPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/SitemapPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/SchemaDefaultsPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/SchemaHealthPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/OpportunityCenterPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/VersionStatus.php';
require_once WWBSEOMA_DIR . 'src/Admin/CannibalizationPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/GrowthCenterPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/ImpactLabPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/IndexIntelligencePage.php';
require_once WWBSEOMA_DIR . 'src/Admin/AutopilotPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/KeywordMapPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/InternalLinkGraphPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/ReleaseGuardPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/AISearchReadinessPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/TopicalAuthorityPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/ContentQualityPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/LinkIntelligencePage.php';
require_once WWBSEOMA_DIR . 'src/Admin/TaxonomyLanguagePage.php';
require_once WWBSEOMA_DIR . 'src/Admin/SEOAbilitiesPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/ReviewPrompt.php';
require_once WWBSEOMA_DIR . 'src/Admin/SeoGuidePage.php';
require_once WWBSEOMA_DIR . 'src/Admin/AboutPage.php';
require_once WWBSEOMA_DIR . 'src/Admin/WooCommercePage.php';
require_once WWBSEOMA_DIR . 'src/Admin/Navigation.php';
require_once WWBSEOMA_DIR . 'src/Integrations/Multilingual.php';
require_once WWBSEOMA_DIR . 'src/Integrations/PageBuilders.php';
require_once WWBSEOMA_DIR . 'src/Integrations/WooCommerce.php';
require_once WWBSEOMA_DIR . 'src/Core/Plugin.php';

register_activation_hook( __FILE__, array( 'WildWebBuilder\\SEOMaster\\Core\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WildWebBuilder\\SEOMaster\\Core\\Plugin', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'WildWebBuilder\\SEOMaster\\Core\\Plugin', 'boot' ) );
