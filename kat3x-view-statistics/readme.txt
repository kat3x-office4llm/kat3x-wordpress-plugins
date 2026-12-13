=== Kat3x View Statistics ===
Contributors: office4llm
Tags: statistics, analytics, privacy
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later

Aggregated store statistics for the shop team: visits, guide reads, downloads, orders and first tasks, with no personal data.

== Description ==
A shop team wants to know how many people read a guide, download a product or pay for it, but most statistics tools mix very different numbers and keep data about each visitor. This plugin shows a few store counts for one window, and for each number it says whether it was measured, for how many days, and where it comes from.

It offers three reads, open only to the shop team (manage_woocommerce):

* The totals of a window: visits, page views, guide reads, product views, downloads, install attempts, first tasks, checkouts, paid orders, refunds and renewals.
* The guide path: guide read, product view, download, per guide and language.
* The product path: product view, checkout, paid order, refund, renewal, per product and release, as counts without amounts.

The page WooCommerce > Kat3x View Statistics shows the same numbers, with the same snapshot digest.

The counts come from a snapshot that another part of the store aggregates, through the WordPress filter kat3x_view_statistics_istantanea. This release does not collect visits or events itself. When no snapshot is provided, every read says "not available" and never shows zero.

No external service is contacted. No person, address, user, order number or amount is shown. Citation and assimilation measures are off.

== Installation ==
1. Install and activate WooCommerce.
2. Install and activate this plugin on the store site. Network activation is refused.
3. Open WooCommerce > Kat3x View Statistics to see the counts of the last seven days.

== Frequently Asked Questions ==
= Does it collect data about visitors? =
No. It reads counts that are already aggregated. It keeps no identifier, no address and no order number.

= Which permissions are needed? =
The page and the three reads require manage_woocommerce. Visitors and customers cannot read them.

= Why do I see "not available" instead of zero? =
A number is zero only when its source was connected for the whole window. A missing source is shown as not available, so a gap is never read as zero.

= What does "partial coverage" mean? =
A source was connected only on some days of the window. The number covers those days and is not stretched to the whole window.

= Where do the numbers come from? =
From a snapshot of the store that another part of the store aggregates and gives through a filter. Without it the plugin has nothing to show.

= Are translations included? =
The texts are in English and ready for translation. Translations are not shipped in the package.

== Changelog ==
= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: totals, guide path and product path on one snapshot, with measurement state and coverage.

== Upgrade Notice ==
= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The plugin reads only aggregated counts and keeps none of them. Node identity and signing material of the plugin itself are local options created at activation and removed on uninstall.
