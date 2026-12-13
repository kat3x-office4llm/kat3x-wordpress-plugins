# Kat3x SEO Coherence 0.1.3 · Technical reference

## 1. Abilities

| Name | Permission | Input | Output | Errors |
|---|---|---|---|---|
| `kat3x-seo-coherence/report-read` | `manage_options` | none (`{}`; any field is refused) | `kat3x-seo-coherence.report/0.1`: `contract`, `letto_il` (UTC or null), `modo` (`a` or null), `pagina` (or null), `esiti` (7 items), `limiti`, `chiusura` | `permission_denied`, `invalid_input` (as `WP_Error`) |
| `kat3x-seo-coherence/sources-read` | `manage_options` | none | `kat3x-seo-coherence.sources/0.1`: `contract`, `ultima_lettura` (or null), `modi_di_lettura`, `robots_txt` (`file`, `virtuale` or `sottocartella`), `llms_txt`, `store_geo` | `permission_denied`, `invalid_input` |
| `kat3x-seo-coherence/node-status`, `kat3x-seo-coherence/node-key` | `manage_options` | as the shared skeleton | as the shared skeleton | as the shared skeleton |

Neither reading is public (`mcp_public` false). Title, description and the two schemas come from `dominio/abilities.json` (`kat3x.abilities/0.1`), through the generated `dominio/abilities.generato.php`. Their agreement with the card is checked at build time by the product lint (LP-01..LP-09); in this version the shared skeleton does not compare card, definitions and contract when WordPress registers the readings.

Each item of `esiti`: `id` (`LS-16`, `LS-18`, `LS-01`, `LS-02`, `LS-04`, `LS-05`, `LS-08`), `esito` (`ok`, `problema`, `non_visto`, `non_applicabile`: since 0.1.1 a check with nothing to check is not shown as `ok`), `stato` (`visto`, `non_visto`, `non_applicabile`), `gravita` (`errore`, `avviso`, `nota`, `nessuna`), `conteggio`, `frase` (in the site language), `non_vede`, and when it applies `fonte`, `fonte` (for LS-16 also `sottocartella`), `motivo` (`nessuna_lettura`, `pagina_troppo_grande`, `riassunto_oltre_il_tetto`, `sito_in_sottocartella`, `faq_illeggibile`), `valori` (at most 5 main addresses, 200 characters each), `tipi`.

## 2. Reading A (capture in the same request)

A front-end request is read only when all of these hold, in this order: `_wpnonce` verifies for the action `kat3x_seo_coherence_leggi`; the parameter `kat3x_seo_coherence_leggi` is present; the current user has `manage_options`. Then, at `template_redirect` (lowest priority), the toolbar is turned off for that request and the plugin enables the standard WordPress 6.9 template output buffer. It reads the finalized response without editing it and stores a summary. Responses above 2 MiB receive the existing size-limit result.

The address field of the screen (since 0.1.1) is a GET form with its own nonce (action and field `kat3x_seo_coherence_indirizzo`, nonce field `kat3x_seo_coherence_nonce`), checked before `manage_options`. An address is accepted only with scheme `http` or `https` and the same host and port as `home_url()`; an accepted address becomes the reading link above. The plugin does not connect to the internet.

Rules of the analysis (since 0.1.1): an item of `mainEntity` or an `acceptedAnswer` given only by `@id` is resolved with the node of the same block that has that `@id`; an item that cannot be read is counted and LS-08 is `non_visto` (`faq_illeggibile`). Before comparing, the page text and the JSON-LD are folded the same way: typographic apostrophes and primes, quotation marks, dashes and minus (a run of dashes is one), ellipsis, special spaces, the multiplication sign and the trade mark sign become the plain characters. Distinct main addresses are counted with the same comparison as LS-02 (scheme and host without case, final slash ignored). `Disallow: /*` counts as `Disallow: /`. When the path of `home_url()` is not `/`, LS-16 is `non_visto` (`sito_in_sottocartella`) and neither the virtual text nor a file in the site folder is read. Since 0.1.2, the message explains that the plugin does not connect to the internet. For a successful LS-08 check, the message gives the number of questions read and found in the page text. The `conteggio` field still reports the number of problems.

## 3. Error codes

| Code | When | What to do |
|---|---|---|
| `permission_denied` | the user lacks `manage_options` | use an administrator account |
| `invalid_input` | a reading received an input | call it with no input |
| `operation_unavailable` | an unknown ability name reached the product | none: it is not registered by this plugin |

## 4. Stored data

| Name | Kind | Autoload | Content | Removal |
|---|---|---|---|---|
| `kat3x_seo_coherence_lettura` | option | no | `contract` `kat3x-seo-coherence.lettura/0.1.1` (a summary of 0.1.0 is ignored), `letto_il`, `modo`, `pagina`, `riassunto` (counts, types, at most 5 addresses) or null, `motivo`; at most 16 KB of JSON | on uninstall |

The node options of the shared skeleton are created on activation and removed on uninstall. No table, transient or scheduled event is created.

## 5. Hooks and filters

The plugin adds no public hook or filter of its own. It reads the core filter `robots_txt` to rebuild the virtual robots.txt when there is no file and the site is at the root of its domain, and the ability `kat3x-store-geo/geo-publication-status` when that ability is registered.
