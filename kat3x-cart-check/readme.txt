=== Kat3x Cart Check ===
Contributors: office4llm
Tags: cart, diagnostics, woocommerce, shipping, coupons
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.2
License: GPL-2.0-or-later

Tests a cart in memory and explains price, coupon, tax and shipping step by step, with the source of each step. Creates no order.

== Description ==

The problem: a customer pays a different amount than the shop owner expects, and nobody can say which rule changed it.
A coupon, a tax rate, a shipping zone or another plugin can each change the amount of a cart, and the checkout shows only
the result.

This plugin lets the administrator build a test cart and computes it in memory, step by step, with the source of each
step. It creates no order, saves no cart, reserves no stock and sends no email.

Steps in this version:

* Product price, and the price of the selected variation, as WooCommerce uses it. When another component changes the
  price, the change is shown and its rule is "Not seen": the plugin does not guess which plugin did it.
* Role of the test: whether another plugin can change prices by role. The price of another role is "Not seen", because
  it could be read only by logging in as that role.
* One coupon: valid, expired, below or above its spending limits, or not covering the products of the test.
* Taxes for the destination country, for prices entered without tax.
* Packages and shipping rates for the destination zone (flat rate, free shipping, local pickup), the reason when a rate
  disappears, and the difference between an incomplete address and a destination without rates.
* Total of the test, and the difference from the expected total written by the administrator.
* Which checkout the shop uses (classic or block checkout), from the checkout page.

A second calculation for comparison: the same cart is also computed by WooCommerce itself, on a cart object that lives
only in memory, without session and without cookie. When the two calculations differ, the report shows the
difference at its step (a line, a fee, the total) as "Needs review", without a plugin name.

Each step gives one of four results: "No issue seen", "Needs review", "Not seen" (the source could not be read, with the
reason) or "Not applicable" (the source was read and the step does not concern this cart). A missing value stays empty
with its reason; it does not become zero.

Read-only check: while the test reads the shop, the plugin blocks and counts every database write, network request and
email attempted by any code, its own or another plugin's. For those few milliseconds the writes of other plugins are
blocked too. A count above zero stops the test and says so.

Limits, stated plainly:

* The plugin computes with the rules it can read. A rule of another plugin that cannot be read comes out as "Not seen".
* This is not the price the checkout will charge: the real checkout can depend on the customer, the session and plugins
  that act only at payment time.
* Prices entered with tax included, compound tax rates, cost formulas in shipping methods, coupons with category, email
  or per-customer limits, and shipping methods of other plugins are "Not seen" in this version.
* An object cache server (Redis, Memcached) is outside the read-only check: what code writes there is not blocked.
* The test cart belongs to the administrator; customers and their carts are not touched.

The plugin makes no HTTP request and sends nothing anywhere. It does not change prices, coupons, taxes, shipping
settings or the settings of other plugins.

The interface text is in English. The release ZIP carries the POT template; translations can come through
translate.wordpress.org. The guides are in the ZIP: docs/en.md and docs/it.md.

== Installation ==
1. Install the release ZIP on a site with PHP 8.1 or later, WordPress 6.9 or later and WooCommerce.
2. Activate the plugin on one site; network activation is refused.
3. As a user with manage_options, open WooCommerce > Kat3x Cart Check.
4. Write the product IDs and quantities, the destination country and, if you like, a coupon and the expected total, then
   run the test.

== Frequently Asked Questions ==
= Does the plugin create orders or change my shop? =
No. The test is computed in memory. The only thing the plugin writes is the summary of the last test, and only when you
press "Run the test and keep its summary".

= Who can run the test? =
Only users with manage_options. A Shop Manager without manage_options does not see the page, and the two readings
registered with the WordPress Abilities API need the same permission.

= What does it store? =
One option, kat3x_cart_check_ultima_prova, with the steps and results of the last kept test, not loaded automatically,
at most 32 KB. It keeps no coupon code, postcode, city or customer data. Uninstalling the plugin removes it. Activation
also stores the local node identity options of the shared plugin code; uninstalling removes them too.

= Why does a step say "Not seen"? =
Because its source could not be read: a product or variation is missing, another plugin changes that step in a way the
plugin cannot read, or the destination is incomplete. "Not seen" is not a pass.

= Does it work with my discount or shipping plugin? =
This version has been tried on a test shop without third-party plugins, with small test filters that imitate their
rules. A rule of another plugin shows as a difference at its step, without the plugin name, or as "Not seen".

= Does it tell me what the customer will pay? =
No. It tells you what it computed with the rules it could read, and where it could not read.

== Changelog ==
= 0.1.2 =
Readme: every section heading is followed by a blank line, as in the WordPress readme example. No change in behaviour.

= 0.1.1 =
Tested with WordPress 7.2. No change in behaviour.

= 0.1.0 =
First release: a test cart computed in memory and explained step by step (price, role, coupon, tax, packages and
shipping, total and expected total), compared with WooCommerce's own calculation of the same cart. No orders, no
sessions, no emails, no connections.

== Upgrade Notice ==
= 0.1.2 =
Readme layout only. Nothing to do after the update.

= 0.1.1 =
Compatibility release for WordPress 7.2. Nothing to do after the update.

= 0.1.0 =
First release. Read-only; stores one summary option only when asked.

== Privacy ==

The plugin keeps only the summary of the last test the administrator chose to keep: steps, results, sources and the
country of the test. It stores no coupon code, address, customer or visitor data, and it sends nothing outside the site.
The option is removed when the plugin is uninstalled. Protect database access and site copies as usual: the shared code
also keeps local node key options.
