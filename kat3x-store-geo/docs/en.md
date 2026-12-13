# Kat3x Store GEO · 0.1.3

A short reading list at `/llms.txt` for AI assistants, built from approved Store Catalog products.

## 1. The problem

An AI assistant that visits your store does not know which pages are worth reading. It may read a draft, an old guide or a product you no longer sell, and repeat it to your customers.

## 2. The solution

The plugin prepares `/llms.txt` from approved Store Catalog products whose WooCommerce pages are public. The list shows their addresses, languages and versions. By default, a person reviews and approves the list before it goes online. Guides are not connected in this release.

**Example**

**Before**
You withdraw the product "Label printer kit". Its page still appears in old lists, and assistants keep pointing customers to it.

**After**
The next preview leaves it out. Once you approve that version, the old address can answer 410 to show that the page was removed. When only the address changed, it can send visitors to the new one.

## 3. Steps

1. Install the release ZIP on a test copy of your store first. You need PHP 8.1, WordPress 6.9 or later and WooCommerce.
2. Activate Store Catalog and then Store GEO on the same site. Turn on pretty permalinks (Settings > Permalinks) so WordPress receives the `/llms.txt` address.
3. As an administrator, open WooCommerce > Index for AI assistants.
4. Check whether store products are connected, then press **Prepare a preview** and review what it adds or removes.
5. Press **Approve and publish**. The approval is recorded before the new version goes online.
6. Open `your-site/llms.txt` to see the approved list. If the site has no approved version yet, GEO returns 404. An index already online stays in place until a new version is published.
7. To go back, press **Go back to this version** next to an older version. The exact text of that version comes back online.

## 4. What is checked before a version goes online

- Each entry is checked again with WordPress: published, not private, not protected by a password, visible in the catalog.
- Each product entry needs approval in Store Catalog.
- Titles cannot add links or headings to the list.
- The text must be valid UTF-8 and contain no forbidden phrase (for example a promise of being cited first).
- If a check fails, or a source does not answer, the version online stays online.

## 5. Settings you can change later

These settings were chosen to start now. They can be confirmed or changed later, each in one place, with a WordPress filter. The admin screen shows the value in force and the filter name.

| Setting | Value now | Filter |
|---|---|---|
| A person approves, never an assistant | yes | `kat3x_store_geo_approvazione_per_assistenti` (only `false` in 0.1) |
| `/llm.txt` sends to `/llms.txt` | 301 | `kat3x_store_geo_alias_llm_txt` (`301` or `nessuno`) |
| `llms-full.txt` | not published | `kat3x_store_geo_llms_full_txt` (only `false` in 0.1) |
| Outdated guides in the list | no | `kat3x_store_geo_guide_stantie_nell_indice` |
| Price lists of other sellers | no | `kat3x_store_geo_prezzi_di_terzi` |
| Answer for a withdrawn page | 410 | `kat3x_store_geo_risposta_url_ritirato` (`410` or `404`) |
| Readers refused | none | `kat3x_store_geo_agenti_bloccati` (list of reader names) |
| Another plugin or file already serves `/llms.txt` | step aside and say so | `kat3x_store_geo_altro_indice` (`farsi_da_parte` or `servire`) |
| Who approves | administrators (`manage_options`) | `kat3x_store_geo_permesso_approvatore` |
| Languages | en, it, de, fr, es; fallback en | `kat3x_store_geo_registro_lingue` |
| Automatic publication after a Catalog event | off by default | `kat3x_store_geo_pubblicazione_automatica_da_eventi` |
| Older versions kept | 10 | `kat3x_store_geo_revisioni_conservate` (2 to 50) |

Example: a developer adds this line to a small site plugin to answer 404 instead of 410:

```php
add_filter('kat3x_store_geo_risposta_url_ritirato', fn() => 404);
```

A value that does not fit the expected form is ignored: the value now stays in force, and the screen says so.

## 6. Languages

The list shows products in the available languages supported by GEO. It omits product entries in unsupported languages. A public request for a registered language without entries can receive the fallback language, which is marked in the answer.

## 7. Limits

- The plugin does not write guides, products, prices or orders, and does not translate.
- It does not create the sitemap, robots.txt, structured data or language links; it checks that they agree with the list. One change: pages protected by a password are left out of the WordPress sitemap, because they are not public.
- It promises nothing about what an assistant will read, cite or recommend.
- It sends nothing to any outside service.
- Store GEO reads approved products when Store Catalog is active. Guides stay outside this release.
- If two people publish at the very same moment, the second publication is refused and must be prepared again.
- A real `llms.txt` file in the site folder is served by the web server before WordPress; in that case the plugin steps aside.

## 8. Remove the plugin

Deactivate and delete it from the Plugins page. Deleting removes every option of the plugin: versions, pointer, receipts and events.

## 9. Technical names (for developers)

Public queries: `kat3x-store-geo/geo-public-index-read` (same content as `/llms.txt`), `kat3x-store-geo/geo-publication-status`; preview for the approver: `kat3x-store-geo/geo-preview`. WP-CLI: `wp kat3x-geo stato|anteprima|approva|ritorna <version> --user=<administrator>`. Events produced: `geo_index_candidate_built`, `geo_index_published`, `geo_index_publish_failed`, `geo_index_rolled_back`, `geo_url_retired`, `geo_publication_approved`. Store GEO receives Store Catalog events through `kat3x_store_catalog_evento`. Sources join through `kat3x_store_geo_fonti`. Events do not publish by default.
