# Kat3x Cart Check 0.1.0 · Technical reference

## 1. Abilities

| Name | Permission | Input | Output |
|---|---|---|---|
| `kat3x-cart-check/report-read` | `manage_options` | `{}` or `{"locale": "it_IT" or "en_US"}`; any other field is refused | `cart-check.facts/0.1`: `contract`, `status` (`ok`, `nessuna_prova`), `snapshot`, `sintesi`, `totale`, `elements`, `chiusura` |
| `kat3x-cart-check/trace-read` | `manage_options` | `locale`, `check_id` (`CC-01`..`CC-14`), `snapshot_id`, all optional | `contract`, `status` (`ok`, `nessuna_prova`, `istantanea_cambiata`), `snapshot`, `checkpoints` |
| `kat3x-cart-check/node-status`, `kat3x-cart-check/node-key` | as the shared skeleton | as the shared skeleton | as the shared skeleton |

Neither reading is public (`mcp_public` false). Both read the last kept test and compute nothing: a test is run only from the
dashboard page. Refusals are `WP_Error` with `permission_denied` or `invalid_input`. Title, description and schemas come from
`dominio/abilities.json` (`kat3x.abilities/0.1`) through the builder's `dominio/abilities.generato.php`.

Each element: `id`, `check_id`, `tipo` (`importo`, `conteggio`, `esito`), `valore` (an amount is `{minor, scala, valuta}` with
`minor` a signed integer string; null when not read), `unita`, `esito` (`nessun_problema_visto`, `da_controllare`, `non_visto`,
`non_applicabile`), `gravita` (`nota`, `attenzione`, `bloccante`), `messaggio` (in the language asked), `motivo`, `ricevuta`
(`fonte`, `intervallo`, `filtri`, `conteggio`, `come_rifare`, `limiti`, `motivo`). Each checkpoint: `id`, `ordine`, `prima_id`,
`dopo_id`, `attribuzione` (`prova`, `componente`, `versione`, `regola_id`, `motivo`); `componente`, `versione` and `regola_id`
stay null unless a readable source exposes them, and in this version none does.

## 2. The test

The dashboard form is a POST to the plugin page with the nonce action `kat3x_cart_check_prova`, verified before
`manage_options` and before any field is read. Fields are closed and validated (at most 30 lines, quantity 1 to 100,
country as a two-letter code, rate id as `method:instance`, expected total as a plain decimal). Keeping the summary needs a
second nonce (`kat3x_cart_check_conserva`) and the keep button.

While the shop is read, the filters `query`, `pre_http_request` and `pre_wp_mail` of the plugin block and count every write
query (INSERT, UPDATE, DELETE, REPLACE and DDL), HTTP request and email; they are removed right after. A count above zero
gives CC-14 `da_controllare`, gravity `bloccante`, and no total.

The plugin's own calculation reads `WC_Product` (price in context `edit` and `view`), `WC_Coupon` (counters untouched),
`WC_Tax::find_rates` and `WC_Tax::find_shipping_rates`, the zone matching the test package and the settings of the core
methods `flat_rate` (plain cost and class costs), `free_shipping` and `local_pickup`. It applies the filters
`woocommerce_cart_shipping_packages` and `woocommerce_package_rates` as WooCommerce does and compares before and after.
Callbacks outside WooCommerce on the price, coupon and cart hooks are counted by the file of their code, never named.

The second calculation builds a `WC_Cart` without its constructor (so `WC_Cart_Session::init()` does not run) and calls
`calculate_totals()` with an in-memory `WC_Session` subclass and an unsaved `WC_Customer`; WooCommerce's session, customer and
cart are put back right after.

## 3. Own state

Option `kat3x_cart_check_ultima_prova`, autoload off, at most 32 KiB of JSON, 128 elements and 64 checkpoints; it keeps the
country of the test and no other input. Removed on uninstall.
