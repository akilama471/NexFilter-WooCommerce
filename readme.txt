=== NexFilter ===
Contributors: nextgenware, akilama471
Tags: woocommerce, product filter, ajax filter, redis, memcached
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Lightweight, performance-friendly WooCommerce product filter with a modern UI, AJAX filtering, and Redis/Memcached object cache support.

== Description ==

**NexFilter** by Nextgenware is a fast, zero-jQuery, fully free WooCommerce product filter plugin designed for speed and clean UI.

= Key Features =
* **AJAX Filtering:** Instant product filtering without page reloads.
* **Redis & Memcached Ready:** Automatically uses WordPress external object cache (Redis / Memcached) when available, with automatic transient fallback.
* **Lightweight & Zero jQuery:** Vanilla JavaScript and modern CSS loaded only on pages using `[nexfilter]`.
* **HPOS Compatible:** Full support for WooCommerce High-Performance Order Storage.
* **Nextgenware Dashboard:** Centralized settings and cache management under the Nextgenware top-level menu.

== Installation ==

1. Upload the `nexfilter` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Click **Dashboard** under NexFilter (or go to **Nextgenware → NexFilter**).
4. Add `[nexfilter]` to your shop sidebar or page.

== Changelog ==

= 1.0.0 =
* Initial release.
