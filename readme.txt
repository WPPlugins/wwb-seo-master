=== WWB SEO Master – Complete SEO Toolkit ===
Contributors: aleksa64
Tags: seo, schema, xml sitemap, redirection, content analysis
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 5.55.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress SEO plugin with guided priorities, metadata, schema, XML sitemaps, redirects, internal links and optional review-first AI.

== Description ==

= SEO made easier =

WWB SEO Master is a free WordPress SEO plugin that helps search engines understand
your website and helps you control how pages can appear in search results and on
social media. You do not need to be an SEO expert. The plugin explains what it
finds, why it matters and what you should work on first.

Developed and maintained by [Wild Web Builder](https://www.wildwebbuilder.com/),
an independent WordPress and web-systems studio.

= What can you use it for? =

* See the most important SEO tasks first instead of working through a confusing checklist.
* Improve SEO titles, meta descriptions and search previews for individual pages.
* Control canonical URLs, indexing, social sharing and structured data.
* Find technical problems, broken links, missing metadata and internal-link opportunities.
* Create and manage redirects, XML sitemaps, breadcrumbs and robots rules.
* Review content quality, keyword focus, competing pages and pages that need refreshing.
* Prepare safe, reviewable AI suggestions without allowing automatic publishing.
* Measure selected SEO changes and remember what worked on your own website.
* Enable an optional WooCommerce SEO module for product analysis and product or variant structured data.

Start with the guided Overview and Next actions pages. Use the specialist tools only
when you need them. Features are grouped into clear workspaces, and modules can be
enabled separately so you stay in control of what runs on your site.

= Support independent development =

WWB SEO Master is built and maintained with care. If the plugin helps your site,
please consider leaving an honest review on WordPress.org. Your feedback helps
other site owners discover the plugin and supports continued improvements.

[Leave a review on WordPress.org](https://wordpress.org/support/plugin/wwb-seo-master/reviews/#new-post)

= Main features =

* Write SEO titles and meta descriptions for posts, pages and public taxonomies.
* Set canonical URLs and robots metadata to control preferred URLs and indexing.
* Add Open Graph and X metadata for clearer social-media sharing.
* Generate connected JSON-LD structured data with a guided schema builder.
* Use the WordPress XML sitemap with additional sitemap and robots.txt controls.
* Run understandable content audits and technical SEO scans with prioritized actions.
* Rank work with an explainable Evidence Priority Engine based on impact, page value, confidence, ease and change safety.
* Find internal-link opportunities and pages that may need more incoming links.
* Create redirects, automatically redirect changed permalinks and monitor 404 errors.
* Add breadcrumbs and manage SEO for categories, tags and other public taxonomies.
* Control indexing and redirects for author archives, date archives and media attachment pages.
* Import supported metadata from Yoast SEO, Rank Math, SEOPress and All in One SEO.
* View optional read-only Google Search Console reports and inspect individual URLs.
* Use multilingual checks and integrations for common WordPress content workflows.
* Review a bounded SEO change history with before/after values and restore earlier versions safely.
* Assign separate access for SEO reports, content metadata, redirects, AI tools and global settings by WordPress role.
* Build reusable SEO title and description templates per public content type with live previews and safe variables.
* Recover high-value 404 URLs with local destination suggestions and reviewed one-click 301 redirects.
* Review redirect health and move redirect lists safely with preview-first CSV import and export.
* Control which public content types and taxonomies appear in the WordPress XML sitemap.
* Set validated default schema types per public content type while retaining page-level overrides.
* Review schema completeness across published content with direct repair actions.
* Find pages with meaningful organic click decline and prioritize content refreshes.
* Measure SEO metadata changes against equal Search Console periods with transparent confidence labels.
* Plan focused SEO Impact Lab experiments before changing content, then connect the change, compare equal periods and record the decision.
* Build a private, site-specific decision memory from completed experiments without sending results to WWB.
* Restore the SEO fields from before a negative experiment while preserving a new history entry.
* Follow published URLs through robots, canonical, sitemap and optional Google inspection evidence in one Index Intelligence Center.
* Follow a beginner-friendly SEO Guide with a recommended workflow, plain-language reasons and direct links to the right tools.
* Prioritize page-level relevance and helpful-content reviews in an explainable Content Quality & Relevance Center.
* Trace broken and risky links back to the exact post, page, menu, taxonomy description or author bio that contains them.
* Review taxonomy archive metadata and multilingual canonical or indexability consistency without penalizing optional opportunities.
* Share selected read-only SEO evidence with authorized WordPress Abilities API clients while retaining capability controls.

= AEO, GEO and AI search tools =

Search is changing, but the basics still matter. Clear metadata, crawlable pages,
useful content and accurate structured data help traditional search engines and
can also make content easier for answer engines and AI-powered search to understand.

WWB SEO Master includes answer helpers, entity-based schema, AI crawler controls
and an optional `/llms.txt` file. These tools support answer engine optimization
(AEO), generative engine optimization (GEO) and AI-search readiness, but they do
not guarantee rankings, citations or inclusion in AI answers. Google Search does
not currently use `llms.txt`.

The optional AI assistant can suggest metadata and content improvements. AI is
disabled by default, runs only after an authorized user requests it and never
publishes changes automatically. WordPress 7.0 or newer can use the built-in
WordPress AI Client. Older versions can use an administrator-configured OpenAI
fallback.

= About Wild Web Builder =

WWB SEO Master is created and maintained by [Wild Web Builder](https://www.wildwebbuilder.com/),
an independent digital studio specializing in custom WordPress websites, plugin
development and complete web-based systems. We combine strategy, user-focused
design, development, performance and search-friendly architecture to build
solutions around real business needs.

Learn more about our websites, plugins and digital solutions at
[wildwebbuilder.com](https://www.wildwebbuilder.com/).

= Privacy and control =

There are no advertisements, license checks or usage telemetry. Most features run
entirely on your WordPress site. Optional external services are documented below
and are contacted only when an authorized user configures and uses them.

Deactivation keeps your settings and SEO metadata. When the plugin is deleted,
permanent cleanup follows the setting under WWB SEO > Settings. Clean removal is
enabled by default for new installations; existing installations keep their saved
preference.

== Installation ==

1. Upload the plugin ZIP in Plugins > Add New > Upload Plugin.
2. Activate WWB SEO Master.
3. Open WWB SEO > Overview and complete the simple start checklist.
4. Confirm the public identity and core defaults in the Settings workspace.
5. Run the first Technical SEO and Content Portfolio analyses to build a reliable baseline.
6. Mark important lead, service, revenue or conversion pages with a higher Business value in the page editor.
7. Open Next actions and work through one focused mission at a time.
8. Back up the site before using migration or permanent uninstall cleanup.

== External Services ==

This plugin has no licensing, update-check, advertising, analytics or telemetry
service. The following optional services are used only when a site administrator
configures and invokes their associated features.

= External link checks =

Link Intelligence runs locally by default. When an authorized user explicitly
selects the external-destination option, WWB sends limited HEAD requests, with a
bounded GET fallback for servers that reject HEAD, to no more than 50 unique public
URLs found in site content. The request reveals the site server IP address and a
WWB SEO user-agent to each destination. No page content, user identity or analytics
data is sent. External checks are never scheduled or enabled automatically.

= WordPress AI Client and configured AI provider =

On WordPress 7.0 or newer, the plugin first calls `wp_ai_client_prompt()`. The
WordPress AI Client selects a compatible AI provider from connectors installed
and configured by the site owner. WWB SEO does not install a connector and does
not control which provider the owner selects.

When an authorized editor manually requests page optimization, the prompt may
contain the site name, locale, public page URL, saved page title, saved SEO/social
metadata, schema type, up to twelve matching read-only Search Console query rows
and a bounded plain-text copy of the saved page content. If the editor explicitly
selects live competitor research, the request also asks a capable provider to
use web search and can return URLs and summarized patterns for manual review. When an
administrator manually requests backlink candidates, it may contain the site
name and URL, business goal, audience, location and up to eight recent public
page titles and URLs. That second request also asks a capable provider to use web
search. No prompt is sent automatically or in the background.

Data handling, retention, billing, terms and privacy are determined by the AI
connector and provider configured by the site owner. See the
[WordPress AI Client documentation](https://developer.wordpress.org/reference/functions/wp_ai_client_prompt/)
and the selected connector/provider documentation before enabling this feature.

= OpenAI fallback =

The optional backward-compatible fallback sends manual AI requests to
`https://api.openai.com/v1/responses`. It is used only when the WordPress AI
Client is unavailable or cannot support the requested capability and a site
administrator has saved an OpenAI API key.

Page-optimization and backlink-candidate requests contain the same bounded data
described above. A pseudonymous HMAC identifier derived from the current local
user ID can also be sent for abuse prevention; it is not the WordPress username,
email address or raw user ID. Requests set `store: false`. Backlink research and
explicitly selected metadata competitor research may enable OpenAI web search.
The encrypted API key remains on the WordPress site and
is transmitted only in the authorization header for the request. Nothing is sent
until an authorized user explicitly runs an AI action.

OpenAI API use is subject to OpenAI's
[terms](https://openai.com/policies/terms-of-use/) and
[privacy policy](https://openai.com/policies/privacy-policy/). API usage may be
billed to the key owner.

= Google OAuth and Search Console =

The optional Search Console module communicates with these Google endpoints:

* `https://accounts.google.com/o/oauth2/v2/auth` for administrator-initiated OAuth consent.
* `https://oauth2.googleapis.com/token` to exchange and refresh OAuth tokens.
* `https://www.googleapis.com/webmasters/v3/` for verified properties and read-only performance reports.
* `https://searchconsole.googleapis.com/v1/urlInspection/index:inspect` for administrator-requested URL inspection.

The OAuth client ID, authorization code, encrypted client secret and encrypted
tokens are used for authentication. Selected property, date ranges, report
dimensions, optional country and device filters, and administrator-entered
inspection URLs are sent as needed. Eligible properties can also request
Google's branded-versus-non-branded classification and visual or multimodal
search results. When Google does not provide one of these reports, WWB displays
it as unavailable rather than reporting zero traffic. The
module requests the read-only `webmasters.readonly` scope. Performance results
are cached locally for one hour and inspection results for six hours. Disconnect
removes stored tokens and the selected property. Google use is subject to the
[Google Terms of Service](https://policies.google.com/terms) and
[Google Privacy Policy](https://policies.google.com/privacy).

== Frequently Asked Questions ==

= Is a license key required? =

No. There is no license-key system, advertising or telemetry.

= Is WordPress 7.0 required? =

No. The minimum remains WordPress 6.0. WordPress 7.0 or newer can use the native
AI Client; older versions can use the optional direct OpenAI fallback.

= Does AI publish or change content automatically? =

No. AI runs only on an authorized manual action. Suggestions must be selected,
reviewed and saved by the user. Backlink candidates also require manual adoption
and outreach.

= Does deactivation delete SEO data? =

No. Deactivation never deletes data. Optional permanent cleanup applies only
when the plugin itself is deleted and the setting was enabled beforehand. Clean
removal is enabled for new installations; existing installations keep their
previous choice so an update never changes a data-retention preference silently.

= Does llms.txt improve Google rankings or AI Overviews? =

No. Google states that Search ignores llms.txt. WWB provides it only as an
experimental, optional discovery file for other services that may choose to
read the convention.

= Does it replace the WordPress sitemap? =

It controls and extends the sitemap system built into WordPress. The sitemap
index remains available at `/wp-sitemap.xml`.

== Screenshots ==

1. SEO Command Center turns site-wide evidence into a clear health overview and guided improvement path.
2. Next actions prioritizes the most valuable SEO missions instead of presenting an overwhelming checklist.
3. SEO Autopilot scans published content and prepares reviewable, reversible improvements that require approval.
4. SEO Impact Lab measures important changes over equal periods and records what worked for the website.
5. The editor overview combines publishing readiness, saved-state feedback, schema status and internal-link opportunities.
6. Search controls keep focus phrase, business value and search appearance decisions together in the editor.
7. Optional provider-aware AI prepares one reviewable SEO, AIO, GEO and AEO improvement package without automatic publishing.
8. Content workspace groups the portfolio, content quality, keyword mapping and related specialist tools.
9. Technical SEO workspace provides direct access to audits, index intelligence, schema health, sitemaps and redirects.
10. Search and AI workspace keeps optional Search Console evidence, AI visibility and assisted workflows together.
11. The practical SEO Guide explains the recommended workflow, priorities and limits in plain language.
12. Settings workspace organizes global behavior, templates, schema defaults, access controls and configuration transfer.

== Changelog ==

= 5.55.3 =
* Added guidance for finding generative AI reports in Google Search Console and reviewing Microsoft Bing's AI preferences.
* Improved narrow-screen layout in AI Visibility and limited connection settings links to users with the required permissions.

= 5.55.2 =

* Added prominent live Autopilot scan progress with percentage, analyzed-page count and last activity.
* Added a persistent completion summary with the number of analyzed pages and recommendations.
* Added automatic progress-reconnection feedback when a status refresh temporarily fails.

= 5.55.1 =

* Removed priority-queue actions for pages that were deleted, trashed, unpublished or are no longer editable.
* Prevented internal WordPress administration addresses from being presented as detected public URLs.

= 5.55.0 =

* Streamlined the main workflow so Overview, Next actions, Autopilot and Impact Lab appear in the order people use them.
* Added focused Essentials and All tools views to the specialist workspaces.
* Reorganized Settings around public identity, core behavior, search, AI, integrations and data privacy.
* Moved safe page-improvement actions earlier in the editor and clarified the recommended next step.
* Added shared visual, accessibility and responsive design foundations across administration screens.
* Made review requests respectful: they appear only after meaningful use and can be postponed.
* Fixed narrow-screen overflow in role and access controls.

= 5.54.0 =

* Rebuilt AI Readiness as an evidence-led AI Visibility Center inside the existing Search and AI workspace.
* Clearly separates measured Search Console data, locally verified eligibility signals and recommendations.
* Added branded and visual or multimodal discovery summaries with explicit unavailable states instead of false zeroes.
* Added crawler eligibility checks that keep AI search, user-requested retrieval and model-training preferences distinct.
* Added an honest Google generative-AI report handoff because Google does not expose that dedicated report as a documented Search Analytics API dimension.
* Updated the SEO Guide, workspace navigation and contextual links for the new workflow.

= 5.53.0 =
* Added native WordPress revision and autosave support for page-level SEO, social, schema, indexing and content-planning metadata.
* Added branded versus non-branded Search Console reporting for eligible Google properties without treating unavailable data as zero.
* Added first-party visual and multimodal search reporting for Google Lens, Circle to Search and image-upload discovery.
* Added validated multi-country and multi-device Search Analytics filtering support for future report views.
* Hardened read-only SEO Abilities with explicit object input schemas for consistent WordPress 7.2 JSON and REST handling.
* Kept the independent encrypted SecretStore after WordPress removed its experimental Secrets API before 7.2 RC1.

= 5.52.0 =
* Added an optional WooCommerce SEO module that remains off by default and loads only when WooCommerce is active.
* Added a responsive WooCommerce SEO Center with bounded product analysis, readiness guidance and direct product actions.
* Added server-rendered Product and ProductGroup structured data for simple and variable products, including offers, availability, identifiers, brands and real review aggregates when available.
* Added safe variant handling for color, size, material, pattern and additional product attributes without inventing prices, stock data or reviews.
* Added complete German, Spanish, French, Norwegian Bokmål and Brazilian Portuguese translations for the WooCommerce workflow.
* Verified module on/off isolation, standard page output, simple and variable products, WordPress 7.1.3, PHP 8.3 and all official Plugin Check categories.

= 5.51.6 =
* Prevented stale cached editor assets from being mixed with newer page-editor markup after plugin updates.
* Added defensive live-preview handling so optional editor elements cannot leave the SEO panel unusable.
* Reverified AI recommendation saving in the block editor and WooCommerce editor compatibility.

= 5.51.5 =
* Added a non-blocking system-health warning for unsupported or unpatched PHP runtimes affected by the October 2026 critical security fixes.
* Unified Search Console credential encryption with the same authenticated secret store used by optional AI credentials.
* Fixed the page-list quick analyzer so its loading state is removed after a successful result.
* Reworked the WordPress.org title, tags and introduction for clearer SEO-plugin discovery, plain-language workflows and visible Wild Web Builder attribution.
* Verified activation, metadata storage, public SEO endpoints and read-only Abilities API registration on WordPress 7.2 Beta 1.

= 5.51.4 =
* Improved German, Spanish, French, Norwegian and Brazilian Portuguese terminology across the main SEO workflows.
* Replaced literal or misleading translations for search appearance, focus phrases, structured data, indexing analysis and Google evidence.
* Clarified saved-state confirmations, priority labels and workspace names in the bundled translations.

= 5.51.3 =
* Fixed schema saving when Google Maps latitude and longitude contain decimal values.
* Added locale-friendly support for both decimal points and decimal commas in schema number fields.
* Added safe latitude and longitude range validation in page-level and reusable schema defaults.

= 5.51.2 =
* Replaced the ambiguous score status Review suggested with Could be improved.
* Corrected Norwegian and other bundled translations that could be mistaken for a customer-review request.

= 5.51.1 =
* Protected the configured public brand from being shortened or replaced by an ambiguous place name in AI title suggestions.
* Made AI recommendations use the public identity saved in WWB settings, with the WordPress site name as fallback.
* Replaced the rigid 60-character AI title cutoff with a safer soft limit that preserves meaning and the full public name.

= 5.51.0 =
* Separated fast local potential checks from optional whole-page AI optimization in page and post lists.
* Added a per-row Improve with AI action that opens the existing review-first editor workflow and starts the analysis.
* Preserved approval, editability, usage limits, capabilities and WordPress save controls for every AI recommendation.

= 5.50.0 =
* Added the current SEO score directly to every editable page and post row before analysis.
* Added accessible, color-coded score badges that update immediately after analysis, optimization and undo.
* Kept the detailed on-demand analysis and potential score workflow without hiding the current score.

= 5.49.3 =
* Reworked Norwegian Bokmål interface text for natural grammar and clearer everyday language.
* Replaced literal translations of review, evidence, links and schema with consistent SEO terminology.
* Improved Norwegian headings, actions and explanations across the dashboard, editor and specialist tools.

= 5.49.2 =
* Rebuilt page-list SEO potential around the exact safe field changes that are actually available.
* Separated automatic score potential from checks that still require content review, with concrete reasons and a direct edit link.
* Prevented low-scoring pages from being described as fully optimized merely because metadata automation cannot repair their content.
* Preserved existing editorial metadata unless a missing field or a failed scored check provides a safe reason to change it.

= 5.49.1 =
* Fixed the AI answer block so its heading follows the WordPress site language instead of storing the English heading.
* Added compatibility handling so existing AI blocks with the legacy English heading display the translated heading.
* Prevented the whole-page AI workflow from offering or appending another answer block or the same FAQ question when one already exists.

= 5.49.0 =
* Added an on-demand Analyze SEO button to every editable row in the Pages and Posts screens.
* Added current and potential score comparison followed by one-click safe metadata, social and schema-default optimization.
* Added an immediate Undo action, SEO revision history and permission-protected AJAX processing without loading every page analysis up front.

= 5.48.0 =
* Added reusable Local Business, Organization and Service schema information that can be entered once in Schema defaults.
* Added automatic inheritance with clear page-level overrides, so repeated telephone, address and profile details no longer need to be entered on every page.
* Improved guided-schema validation and previews so inherited values count immediately while existing page-specific values continue to win.

= 5.47.0 =
* Added a whole-page AI optimizer in the editor with one editable review package for search metadata, social metadata, topic, intent, schema and content opportunities.
* Added a single approved-package save action while preserving WordPress permissions, revisions and SEO Release Guard checks.
* Added page-level primary topic and search intent controls to the editor and protected canonical and robots directives from automatic AI changes.

= 5.46.3 =
* Fixed the Overview and SEO Guide links for marking important pages so they open Content Portfolio correctly.
* Prevented role-aware priority queues from showing actions whose destination the current user cannot access.
* Re-verified every registered WWB SEO admin screen and every rendered internal admin link for administrator and editor access.

= 5.46.2 =
* Fixed access to specialist tools opened from the streamlined Content, Technical SEO, Search & AI and Settings workspaces.
* Kept the simplified sidebar while preserving WordPress capability checks for hidden tool pages.

= 5.46.1 =
* Fixed the streamlined admin navigation so specialist screens remain accessible through their workspaces without reappearing as a long sidebar list.
* Kept the primary workflow in a clear order: Overview, SEO Autopilot, Next actions, Impact Lab, Content, Technical SEO, Search & AI, Settings, SEO Guide and About.

= 5.46.0 =
* Added Link Intelligence with exact source locations across content, menus, taxonomy descriptions and author bios.
* Added optional, bounded external link checks with safe URL validation and duplicate-request protection.
* Added Taxonomy & Multilingual Intelligence for archive metadata, canonical and translation-index consistency.
* Added permission-aware, read-only WordPress Abilities API controls for compatible clients and AI agents.
* Integrated all three tools into the related Technical SEO and Search & AI workspaces with responsive interfaces.

= 5.45.1 =
* Refined the WordPress.org display name and summary to describe the complete SEO toolkit clearly.
* Improved directory discovery terms while keeping the established plugin slug and privacy-first positioning.

= 5.45.0 =
* Added a consistent four-step workflow map and contextual help to the primary SEO screens.
* Added an evidence-aware start checklist, native WordPress Help tabs and plain-language SEO definitions.
* Updated the SEO Guide and installation path for Business value, evidence baselines and focused missions.
* Updated the bundled Norwegian, German, French, Spanish and Portuguese translations for the new guidance.

= 5.44.0 =
* Replaced fixed 85/65/45 task values with an explainable Evidence Priority Engine.
* Prioritizes actions using estimated impact, page business value, evidence confidence, ease and change safety.
* Added a five-level Business value control for supporting, normal, lead, service, revenue and conversion pages.
* Added visible evidence and score-factor breakdowns to Command Center and SEO Missions.
* Search opportunities now reflect finalized Search Console impressions, CTR and position; decay missions reflect measured lost clicks.
* Preserved focused missions, human review, local privacy, safe application and rescan verification.
* Fixed the sticky SEO section tabs so they no longer cover the save confirmation while scrolling in the block editor.

= 5.43.0 =
* Upgraded page optimization into an Evidence-Driven Metadata Strategist.
* Added page-specific Search Console query evidence when the optional read-only connection is available.
* Added intent classification, confidence, primary/supporting/opportunity keyword roles and evidence explanations.
* Added three distinct metadata approaches before selecting the strongest safe recommendation.
* Added explicit opt-in live competitor research with verified URLs, visible caveats and no invented volume or difficulty metrics.
* Preserved review-first application, capability controls, daily limits, revisions and manual WordPress saving.

= 5.42.1 =
* Added a clear content, page, URL or site-wide reference to every Command Center priority item.
* Improved long-title and URL handling in the priority queue on desktop and mobile.

= 5.42.0 =
* Added a first-party Rank & Keyword Tracker powered by optional read-only Google Search Console data.
* Compare query positions, clicks, impressions and CTR across equal finalized periods.
* Map each tracked query to its leading landing page and flag landing-page changes.
* Added clear gain, loss, new and stable states with search and status filters.
* Refreshing Search Console now saves a bounded local snapshot; up to 26 snapshots are retained and removed on disconnect.
* Improved the Search Console workspace with responsive, accessible tracker styling.

= 5.41.0 =
* Upgraded Next Actions into SEO Missions & Opportunities with a focused three-mission plan.
* Added active mission tracking, progress, clear states and responsive mission cards.
* Added rescan verification: active missions are completed automatically when their underlying finding disappears.
* Preserved manual completion, snoozing, ignoring and reopening for findings that require human judgment.
* Improved Impact Lab so strong pages can receive safe, measurable metadata experiments without lowering the controllable score.

= 5.40.0 =
* Added SEO Impact Lab: a guided hypothesis, baseline, change, measurement and decision workflow.
* Detects both WordPress content changes and WWB SEO-field revisions without storing full article copies in the experiment log.
* Compares equal Search Console periods with transparent confidence labels and explicit uncertainty.
* Added safe SEO-field rollback only when a restorable WWB baseline is available.
* Added a private Decision Memory that summarizes which outcomes worked on the current website.
* Integrated Impact Lab into the streamlined navigation, Content workspace and practical SEO Guide.

= 5.39.0 =
* Rebuilt Command Center SEO health as an explainable, size-normalized score based on the latest completed technical scan.
* Added five clickable component scores for technical foundation, indexability, metadata, structured data, and content and links.
* Replaced arbitrary pre-analysis numbers with clear not-analyzed and scan-progress states.
* Prevented duplicate findings, optional recommendations, opportunity volume, and site size from unfairly reducing SEO health.
* Added analysis coverage, completion time, score methodology, and a direct evidence-refresh action.

= 5.38.1 =
* Fixed invalid breadcrumb structured data when the WordPress site title is empty.
* Avoided duplicate home-page breadcrumb entries and added safe site-name fallbacks for schema output.

= 5.38.0 =
* Streamlined the WWB SEO menu into nine clear destinations with automation and next actions first.
* Added focused Content, Technical SEO, Search & AI, and Settings workspaces with role-aware tool cards.
* Kept every existing admin URL and permission check compatible while grouping advanced screens out of the sidebar.
* Added responsive, keyboard-friendly workspace navigation with clear descriptions and mobile layouts.
* Reworked the practical SEO Guide around Overview, Autopilot, Next actions and the four focused workspaces.

= 5.37.2 =
* Added a polished review invitation at the top of WWB SEO admin pages.
* Kept the invitation inside the plugin, made it accessible and allowed each user to dismiss it permanently.
* Added a clear review link near the top of the WordPress.org plugin description.
* Added an About page introducing Wild Web Builder and its WordPress, plugin, system, AI, automation, performance and SEO services.
* Added a practical SEO Guide that explains what to do, why it matters and where to act.
* Added Content Quality & Relevance Center with explainable relevance scoring, prioritized gaps and a separate human quality review.

= 5.37.1 =
* Polished Topical Authority wording with correct singular and plural page and link labels.
* Added 12-cluster pagination, preserved filters and improved no-results recovery for large sites.
* Added 44-pixel mobile controls, stronger keyboard focus, long-name wrapping and a sticky desktop filter bar.
* Expanded UI regression coverage for filtering, pagination, accessibility and large content sets.

= 5.37.0 =
* Added Entity & Topical Authority Center to turn mapped pages into understandable topic ecosystems.
* Added transparent scores for topic planning, pillar clarity, coverage depth, internal structure and page readiness.
* Added prioritized actions for missing or competing pillars, topic overlap, inferred plans, orphan pages and shallow coverage.
* Connected Keyword Map, Internal Link Graph, AI Readiness and site identity signals in one review-first workflow.
* Added responsive cluster cards, component-level score bars, expandable page lists and direct links to the right workspace.

= 5.36.0 =
* Added AI Search Readiness Center with an explainable site and page score.
* Reviews identity, connected schema, optional AI discovery settings, answer passages, question coverage, source links, internal links and freshness.
* Prioritizes the weakest published pages with concrete, review-first improvements and direct editing links.
* Processes up to 500 recently modified pages locally without sending content to external AI services.
* Added a polished responsive interface with honest readiness guidance and no visibility guarantees.

= 5.35.0 =
* Added Rendered SEO Inspector to analyze the final front-end HTML instead of editor content alone.
* Detects multiple or hidden H1 headings with source hints for theme templates, WordPress blocks and page content.
* Detects heading-level skips, duplicate title/description/canonical/robots output, invalid JSON-LD and duplicate HTML IDs.
* Added same-site request validation, strict response limits and private local processing.
* Integrated rendered findings and coverage metrics into the responsive Technical SEO workflow.

= 5.34.1 =
* Fixed the Search Console setup link in Index Intelligence so it opens the registered admin page instead of showing an access error.

= 5.34.0 =
* Rebuilt Growth Center as Content Refresh Center with a prioritized, evidence-based action queue.
* Added Refresh Opportunity Score using click loss, visibility, ranking range and content age.
* Added review-first decisions for refresh, merge, redirect, keep and noindex.
* Added workflow states, filters and a private local activity record for up to 500 content plans.
* Expanded Search Console page comparisons from 100 to 1,000 URLs per period for larger sites.
* Added responsive UI for planning and tracking content refresh work.

= 5.33.0 =
* Added SEO Release Guard inside the editor with live regression checks before Update or Publish.
* Added before-save protection for new noindex, canonical changes and removed title, description or schema.
* Added administrator-selectable rules requiring explicit approval while keeping normal recommendations non-blocking.
* Added an override audit log and preserved autosave and revision behavior.
* Added a responsive guard panel with clear ready, warning and approval-required states.

= 5.32.0 =
* Added Internal Link Graph with cluster-aware visual and accessible table views.
* Added transparent Internal Authority Scores based on relevant link and content-role signals.
* Added orphan detection and missing supporting-to-pillar link recommendations.
* Added a review-first Link Action Queue with anchors, copy actions and direct source editing.
* Added cluster and action-status filters with persistent done, snoozed and reopened states.

= 5.31.0 =
* Added Keyword & Search Intent Map across all published public content.
* Added explainable suggestions for primary topic, search intent, content role and cluster.
* Added topic-conflict detection, missing-pillar gaps and transparent Opportunity Scores.
* Added manual approval per page without rewriting page content.
* Added responsive filters, search and pagination for large content maps.

= 5.30.1 =
* Replaced the 100-page Autopilot limit with full-site background scanning in batches of 50.
* Added live coverage progress with analyzed and total page counts.
* Added pause, continue, stop and restart controls without losing the previous completed queue.
* Added WP-Cron continuation so scans can progress after leaving the Autopilot screen.
* Added concurrency locking and cleanup for safe operation on large websites.

= 5.30.0 =
* Added a review-first SEO Autopilot with a prioritized recommendation queue.
* Added field-level before-and-after previews and explicit approval for every change.
* Added safe metadata-gap detection across recently modified public content.
* Added capability, nonce and per-post permission checks for all Autopilot actions.
* Added reversible Autopilot changes to SEO change history.

= 5.29.0 =
* Added Editor Experience 2.0 with a clear publishing-readiness overview.
* Grouped search, social, schema, link and advanced tools into accessible keyboard-friendly tabs.
* Added live area statuses and direct navigation to the part of the page that needs attention.
* Preserved the existing live preview, audits, AI review, schema validation, revisions and safe WordPress save workflow.
* Added a responsive, WordPress-native workspace for desktop, tablet and mobile editors.

= 5.28.0 =
* Replaced the basic Indexability inspector with a responsive Index Intelligence Center.
* Added a bounded site-wide scan for conflicting robots, canonical and XML sitemap signals.
* Added an explainable four-step indexability chain from publication to optional Google evidence.
* Added per-URL read-only Google inspection with coverage, crawl date and canonical comparison.
* Added direct repair actions, evidence states and clear separation between “indexable” and “indexed”.

= 5.27.0 =
* Added Content Growth Center with 28-day content-decay detection and prioritized refresh recommendations.
* Added review-first SEO Growth Experiments for changes recorded by the editor, bulk tools, AI assistant and migration.
* Added equal before-and-after Search Console comparisons for clicks, impressions, CTR and average position.
* Added 7, 28 and 90-day measurement windows, evidence thresholds and explicit confidence labels.
* Added safe rollback to pre-change SEO fields while retaining the replaced values in change history.
* Added a responsive Growth Center interface with clear empty, waiting, unavailable, positive and negative states.

= 5.26.5 =
* Release preparation: completed WordPress.org translation annotations and Plugin Check cleanup.

= 5.26.4 =
* Added the missing red, amber and blue visual severity system to SEO Audit.
* Improved audit readability with status badges, score states, responsive layout and an accessible legend.

= 5.26.3 =
* Fixed Command Center styling when opened from the top-level WWB SEO menu.

= 5.26.2 =
* Restores missing administrator SEO capabilities on every load, preventing a blank Command Center after upgrades.
* Removed the redundant automatic WWB SEO submenu entry.

= 5.26.1 =
* Fixed the top-level WWB SEO menu so it renders Command Center directly instead of showing a blank page.

= 5.26.0 =
* Added SEO Command Center with a transparent health score, cross-module priority queue and analysis coverage panel.
* The main WWB SEO menu now opens the action-focused dashboard, with Settings available as its own submenu.

= 5.25.0 =
* Added Cannibalization Decision Assistant with safe, evidence-led next-step recommendations.
* Added a transparent 0-100 Opportunity Score and priority sorting.

= 5.24.0 =
* Added Cannibalization Center with Search Console evidence and local duplicate-focus detection.
* Added primary-page planning, risk guidance and review workflow without automatic destructive changes.

= 5.23.0 =
* Added a prominent WordPress Dashboard card showing the installed WWB SEO Master version.
* Added native update availability status, manual recheck and a secure Upgrade now action.

= 5.22.0 =
* Added bidirectional smart internal-link suggestions directly in the content editor.
* Added relevance scoring, important/orphaned-content priority and safe target filtering.
* Added copy-ready URLs and HTML links plus direct editing of suggested source pages.

= 5.21.0 =
* Added SEO Opportunity Center with prioritized local tasks from technical scans, content links and Search Console.
* Added task workflow states for completed, snoozed, ignored and reopened opportunities.

= 5.20.2 =
* Fixed the main settings screen being rendered twice by duplicate callbacks for the shared menu slug.

= 5.20.1 =
* Prevented the Schema health admin menu entry from appearing more than once.

= 5.20.0 =
* Added Schema Health Center with complete, incomplete, basic and custom markup totals.
* Added direct repair links for pages missing required guided-schema fields.
* Fixed technical scans to respect custom JSON-LD, individual choices and global schema defaults.

= 5.19.0 =
* Added global schema defaults for each public content type.
* Added guidance for rich-result-capable types and retained required-field validation.
* Kept individual page schema and custom JSON-LD at the highest priority.

= 5.18.0 =
* Added a dedicated XML sitemap control screen for public content types and taxonomies.
* Preserved existing sitemap output by default and combined group controls with item-level indexability rules.
* Added permission-protected settings and clean uninstall support for sitemap controls.

= 5.17.0 =
* Added redirect health labels for chains and unpublished stored targets.
* Added UTF-8 CSV export and bounded, preview-first CSV import.
* Added per-user expiring import previews, row validation and confirmation before writes.

= 5.16.0 =
* Added privacy-friendly local destination suggestions to the 404 monitor.
* Added reviewed one-click 301 recovery and dismissal for unresolved URLs.
* Prioritized the 404 workspace by demand and limited rendering for predictable performance.

= 5.15.0 =
* Added per-content-type SEO title and meta-description templates with live previews.
* Added safe variables for titles, site name, excerpts, dates, authors and separators.
* Kept individual metadata as the highest priority and preserved existing fallbacks when templates are empty.

= 5.14.0 =
* Added role-based access controls for reports, content SEO, redirects, AI tools and global settings.
* Added an administrator-only access matrix with safe defaults for administrators and editors.
* Enforced the same permissions in menus, metadata writes, AJAX handlers and administrative actions.

= 5.13.0 =
* Added an opt-in, local IndexNow queue with background batching and retry status.
* Excluded drafts, private content, noindex URLs, external canonicals and private websites from IndexNow submissions.
* Added token-only Google, Bing and Pinterest site verification metadata.

= 5.12.0 =
* Added capability- and nonce-protected bulk editing to Content Portfolio.
* Added a required preview and confirmation step before any bulk change is stored.
* Added bulk controls for indexing, important content, canonical URLs and common schema types.
* Recorded each changed page in SEO Change Intelligence and skipped unchanged pages.

= 5.11.1 =
* Kept the Content Portfolio action column and buttons inside the table container.
* Improved table column distribution and narrow-screen overflow handling.

= 5.11.0 =
* Added page-level content decay detection by comparing clicks with the previous equivalent period.
* Added query-to-page overlap analysis to identify possible search cannibalization.
* Added direct review actions and cautious explanations that distinguish opportunities from guaranteed problems.

= 5.10.0 =
* Added local link-health checks for broken internal links and links that pass through WWB redirects.
* Added a dedicated Link issues filter and clear page-level issue badges to the Content Portfolio.
* Limited checks to same-site links and bounded stored results for predictable resource use.

= 5.9.0 =
* Added a responsive Content Portfolio with clear filters for important, orphaned and stale content.
* Added an Important content setting to the post editor and SEO revision history.
* Added local incoming and outgoing internal-link counts that update when content is saved.
* Added a privacy-friendly website analysis that builds the link index locally and sends no content externally.
* Ensured WordPress' global search-engine visibility setting always overrides page and archive robots metadata.

= 5.8.1 =
* Moved the primary search and social fields ahead of optional optimization tools.
* Collapsed Smart SEO Finisher and an unconfigured AI assistant into compact, accessible summaries.
* Excluded unchanged Smart Finisher rows from the selected recommendation count.
* Clarified the difference between SEO checks needing attention and metadata recommendations.
* Prevented editor initialization events from showing a false unsaved-changes warning.
* Improved responsive spacing and scanning in the SEO editor.

= 5.8.0 =
* Added SEO Change Intelligence with page-level before/after history for metadata, social fields, robots, canonicals and schema.
* Recorded the responsible user, time, source and optional change note for manual, Smart Finisher, AI and migration changes.
* Added capability- and nonce-protected one-click restoration that preserves the replaced values as a new revision.
* Bounded history to the latest 20 meaningful changes per page and skipped no-op saves.
* Included revision data in permanent uninstall cleanup.

= 5.7.2 =
* Completed sitemap exclusion scans for sites with more than 500 matching posts or terms.
* Made migration rollback resumable until every backup has been restored.
* Restricted use of the site-wide AI provider and quota to administrators by default, with a filterable capability.
* Hardened Google token refresh responses and made Search Console cache clearing invalidate WordPress object-cache entries.
* Reconciled the standalone changelog and removed an obsolete translation-template entry.

= 5.7.1 =
* Added simple Index, Noindex, and Disable controls for author archives.
* Removed noindexed or disabled author archives from the WordPress XML sitemap.
* Added an optional permanent homepage redirect when author archives are disabled.
* Added Index, Noindex, and Disable controls for date archives.
* Added options to keep, noindex, or redirect thin media attachment pages.

= 5.7.0 =
* Rewrote the WordPress.org description in plain language and improved discovery for SEO, metadata, schema, AEO, GEO and AI-search topics.
* Fixed migration detection and explained supported fields, zero results and unchanged imports.
* Prevented unresolved title-template variables from being copied as literal page metadata.
* Added clear indexability explanations and direct links to each page's SEO panel.
* Made title length, content depth and link suggestions optional guidance outside the core score.
* Removed rigid 60/160-character storage limits while retaining practical display guidance.
* Replaced harsh audit wording with Needs attention, Review and Optional statuses.
* Made technical scans continue automatically and grouped results by type and affected pages.
* Listed missing schema fields, added direct edit links and reduced false Article schema findings.
* Completed uninstall cleanup for legacy WWB option keys and enabled clean removal by default for new installations.
* Clarified that llms.txt is experimental and is ignored by Google Search.

Earlier release notes are available in `changelog.txt` inside the plugin package.
