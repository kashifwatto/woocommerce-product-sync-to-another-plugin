=== Woo Product Sync ===
Author: kashifwatto
Author URI: https://kashifwatto.com
Tags: woocommerce, rest-api, product-sync, multistore
Requires at least: 5.8
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.2
License: GPLv2 or later

A learning-focused WooCommerce plugin that syncs products from one store to
another over the WooCommerce REST API.

== Description ==

Woo Product Sync pushes products from a source store (Store A) to a target
store (Store B) automatically whenever a product is created or updated. It was
built as a practice project to understand the WooCommerce REST API, hook
lifecycle, and the idempotency problems that come with any sync system.

When you publish or edit a product on Store A, the plugin sends it to Store B.
On the first sync it creates the product and remembers the remote ID. On every
edit after that, it updates the same product instead of creating a duplicate.

== Features ==

* Auto-sync on product create and update
* Auto-generated SKU with a configurable prefix (set on the settings page)
* Create-or-update logic (POST on first sync, PUT on later edits) so products
  are never duplicated
* Syncs title, description, short description, regular price, and sale price
* Syncs featured image and gallery images
* Syncs categories and tags by name, creating them on Store B if they don't
  already exist
* Simple settings page for Store B URL and API credentials
* Logging via error_log for easy debugging during development

== How It Works ==

1. Store B generates a REST API key (Read/Write).
2. Store A is given that key, the secret, and Store B's URL on the settings page.
3. A product is published or edited on Store A.
4. The plugin builds a payload (title, price, description, images, categories,
   tags) and sends it to Store B's /wp-json/wc/v3/products endpoint.
5. The returned remote product ID is stored on Store A in post meta
   (_store_b_id) so future edits update the same product.

== Installation ==

1. Generate a WooCommerce REST API key on Store B:
   WooCommerce > Settings > Advanced > REST API > Add Key (Read/Write).
2. Copy the Consumer Key and Consumer Secret.
3. Install and activate this plugin on Store A.
4. Go to the Product Sync menu in wp-admin.
5. Enter Store B's URL, the Consumer Key, the Consumer Secret, and an SKU prefix.
6. Save, then publish or edit a product on Store A to test.

== Settings ==

* Store B URL: the full URL of the target store (no trailing slash needed).
* Consumer Key: the WooCommerce REST API consumer key from Store B.
* Consumer Secret: the matching secret.
* SKU Prefix: products without an SKU get one auto-generated as PREFIX +
  product ID (for example SYNC-34).

== Known Limitations ==

This is a learning project, not a production plugin. Current limitations:

* Only simple products are supported. Variable products are not yet handled.
* The sync runs during the product save, so a slow or unreachable Store B will
  slow down saving. Moving the request to a background job is a planned
  improvement.
* Category and tag lookups make an API call per term with no caching.
* Local development note: image sync by URL only works when both stores are
  reachable on public URLs. On a local setup where both sites use .local
  domains, Store B cannot fetch images from Store A by URL. A base64 image
  version is needed for fully offline testing.
* No retry logic if a request fails.

== Roadmap ==

* Update vs create logic (done in 1.2)
* Categories and tags (done in 1.2)
* Gallery images (done in 1.2)
* Variable product support
* Background/async sync using Action Scheduler
* Sync status column in the admin product list
* Caching for category and tag IDs
* Two-way sync with loop protection

== Changelog ==

= 1.2 =
* Added create-or-update logic (PUT vs POST) to stop duplicate products
* Added category and tag sync (created on Store B if missing)
* Added gallery image sync

= 1.1 =
* Fixed double-execution that caused products to sync twice
* Added auto-generated SKU with configurable prefix
* Added image handling with empty-URL filtering

= 1.0 =
* Initial version: basic one-way product sync over the REST API

== Disclaimer ==

Built for learning and demonstration. Use at your own risk. Always test on a
staging environment before running against real stores.