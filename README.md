# WWB SEO Master 5.7.1

WWB SEO Master is a privacy-first WordPress SEO toolkit requiring WordPress
6.0+ and PHP 8.0+. It has no license check, advertising or telemetry.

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

The release package also completes sitemap exclusion scans on large sites,
makes migration rollback resumable, and restricts use of the configured AI
provider to administrators by default through a filterable capability.

## Main features

* Metadata, social previews, linked schema, breadcrumbs and core sitemaps.
* Redirects, privacy-safe 404 monitoring and batched technical audits.
* Local multilingual content analysis and internal-link suggestions.
* Guided schema, connected public identity, crawler policy and `/llms.txt`.
* Optional read-only Google Search Console integration.
* Optional review-only AI optimization and backlink candidate research.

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
