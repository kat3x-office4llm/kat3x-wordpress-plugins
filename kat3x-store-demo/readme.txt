=== Kat3x Store Demo ===
Contributors: office4llm
Tags: demo, evidence, woocommerce
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later

Lists synthetic product demos of the store and shows their approved public snapshots; live demo starts stay off until decided.

== Description ==
People want to see a product working before they install it. This plugin shows which product demos your store offers
and lets anyone read the result of a demo run that a person has approved.

Each demo runs on test data only. A demo is listed only with the ZIP of its official release and with the expected result
to compare against; a test build ZIP is refused. A result is shown only after a person approved it, and only if it carries
no secret, no internal server name and no server path.

Example: a visitor asks which demos exist. The list shows Demo A of Catalog Guard 0.4.1 with its release fingerprint and
a snapshot to read. Reading the snapshot shows the counts of the run and its limits.

The plugin only reads. It does not run demos, it does not publish results and it does not touch your products, orders,
customers or licences. Live demo starts are off in this release: the start check always answers that it is not enabled,
until the store owner decides.

The demo list, the release fingerprints and the approved snapshots come from other parts of the store through three
WordPress filters with their own names: kat3x_store_demo_catalogo, kat3x_store_demo_manifesti and kat3x_store_demo_istantanee.
When they are absent, the list is empty and says so.

No external service is contacted and no event is sent. The shared skeleton supplies the local site identity and text handling.
The private signing key of that identity is kept in a database option with autoload disabled; protect backups and site copies,
and give staging copies a new identity. Uninstalling removes local data; it is not an external revocation.

== Installation ==
1. Install WooCommerce, then this plugin, on a site with PHP 8.1 or newer and WordPress 6.9 or newer.
2. Activate it per site; network activation is refused.
3. Open WooCommerce > Kat3x Store Demo as a user who can manage the store to see what is listed and what is refused.

== Frequently Asked Questions ==
= Who can read the demo list and the snapshots? =
Anyone, also a visitor who is not logged in: both show only public, approved content.

= Can a visitor start a demo? =
No. Live starts are off until the store owner decides. The start check is open only to store managers and answers that it is not enabled.

= Why is a demo missing from the list? =
The page in WooCommerce > Kat3x Store Demo lists the refused entries with the reason, for example a test build ZIP or a missing expected result.

= Why is a snapshot not shown? =
It is not approved, it is not from a coherent run, or it still carries data that must not be public.

= What does a visitor see when the store gives no demo list? =
An empty list that says the catalogue is empty. Nothing is invented.

= Does the plugin connect to other sites or send data? =
No. It reads only what the store gives it on the same site and sends nothing anywhere.

== Changelog ==
= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: demo list and snapshot reading; live start check present but off.

== Upgrade Notice ==
= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The plugin reads only the demo list, the release fingerprints and the approved snapshots given by the store. It stores no
visitor data. Activation writes the local site identity options of the shared skeleton.
