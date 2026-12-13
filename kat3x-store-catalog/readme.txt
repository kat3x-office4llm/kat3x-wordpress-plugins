=== Kat3x Store Catalog ===
Contributors: office4llm
Tags: catalog, comparison, woocommerce
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.2
License: GPL-2.0-or-later

Helps shoppers find the plugin that fixes their shop problem, with facts they can check.

== Description ==
The problem: a shop owner has a problem, for example wrong prices after an import,
and does not know which plugin fixes it. Product pages often say what a plugin is,
not which problem it solves.

What it does: it shows a public catalog of Kat3x plugins. Each plugin sheet says,
in this order: the problem it solves, what it does, what it does not do, an example,
what you need, the price read from your shop, the buy button and the first guide.
Visitors can search by problem, compare two plugins on facts that show their source,
and check if a plugin was tried with their WordPress and WooCommerce versions.

Example: a visitor searches for "check catalog errors". The catalog shows the plugin
for that problem, its current release, and says plainly when a fact is not known.

What it does not do:
* It does not sell, set prices, change stock or run the checkout. WooCommerce does that.
* It never invents a price. If the shop has no price yet, it says "Price not available yet".
* It does not rank plugins or call one "the best". Comparisons show facts with sources only.
* It does not grant downloads or licences. That belongs to the licence part of the store.
* It does not change any product, order or customer. All public reads only read.

What it depends on: the guides of each release come from the guides part of the store;
release approval comes from the licence part of the store, read through the filter
kat3x_store_catalog_release_approvata (no approval means the release stays hidden);
the public connection for assistants is handled by the store gateway, not by this plugin;
the optional question box on a page (see the questions below) answers only from your own site.

== Installation ==
1. Install WooCommerce, then upload the plugin ZIP and activate it on one site.
   Network activation is refused.
2. As a shop manager, open WooCommerce > Store Catalog.
3. Receive a release file and its SHA-256, then publish the approved releases.
   The same steps exist on the command line: wp kat3x-store-catalog importa | promuovi | ripristina | ritira | stato.
4. Put a plugin sheet on a page with the shortcode [kat3x_store_catalog id="plugin-id"].
5. If you want a question box on a page, add the shortcode [kat3x_faccia_kat3x_store_catalog].
   It shows up only on the pages where you put it.

== Frequently Asked Questions ==
= Who can read the catalog? =
Anyone, without logging in, but only data that was published on purpose:
approved releases of products that are public in WooCommerce or not listed there yet.

= Where does the price come from? =
From WooCommerce, at the moment of reading. Nothing is stored or guessed.

= What if WooCommerce cannot be read? =
The catalog keeps showing the last approved description and says it may be out of date.
It does not show a price and does not offer to buy.

= What data does the plugin keep? =
Its own data only: the option kat3x_store_catalog_proiezione (approved releases, the
previous revision for restore, received release events; not loaded on every page),
a short technical cache in the transients kat3x_store_catalog_cache_<language> (one hour,
emptied when a product changes), the option kat3x_store_catalog_lingue (the list of
languages the catalog answers in, with their reading direction and fallback language),
and the local node options of the Kat3x skeleton.

= Which languages does it speak? =
English, Italian, German, French and Spanish at the start. More languages can be added
later with a language package, without changing the plugin. If a plugin has no text in
the asked language, the sheet shows the text of the fallback language and says so.
The plugin never translates by itself. A language that is not on the list is refused.
No log, no scheduled task, no outgoing connection. The question box adds no stored data of its own.

= How does it change? =
Only from the admin page (shop manager and a security check) or from WP-CLI. Public reads never change it.

= Can a visitor or a browser assistant ask the catalog from a page? =
The problem: visitors, and assistants that browse pages for them, often have to read a
whole page to find one answer. What it does: the shortcode [kat3x_faccia_kat3x_store_catalog]
shows a question box with four questions: search by problem, read one plugin sheet,
compare two plugins on facts with sources, and check WordPress and WooCommerce versions.
Example: a visitor types "product list errors" and gets the matching plugins.
* It shows only public catalog data, the same a visitor already sees. Every answer is read
  as a visitor who is not logged in, even when a shop manager asks.
* It works without JavaScript: the box sends the question to your own site. Without
  JavaScript the question travels in the page address (for example ?kat3x_faccia_input[query]=...),
  so it can show in the browser history and in your hosting's access log. A question longer
  than 8192 bytes is refused with a short message.
* The box script and the address it asks are on your own site. The plugin itself does not
  contact any other site.
* Some browsers can offer these four questions to an assistant as tools. The box does this
  only when the browser offers it, and it still works for people when it does not.
* An assistant you choose can take what it reads elsewhere. The plugin cannot control the
  assistant, other scripts on the page or what is shown on the screen.
* The box has no limit on how often it can be asked. Floods of requests are stopped by the
  store's request protection or by your hosting.
* The box is not covered by the Kat3x help service yet.
* Which browsers and assistants work: not measured yet. We will publish the combinations we
  try, with the date we tried them.

The page is meant also for assistants that browse and click; using it as tools depends on
the browser and the assistant, and we publish the combinations we tried.

== Changelog ==
= 0.1.2 =
The admin form reads each field by name and sanitizes it after the nonce check; the request method is sanitized before it is compared.
The question box sends its form with GET: without JavaScript the question is in the page address, and a question longer than 8192 bytes gets a short message.

= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: search, plugin sheet, comparison and version check, read-only.

== Upgrade Notice ==
= 0.1.2 =
Security hardening of form input.

= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
No customer, order or licence data is read or sent. Events about catalog changes
carry only the product, the release and a revision number. The local node keeps its
signing material in a database option with autoload disabled; protect database access
and give staging copies a new identity. Uninstalling removes the plugin's own options.
