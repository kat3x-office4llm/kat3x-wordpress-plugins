# Kat3x Store Catalog · 0.1.2

A guide for the people who run the shop.

## The problem

Your visitors arrive with a problem, for example "my prices are wrong after an import",
not with a plugin name. If your plugin pages only say what each plugin is, people leave
without knowing which one helps them.

## What the catalog does

It shows your Kat3x plugins by the problem they solve. Every plugin sheet follows the
same order:

1. the problem it solves;
2. what it does;
3. what it does not do;
4. an example;
5. what you need (WordPress and WooCommerce versions);
6. the price, read from WooCommerce when the page is shown;
7. the buy button;
8. the first guide for that release.

Visitors can also search by problem, compare two plugins on facts that show their
source, and check whether a plugin was tried with their WordPress and WooCommerce
versions.

## What it does not do

- It does not sell. Price, stock, cart and checkout stay in WooCommerce.
- It never invents a price. With no price in WooCommerce the sheet says
  "Price not available yet".
- It does not say which plugin is "the best". A comparison shows only facts with sources,
  and says that the shop also sells these plugins.
- It does not give download rights or licences.
- It does not change products, orders or customers.

## An example

A visitor types "check catalog errors". The catalog shows the plugin made for that
problem. On its sheet the visitor reads what it checks, what it leaves alone, a short
example, the versions it was tried on, the price from your shop and a link to the first
guide. If a fact has no source yet, the sheet says "Not known" instead of guessing.

## Daily use

You need the "manage WooCommerce" permission (shop manager or administrator).

1. Open **WooCommerce > Store Catalog**.
2. **Receive release**: paste the release file (`<plugin>-<version>.s04.json`) and its
   SHA-256 from the release package. You can add texts and facts for the sheet.
   A received release is not public yet.
3. **Publish approved releases**: a release appears only when it passed the exit check,
   its file matches the checked ZIP, and the release approval said yes.
4. **Restore previous revision**: if an update left the sheet, the guide and the download
   pointing to different releases, this goes back to the last coherent revision.
5. **Withdraw plugin**: removes a plugin from the catalog at once, even from the cache.

The same actions exist on the command line:

```
wp kat3x-store-catalog importa <plugin>-<version>.s04.json --contenuti=<texts>.json
wp kat3x-store-catalog promuovi
wp kat3x-store-catalog ripristina
wp kat3x-store-catalog ritira <plugin-id>
wp kat3x-store-catalog stato
```

To show a sheet on a page, add the shortcode `[kat3x_store_catalog id="plugin-id"]`.
Add `lingua="it"` (or de, fr, es) for another language. If a text is missing in that
language, the text of its fallback language (English at the start) is shown and the
answer says so.

## Languages

The catalog keeps a list of the languages it answers in: English, Italian, German,
French and Spanish at the start. Each language has its reading direction (left to right
or right to left) and a fallback language. A new language arrives as a language package
with its version and its SHA-256: use **Load language package** on the same page, or
`wp kat3x-store-catalog lingua <package>.json`. No change to the plugin is needed.
The catalog never translates a text by itself, and a language that is not on the list
is refused.

## What the plugin keeps

- `kat3x_store_catalog_proiezione`: the approved releases shown in the catalog, the
  previous revision for restore and the release events already received. Not loaded on
  every page.
- `kat3x_store_catalog_cache_<language>`: a technical cache of one hour, emptied when a
  product, a release or a withdrawal changes.
- `kat3x_store_catalog_lingue`: the list of languages, with direction and fallback.
- The local node options of the Kat3x skeleton.

There is no log, no scheduled task and no outgoing connection.

## The question box on a page

The problem: a visitor, or an assistant that browses the page for them, has to read a
whole page to find one answer. The solution: put the shortcode
`[kat3x_faccia_kat3x_store_catalog]` on a page. It shows a box with four questions:
search by problem, read one plugin sheet, compare two plugins on facts with sources,
and check WordPress and WooCommerce versions.

Example: a visitor types "product list errors" in the search question and presses Ask.
The box shows the matching plugins, read from the catalog.

- It shows only public catalog data, the same a visitor already sees. Every answer is
  read as a visitor who is not logged in, even when a shop manager asks.
- It works without JavaScript: the box sends the question to your own site. Without
  JavaScript the question travels in the page address (for example
  `?kat3x_faccia_input[query]=...`), so it can show in the browser history and in your
  hosting's access log. A question longer than 8192 bytes is refused with a short message.
- The box script and the address it asks are on your own site. The plugin itself does
  not contact any other site.
- Some browsers can offer the four questions to an assistant as tools. The box does
  this only when the browser offers it; for people it works the same either way.
- An assistant you choose can take what it reads elsewhere. The plugin cannot control
  the assistant, other scripts on the page or what is shown on the screen.
- The box has no limit on how often it can be asked: floods of requests are stopped by
  the store's request protection or by your hosting.
- The box is not covered by the Kat3x help service yet.
- If the box says it is off, one of its files is not the expected one or one of its
  questions is not open to visitors: tell the site owner.

Which browsers and assistants work with the box, by date of the test:

| Browser | Version | Assistant | Way of use | Site | Date | Result |
|---|---|---|---|---|---|---|
| (none yet) | | | | | | not measured |

The page is meant also for assistants that browse and click; using it as tools depends
on the browser and the assistant, and we publish the combinations we tried.

## When something is unavailable

- WooCommerce cannot be read: the last approved description stays, marked as possibly
  out of date; no price and no buy button.
- Payments are down: the catalog keeps working; buying is handled by the checkout.
- A release update fails: the previous coherent release stays on the sheet, the guide
  and the download.

## Technical reference

The catalog answers four public reads, used by people's assistants through the store
gateway: `catalog.search`, `catalog.get`, `catalog.compare` and
`catalog.compatibility` (registered as `kat3x-store-catalog/catalog-*`). Each answer
uses the envelope `s04.catalog/0.1`. Release approval is read from the filter
`kat3x_store_catalog_release_approvata`; catalog events leave through the action
`kat3x_store_catalog_evento` with the common envelope of the store registry 0.2.
Node status and node key stay reserved to shop managers.

Browser face (`fabbrica.json/0.4` addition 3, group `browser_face`, form `kat3x.faccia/0.1`):
the four public reads only, as aliases `kat3x-store-catalog.catalog-search`,
`kat3x-store-catalog.catalog-get`, `kat3x-store-catalog.catalog-compare` and
`kat3x-store-catalog.catalog-compatibility`. One route, `POST rest_url()` plus
`kat3x-faccia/v1/kat3x-store-catalog/run`, body `{"tool", "input"}` of at most 8192 bytes;
every call is `wp_get_ability($name)->execute($input)` with current user 0, restored after.
Answers declare a 60-second cache and add no `Access-Control-Allow-*` header. Script handle
`kat3x-kat3x-store-catalog-faccia`, checked against `browser_face.script_sha256` before it is
queued; page tools only through `document.modelContext` when present, at most 16 per page.
