# Kat3x View Statistics: technical reference

Reference for integrators. The guides for merchants are en.md, it.md, de.md, fr.md and es.md.

## Functions
`dominio/abilities.json` (`kat3x.abilities/0.1`) is the single source of titles, descriptions, input and output schemas and error codes; `dominio/abilities.generato.php` is generated from it by the builder. All three are private reads for `manage_woocommerce` (which role should see them is still open), never listed for visitors.
- `kat3x-view-statistics/summary` (`statistics.summary` 0.1.0): input `finestra` `{inizio, fine}` as UTC instants with `Z`, optional `dimensioni` (subset of `periodo`, `prodotto`, `release`, `canale`, `lingua`), `metriche` (closed list of 14) and `request_ref`. Output: the common envelope with `metriche[{nome, valore, stato_misura, motivo, definizione_ref}]`.
- `kat3x-view-statistics/guide-funnel` (`statistics.guide_funnel` 0.1.0): `finestra`, optional `guida_ref`, `lingua`. Output `righe[{guida_ref, lingua, passi}]` with the steps `guide_view`, `product_view`, `download_completed`.
- `kat3x-view-statistics/product-funnel` (`statistics.product_funnel` 0.1.0): `finestra`, optional `product_ref`, `release`. Output `righe[{product_ref, release, passi}]` with `product_view`, `checkout_started`, `payment_settled`, `refund`, `renewal_settled`; counts only, no amounts.

Common envelope: `request_ref, capability, version, stato, codice, finestra, ambiente, aggregato_al, aggregato_digest, copertura{stato, giorni_osservati, sorgenti_mancanti}, cams_chkcd: OFF, receipt_ref: null`.
`stato`: `OK`, `INPUT_INVALID` (`FINESTRA_AMBIGUA`, `FINESTRA_INVALIDA`, `DIMENSIONE_NON_AMMESSA`, `METRICA_NON_AMMESSA`, `FILTRO_NON_AMMESSO`, `INGRESSO_NON_CONFORME`), `NEGATO` (`CAMS_CHKCD_OFF`, totals only), `NON_DISPONIBILE` (`INGRESSO_ASSENTE`), `NON_VERIFICABILE` (`ISTANTANEA_INVALIDA`, `AMBIENTE_DIVERSO`, `ISTANTANEA_VECCHIA`). An input that does not fit the schema is refused by WordPress with the closed code `input_invalid`, without echoing the fields.

## Declared input (WordPress filter)
`kat3x_view_statistics_istantanea` receives `null`, the checked window and the site environment (`produzione` when `wp_get_environment_type()` is `production`, otherwise `prova`) and returns a snapshot `kat3x.view-statistics.istantanea/0.1`: `{schema, finestra, ambiente, aggregato_al, sorgenti{provider_sessioni, pagine, s05_installazioni, s05_primi_compiti, s08, s09: {collegata, giorni_osservati}}, metriche{14 counts}, guide[{guida_ref, lingua, guide_view, product_view, download_completed}], prodotti[{product_ref, release, product_view, checkout_started, payment_settled, refund, renewal_settled}]}`.
Rules: a source that is not connected gives `null` with `NON_DISPONIBILE` and `fonte_non_collegata`; fewer days than the window give partial coverage and are not extrapolated; a snapshot of another window or environment, malformed, or with `aggregato_al` before the end of the window is not used. Unknown fields are dropped. `aggregato_digest` is the sha256 of the canonical form of the normalised snapshot, the same for the three reads and the admin page.

## Not in this release
Event intake and deduplication, the adapter of the statistics component, sessions and channel attribution, the aggregation job, the split by dimension, the share of consent. They wait for the event transport contract and the choice of the statistics component.
