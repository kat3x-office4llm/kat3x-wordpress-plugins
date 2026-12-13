# Kat3x Localization Requests: technical reference

Reference for integrators. The guides for merchants are en.md, it.md, de.md, fr.md and es.md.

## Functions
`dominio/abilities.json` (`kat3x.abilities/0.1`) is the single source of titles, descriptions, input and output schemas and error codes; `dominio/abilities.generato.php` is generated from it by the builder. Every answer is the envelope `s13.response/0.1`: `schema`, `capability_version`, `status`, `lang_requested`, `lang_served`, `limits`, `artifact_sha256`, `registry_sha256`, `observed_at`, `data`, `reason_code`.
- `kat3x-localization-requests/languages-list` (public read): optional `tipo` (`interfaccia`, `documento`) lists only the languages qualified for that type. Status `OK`, `EMPTY` (no registry: `registro_assente`), `NON_VERIFICABILE` (malformed registry).
- `kat3x-localization-requests/localization-find` (public read, public material only): `tipo`, `locale` (BCP 47), and `product_id` with `release` for an interface or `document_id` for a guide. `OK` with `artifact_sha256` and `consegna` (`S03` or `S08`); `EMPTY` with the fallback in `lang_served` and `lingua_non_disponibile`; `NOT_FOUND` for an unknown or non-public item (same answer); `VALIDATION_FAILED` with `locale_non_supportata` for a language outside the registry.
- `kat3x-localization-requests/localization-request-prepare` (signed-in customer with the right of S08): same key, optional `chiave_idempotenza`. `OK` with `esiste_gia`, `stato`, `richiede_revisione_umana`, `classe_di_costo` (always null, DF-S13-02) and `richiesta_abilitata` false; `NEGATO` without the right; `NOT_FOUND` for an unknown item.
- `kat3x-localization-requests/localization-request` (write, not enabled, shop administrators with `manage_options` only): always `NOT_ENABLED` with `df_s13_01_non_decisa`; nothing is recorded or sent.
- `kat3x-localization-requests/localization-own` (signed-in customer, own requests only): optional `request_ref`. `OK` or `EMPTY` with the list; `NOT_FOUND` for a reference that is not the caller's.

An invalid input is refused by WordPress with the closed code `validation_failed`, without echoing the fields.

## Inputs of the other store parts (WordPress filters)
- `kat3x_localization_requests_registro`: the JSON text of the language registry `kat3x.registro-lingue/0.1` (`revisione`, `glossary_revision`, `policy_revision`, `voci` with `language_id`, `bcp47`, `wp_locale`, `variante`, `direzione`, `ripiego`, `plural_forms`, `stato_qualifica`). `registry_sha256` is the sha256 of those bytes. A package that does not hold is refused as a whole.
- `kat3x_localization_requests_catalogo`: `{prodotti: {id: {releases: []}}, documenti: {id: {visibilita, source_sha256, critico}}}` from S04 and S03.
- `kat3x_localization_requests_archivio`: list of artifacts with key, `stato`, `visibilita` (`pubblico` or `tenant:<ref>`), `artifact_sha256`, `consegna`, `source_sha256`, `glossary_revision`.
- `kat3x_localization_requests_diritto` (`false`, user, `prodotto` or `documento`, id) and `kat3x_localization_requests_tenant` (`null`, user) from S08.
- `kat3x_localization_requests_richieste`: list of request states with `request_ref`, `richiedente` (user id) and key.

The plugin offers the public, qualified and current variants to S02 on the filter `kat3x_localization_requests_varianti_pubbliche`.

## Not in this release
Sending a request (DF-S13-01), its request table (declared, never created), the events towards the store statistics, the pipeline of the Factory that generates, checks and qualifies translations.
