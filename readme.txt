=== ForgeHub SEO Meta & Schema ===
Contributors: wpforgehub
Tags: seo, meta tags, opengraph, schema, json-ld
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight SEO meta titles, descriptions, canonicals, OpenGraph, Twitter Cards, and clean JSON-LD schema with zero bloat and zero admin nags.

== Description ==

**ForgeHub SEO Meta & Schema** gives your site everything it needs for clean search engine visibility and rich social previews—without bloated dashboards, heavy background scripts, or intrusive upsell banners.

Most SEO suites load megabytes of unused modules, nag notices, and tracking scripts. ForgeHub SEO Meta & Schema focuses strictly on fast, clean HTML meta tags and valid JSON-LD structured data.

### Key Features (Free Version)
* **SEO Meta Titles & Descriptions**: Per-post/page/CPT metabox with live Google Search preview and character counters, plus global title separators and homepage defaults.
* **Canonical URL & Robots Control**: Override canonical URLs cleanly (without duplicate core tags) and set per-page `noindex`/`nofollow` plus sitewide protection for search, 404, and paginated archives.
* **OpenGraph & Twitter / X Cards**: Automatic social titles, descriptions, featured/fallback images (1200x630), article timestamps, and customizable Twitter Card types.
* **Clean JSON-LD Structured Data (`@graph`)**: Outputs valid `WebSite` (with SearchAction), `Organization` or `Person` (with logo & `sameAs` social profiles), `WebPage`, and `Article` schema automatically.
* **Zero Bloat & Zero Nag**: Loads assets only on relevant editor/settings screens, runs 100% locally with zero external tracking, and never shows intrusive admin banners.

### Pro Features (Separate Commercial Plugin)
Need e-commerce rich snippets, bulk editing, or BYOK AI meta suggestions? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/seo-meta-schema/) and is not bundled in this free plugin:
* **WooCommerce Product JSON-LD Schema**: Automatic rich `Product` schema with price, currency, SKU, stock availability, and aggregate ratings.
* **BreadcrumbList, FAQPage & HowTo Schemas**: Automatic hierarchical `BreadcrumbList` schema plus built-in metabox builders for `FAQPage` and `HowTo` JSON-LD.
* **Bulk SEO Meta Editor**: Edit meta titles and descriptions across published posts, pages, and products inline with instant AJAX saving.
* **AI Meta Suggestions (BYOK)**: Generate SEO titles and meta descriptions using your own OpenAI, Anthropic Claude, or Google Gemini API key with freely editable model IDs.

== Installation ==

1. Upload the `forgehub-seo-meta-schema` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > SEO Meta & Schema** to configure your title separator, homepage meta, default social share image, and Organization Knowledge Graph.
4. Edit any post or page to customize its SEO Meta Title, Meta Description, Canonical URL, Robots, and Social Sharing overrides with the live Google SERP preview.

== Frequently Asked Questions ==

= Does this plugin slow down my frontend? =
No. It adds zero frontend CSS or JavaScript and outputs only clean `<meta>` tags and a compact JSON-LD `<script type="application/ld+json">` graph in `wp_head`.

= Will it create duplicate canonical tags? =
No. When you set a custom canonical URL on a post or page, the plugin cleanly removes the default core `rel_canonical` output so only one canonical tag is printed.

= Does it send my site data to any third-party server? =
No. The Free plugin runs 100% locally with zero external HTTP calls. In the optional Pro edition, BYOK AI suggestions connect directly from your server to your own OpenAI, Anthropic, or Google Gemini account.

= Is it compatible with WooCommerce and custom post types? =
Yes. You can enable the SEO metabox for any public post type in Settings > SEO Meta & Schema. Pro adds automatic WooCommerce Product JSON-LD schema.

== Screenshots ==

1. ForgeHub SEO Meta & Schema settings dashboard showing title separator, homepage defaults, robots protection, OpenGraph/Twitter Cards, and Organization JSON-LD Knowledge Graph.

== Changelog ==

= 1.0.0 =
* Initial stable release with per-post SEO metabox & live Google SERP preview, title templates, canonical & robots control, OpenGraph & Twitter Cards, WebSite/Organization/WebPage/Article JSON-LD graph, and Pro WooCommerce Product/FAQ/HowTo/Breadcrumb schemas, Bulk Meta Editor, and BYOK AI meta suggestions.
