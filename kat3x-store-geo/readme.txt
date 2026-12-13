=== Kat3x Store GEO ===
Contributors: office4llm
Tags: llms-txt, sitemap, seo, woocommerce
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.3
License: GPL-2.0-or-later

A short reading list at /llms.txt for AI assistants, built from approved Store Catalog products.

== Description ==
The problem: an AI assistant that visits your store does not know which pages are worth reading.
It may read a draft, an old guide or a product you no longer sell.

The plugin prepares a short list of approved Store Catalog products with public WooCommerce pages.
By default, the list waits for approval before it goes online at /llms.txt.
Example: a product with a password stays out of the preview.

What it does:
* Builds the list only from published and approved entries. Each entry is checked again with WordPress before it is listed.
* Keeps every version of the list. You can go back to an older version from the admin screen.
* Records a receipt for each version, with the digest of the bytes really served.
* Answers 410 for the address of a withdrawn guide or product, and 301 when only the address changed.
* /llm.txt sends visitors to /llms.txt with a 301.
* Offers two public read-only queries (the list, and its status) and one preview for the person who approves.

What it does not do:
* It does not translate, write or change your guides and products. It does not change prices or orders.
* It does not create the sitemap, robots.txt, structured data or language links. WordPress, WooCommerce or your SEO plugin do that; this plugin checks that they agree with the list.
* One change to the WordPress sitemap: pages protected by a password are left out of it, because they are not public.
* It does not promise that an assistant will read, cite or recommend your store.
* It sends nothing to any outside service.
* llms-full.txt is not published.
* Guides are not connected in this release.
* Two publications at the very same moment: the second one is refused and must be prepared again.

Provisional settings, chosen to start now and to be confirmed later. Each one is changed in one place
with a WordPress filter, without editing the plugin:
* approval by an assistant: no. A person approves from the admin screen (filter kat3x_store_geo_approvazione_per_assistenti).
* /llm.txt: 301 to /llms.txt (kat3x_store_geo_alias_llm_txt, "301" or "nessuno").
* llms-full.txt: not in 0.1 (kat3x_store_geo_llms_full_txt).
* outdated guides in the list: no (kat3x_store_geo_guide_stantie_nell_indice).
* price lists of other sellers: no (kat3x_store_geo_prezzi_di_terzi).
* answer for a withdrawn page: 410 (kat3x_store_geo_risposta_url_ritirato, 410 or 404).
* readers that are refused: none (kat3x_store_geo_agenti_bloccati).
* when another plugin or a file already serves /llms.txt: this plugin steps aside and says so (kat3x_store_geo_altro_indice).
* who approves: administrators, manage_options (kat3x_store_geo_permesso_approvatore).
* languages: English, Italian, German, French and Spanish, with English as fallback; a new language is added to the list of languages, with no code change (kat3x_store_geo_registro_lingue).
A value that does not fit the expected form is ignored, and the screen shows it.

== Installation ==
1. Upload the release ZIP on a test copy of your store first. PHP 8.1, WordPress 6.9 and WooCommerce are needed.
2. Activate Store Catalog and then Store GEO on one site.
3. Open WooCommerce > Index for AI assistants as an administrator.
4. Press "Prepare a preview", read the list, then press "Approve and publish".
5. Open your-site/llms.txt to see the published list.
Pretty permalinks must be on, so that WordPress receives the /llms.txt address. A real llms.txt file in the
site folder is served by the web server before WordPress: in that case this plugin steps aside.

== Frequently Asked Questions ==
= Who can publish or go back to an older version? =
Only the person who approves (provisional: administrators). Shop managers can read the list but cannot change it. Every change asks for a confirmation code of the page (nonce).

= Can an AI assistant publish a new version? =
No. Assistants can only read the published list and its status.

= What happens if a check fails? =
The version online stays online. The failure is recorded with a short reason code, never with paths or messages of the server.

= What is stored, and where? =
The plugin keeps its own data in WordPress options without autoload: the versions of the list, the pointer to the version online, receipts and events. Uninstalling removes all of them.

= Where is the user guide? =
Inside the plugin, in the docs/ folder: en.md in English and it.md in Italian.

= Does the plugin send data to other services? =
No. It sends nothing to any outside service.

== Changelog ==
= 0.1.3 =
Approved Store Catalog products can enter the index. By default, publication waits for approval. Guides are not connected in this release.

= 0.1.2 =
The index screen checks its nonce before reading anything else and reads each field by name, sanitized.

= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: list from published and approved entries, versions, receipts, going back, 410 for withdrawn pages, provisional settings.

== Upgrade Notice ==
= 0.1.3 =
Review the next index in the dashboard before publishing.

= 0.1.2 =
Security hardening of form input. No change in what you see.

= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The list contains public addresses and titles only. No customer data, order data or personal data is read or stored.
Nothing is sent to an outside service. The node identity of the shared skeleton is local; its signing key stays in a
database option without autoload: protect database access and site copies.
