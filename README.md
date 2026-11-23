# WWB SEO Master 5.55.2

WWB SEO Master is a privacy-first WordPress SEO toolkit requiring WordPress
6.0+ and PHP 8.0+. It has no license check, advertising or telemetry.

Version 5.53.0 prepares editorial SEO metadata for WordPress 7.2 autosaves and
revisions, aligns the read-only Abilities with the finalized object schema, and
adds optional Search Console reports for branded and visual or multimodal
discovery. Unavailable Google data is shown as unavailable rather than zero.

Version 5.54.0 adds an evidence-led AI Visibility Center that separates measured
Google discovery, locally verified crawler eligibility and prioritized guidance.
It does not estimate or invent Google's dedicated generative-AI visibility data.

Version 5.55.0 streamlines the administration experience around one clear path:
Overview, Next actions, Autopilot and Impact Lab. Specialist workspaces now open
in a focused Essentials view, Settings follows a user-first structure, and the
editor places safe page improvements before diagnostic detail.

Version 5.55.1 removes stale priority actions when their page has been deleted,
trashed or unpublished, and avoids presenting internal WordPress administration
addresses as public page context.

Version 5.55.2 makes full-site Autopilot work visible with live progress,
analyzed-page counts, last activity, retry feedback and a persistent completion
summary.

Version 5.6 adds provider-aware AI support. On WordPress 7.0+, the plugin first
uses the built-in `wp_ai_client_prompt()` API when a configured connector can
support the structured request. WordPress 6.x and unsupported native requests
can continue to use an administrator-configured direct OpenAI fallback. No AI
request runs automatically, and no generated change is published automatically.

Version 5.6.1 adds an accessible editor status that clearly distinguishes
recommendations added to the editor from changes confirmed as saved by
WordPress. Modified fields are highlighted, save progress is announced, and
both the classic and block editors confirm successful SEO saves in context.

Version 5.6.2 addresses the WordPress.org pre-review findings by moving admin
styles and dynamic script data to WordPress enqueue APIs, tightening public
prefixes and notice scope, and correcting the directory contributor metadata.

Version 5.7.1 adds simple indexability and redirect controls for author archives,
date archives and media attachment pages while retaining the clarity and cleanup
improvements from 5.7.0. It fixes migration detection,
completes legacy-data removal, continues long technical scans automatically,
groups repeated findings, names missing schema fields, and separates genuine
problems from optional SEO guidance.

Version 5.7.2 completes sitemap exclusion scans beyond 500 candidates, makes
migration rollback resumable, and limits use of the shared AI provider to
administrators by default through a filterable capability. It also validates
Google token-refresh responses and clears Search Console transients through
WordPress so runtime object caches are invalidated correctly.

Version 5.8.0 adds SEO Change Intelligence. Meaningful metadata, social,
canonical, robots and schema changes are stored as a bounded page-level history
with before/after values, actor, time, source and an optional note. Authorized
editors can restore an earlier version without losing the values it replaces.

Version 5.8.1 streamlined the editor experience: essential search and social
fields appear before optional tools, Smart Finisher and unavailable AI controls
stay compact until requested, unchanged recommendations are excluded, and the
save-state indicator no longer reacts to editor initialization events.

Version 5.9.0 adds a local Content Portfolio for important, orphaned and stale
content, with incoming and outgoing internal-link counts and a responsive,
action-oriented overview.

Version 5.10.0 adds local link-health checks for broken internal links and
links that pass through redirects, with focused filters in Content Portfolio.

Version 5.11.0 turns Search Console data into prioritized page-level insights
for content decline and possible query overlap between multiple URLs.

Version 5.11.1 fixes Content Portfolio table containment at desktop and narrow
screen widths.

Version 5.12.0 adds preview-first bulk editing with per-page permissions and
SEO revision history for every stored change.

Version 5.13.0 adds opt-in IndexNow batching and token-only site verification
for Google, Bing and Pinterest.

Version 5.14.0 adds role-based SEO access controls for reports, content editing,
redirects, AI tools and global settings. Administrators keep full access, while
editors receive safe report and content-SEO defaults that can be adjusted from
the new Access screen.

Version 5.15.0 adds reusable SEO title and description templates for each public
content type, with live previews and individual page metadata taking priority.

Version 5.16.0 turns the privacy-safe 404 log into a recovery workflow. It ranks
published destinations locally and creates a permanent redirect only after an
authorized administrator reviews and confirms the target.

Version 5.17.0 adds redirect-health labels and portable CSV tools. Imports are
validated, previewed and confirmed before any redirect is written.

Version 5.18.0 adds global XML sitemap controls for public content types and
taxonomies while preserving individual noindex and canonical exclusions.

Version 5.19.0 adds validated schema defaults per public content type while
retaining individual schema selections and custom JSON-LD as higher priorities.

Version 5.20.0 adds a local Schema Health Center and aligns technical scans with
the same custom, individual and global schema priority used on the frontend.

## Main features

* Metadata, social previews, linked schema, breadcrumbs and core sitemaps.
* Redirects, privacy-safe 404 monitoring and batched technical audits.
* Local multilingual content analysis and internal-link suggestions.
* Guided schema, connected public identity, crawler policy and `/llms.txt`.
* Optional read-only Google Search Console integration.
* Optional review-only AI optimization and backlink candidate research.
* Bounded SEO change history with safe one-click restoration.
* Content portfolio with important, orphaned and stale-content workflows.

## Security and data lifecycle

Administrative writes require capabilities and nonces. REST metadata uses
object-level authorization callbacks. Stored and returned values are validated,
sanitized and escaped for context. AI and Google secrets are encrypted with the
site authentication keys. External HTTP calls use fixed or validated HTTPS
destinations, bounded responses and no redirects.

Deactivation preserves data. Uninstall preserves data unless permanent cleanup
was explicitly enabled. See `readme.txt` for the complete External Services
disclosure and release changelog.

## Extension points

* `wwb_seo_analysis_html`
* `wwb_seo_post_locale`
* `wwb_seo_schema_graph`
* `wwb_seo_modules_loaded`
