=== Kat3x Store Onboarding ===
Contributors: office4llm
Tags: onboarding, guides, receipts
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later

Neutral connection steps, a check of the caller's own store session and a guided first task with a receipt check.

== Description ==
New customers of the store often do not know how to connect their chat app, and they are tempted to paste a password into the chat. This plugin gives them clear steps instead, and never asks for a password, a key or a code.

It offers three reads:

* Connection steps for the store and for the customer's own WordPress site, in five languages, with the same revision in each language.
* A check of the caller's own store session: what the store sees, or a clear "not available" when it cannot see it.
* A guided first task with the Guard plugin, release 0.4.1, and a check of the signed receipt the customer chooses to bring.

The store never connects to the customer's site. A receipt check proves that the signature is intact and which release produced it; it does not prove who owns the key. No receipt is kept.

Inputs from the other parts of the store are WordPress filters with their own names, filled by those parts: kat3x_store_onboarding_sessione (session details), kat3x_store_onboarding_client (known chat apps and their test state) and kat3x_store_onboarding_guida_statica (revision of the static guide). When a filter is empty, the answer says so.

No external service is contacted. No event is sent in this release.

== Installation ==
1. Install and activate WooCommerce.
2. Install and activate this plugin on the store site. Network activation is refused.
3. Open WooCommerce > Kat3x Store Onboarding to see which inputs are connected.

== Frequently Asked Questions ==
= Does it change anything on the customer's site? =
No. The first task only uses read steps of the Guard on the customer's own site, and the customer runs them.

= Which permissions are needed? =
The steps and the session check are open to visitors. The first task needs a signed-in customer. The administration page requires manage_woocommerce.

= Are translations included? =
The texts are in English and ready for translation. Without a language pack the answer stays in English and says so.

= Does the receipt check prove who owns the site? =
No. It proves that the receipt was not changed and which release produced it. Who owns a key is a separate decision.

= Is the receipt kept by the store? =
No. The store checks it and forgets it. It is checked only when the customer gives consent to send it.

= What happens when the store cannot see the session details? =
The session check answers "not available". It never answers that the connection works when it cannot see it.

== Changelog ==
= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: connection steps, store session check, guided first task with receipt check.

== Upgrade Notice ==
= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The plugin reads no customer data from the shop and keeps no receipt. Node identity and signing material of the plugin itself are local options created at activation and removed on uninstall.
