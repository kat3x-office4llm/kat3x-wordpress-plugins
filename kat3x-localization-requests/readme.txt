=== Kat3x Localization Requests ===
Contributors: office4llm
Tags: languages, translations, localization
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later

Reads the published language registry, finds existing translations of products and guides, and shows the state of your own requests.

== Description ==
Customers of the store often want a plugin or a guide in their own language, and they do not know whether a checked translation already exists. This plugin answers that question, and it never translates anything itself.

It offers four reads and one request that is not enabled yet:

* The list of supported languages, with writing direction, fallback language and whether each language is ready for plugin screens and for guides.
* A search for an existing checked translation of a public guide or of a plugin release in one language. When there is none, the answer names the fallback language instead.
* A preview for a signed-in customer: does a translation already exist, in which state, and does it need a human review.
* The state of the signed-in customer's own language requests.
* Sending a new language request is not enabled in this version: every attempt is refused and nothing is recorded.

Private guides of one customer are never shown to another customer or to visitors. A guide that is not public is answered exactly like a guide that does not exist.

Inputs from the other parts of the store are WordPress filters with their own names, filled by those parts: kat3x_localization_requests_registro (the language list), kat3x_localization_requests_catalogo (products, releases and guides), kat3x_localization_requests_archivio (checked translations), kat3x_localization_requests_diritto and kat3x_localization_requests_tenant (rights of the customer), kat3x_localization_requests_richieste (states of the requests). When a filter is empty, the answer says so. The public translations are offered to the store pages on the filter kat3x_localization_requests_varianti_pubbliche.

No external service is contacted. No event is sent in this version.

== Installation ==
1. Install and activate WooCommerce.
2. Install and activate this plugin on the store site. Network activation is refused.
3. Open WooCommerce > Kat3x Localization Requests to see which inputs are connected.

== Frequently Asked Questions ==
= Does it translate my texts? =
No. Translations are made and checked elsewhere. This plugin only tells whether a checked translation exists and in which state.

= Which permissions are needed? =
The language list and the search of public material are open to visitors. The preview and the own requests need a signed-in customer. Sending a request is not enabled; it is registered for shop managers with manage_options only. The administration page requires manage_woocommerce.

= Can a customer see the private guides of another customer? =
No. The search shows public material only, and a private guide answers like a guide that does not exist.

= What happens when my language is missing? =
The answer says that the language is not available and names the fallback language from the language list. No text is translated on the fly.

= Why can I not send a new language request? =
Sending requests waits for a decision of the store owner. Until then the request is refused with a fixed code and nothing is stored.

= Is anything stored in my database? =
Only the identity of the plugin node, created at activation. No request is stored in this version. On uninstall the plugin removes its node data and its request table, if one exists.

== Changelog ==
= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: language list, search of existing translations, request preview and own requests; sending a request is not enabled.

== Upgrade Notice ==
= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The plugin reads no customer data from the shop and stores no request in this version. The right and the tenant of a customer come from the store's own filters. Node identity and signing material of the plugin itself are local options created at activation and removed on uninstall.
