=== Kat3x License Updates Bridge ===
Contributors: office4llm
Tags: licenses, updates, downloads
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.2
License: GPL-2.0-or-later

Private views of your own rights, downloads and updates from authorized local sources.

== Description ==
The problem: a customer bought a plugin in your shop and wants to know three things. Is my purchase still valid? What can I download? Is there an update for my site?

The solution: this plugin answers those three questions for the signed-in customer, and only about what that customer bought. It also stops new downloads and updates when an order is refunded or cancelled.

Example: an order paid on 1 March gives downloads and updates until 1 March of the next year. If you refund one line of that order, only that line stops; the other lines keep working.

What it uses: WooCommerce itself. Downloadable products, download permissions, their expiry and the order status are the source of truth. The plugin re-reads the order every time it answers, so a stale copy never opens access.

What it does not do in 0.1:
* No license keys and no activation per site. The right belongs to the customer account, not to a site.
* No external service. The plugin never contacts our servers or any other server.
* No remote removal. A copy already installed on a customer site keeps working after a refund or after the expiry; only new downloads and new updates stop.
* No prices. Prices are set in WooCommerce by the shop owner.

== Provisional settings ==
These values are provisional. The shop owner can change each one later without changing the plugin: a developer adds one WordPress filter named in the guide.

* Rights engine: WooCommerce core.
* Full refund, cancellation, or a chargeback that your payment plugin records as a refund or a cancellation: the right of every line ends at once, downloads and updates.
* Partial refund: only the refunded lines end. A refund of an amount without lines ends nothing.
* Duration: 12 months of downloads and updates from the paid date. No grace period. A renewal is a new order.
* Sites: no per-site keys; any site of the customer can ask for updates.
* Releases and going back to a previous release: approved by the shop owner (an administrator).
* Download links: signed, valid for 24 hours. My account > Downloads always gives a fresh link.
* Free plugins hosted on wordpress.org (for example Kat3x Catalog Guard) are not served here.

== Installation ==
1. Install and activate WooCommerce, then this plugin, on a single site. Network activation is refused.
2. Sell your plugin as a downloadable product. Add the release files to the product.
3. Open WooCommerce > Licenses and updates to see the settings in use.
4. Add a release with its signature, approve it and publish it. Only an administrator can approve.

== Frequently Asked Questions ==
= What happens when an order is refunded? =
New downloads and updates stop for the refunded lines. The copy already installed keeps working.

= What happens after 12 months? =
New downloads and updates stop. The customer can buy again; the new order starts a new period.

= Can a customer see another customer's purchases? =
No. Every answer is limited to the signed-in customer, and a purchase of someone else gets the same answer as a purchase that does not exist.

= Does the plugin call home? =
No. It makes no outgoing connection.

= Which release does a customer get? =
The release that the shop owner approved and published, after the plugin checked that the file still matches its signed fingerprint.

= Where is the user guide? =
Inside the plugin, in the docs/ folder: en.md in English and it.md in Italian.

== Changelog ==
= 0.1.2 =
The release form checks its nonce before reading anything else and reads each field by name, sanitized.

= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: private reads, the rights cycle from WooCommerce orders, signed download links and release approval.

== Upgrade Notice ==
= 0.1.2 =
Security hardening of form input. No change in what you see.

= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release. The settings listed above are provisional and can change without a plugin update.

== Privacy ==
The plugin stores, in its own tables, which customer account has which right, for which order line, and when it ends: {prefix}kat3x_lub_diritti. It keeps a log of its own events without names, emails or addresses: {prefix}kat3x_lub_registro. Options: kat3x_lub_schema and kat3x_lub_release. A daily task, kat3x_lub_scadenze, marks expired rights. Node identity and its signing material are local options with autoload disabled. Uninstalling removes the tables, the options and the daily task. Nothing is sent outside the site.
