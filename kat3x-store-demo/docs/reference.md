# Kat3x Store Demo: technical reference

Reference for integrators. The guides for merchants are en.md, it.md, de.md, fr.md and es.md.

## Functions
`dominio/abilities.json` (`kat3x.abilities/0.1`) is the single source of titles, descriptions, input and output schemas and error codes; `dominio/abilities.generato.php` is written by the builder only. Every answer carries `stato`: `OK` or the upper-case form of a declared error.
- `kat3x-store-demo/demo-list` (anonymous allowed): optional `lingua` in `it`, `en`, `de`, `fr`, `es`. Returns `demos` (product, release, `zip_sha256`, tasks, languages, `stato` `solo_istantanea` or `non_disponibile`, `istantanea` with `superata`), `scartate` (`demo_ref`, `esito` `NON_PUBBLICABILE`, closed `motivo`) and `copertura`. Error: `input_invalid`.
- `kat3x-store-demo/demo-result-read` (anonymous allowed): `snapshot_ref`. Returns the approved snapshot with its canonical `sha256` and `superata`; an unknown reference returns `istantanea: null` (no snapshot), one that exists but is not published is `NOT_PUBLISHED`. Errors: `input_invalid`, `not_published`, `withheld`.
- `kat3x-store-demo/demo-start-allowed` (WordPress permission `manage_woocommerce`, not public): off until decision D-S10-01; always `NOT_ENABLED` with `decisione_attesa`. Error: `not_enabled`.
Registration is all or nothing: the skeleton 0.3.0 compares card, definitions and contract (`card_mismatch`, `contract_incomplete`); the product registers its two permission groups and removes them again if one call fails.

## Declared inputs
Three WordPress filters, each returning a list; an absent or malformed value is an empty list.
- `kat3x_store_demo_catalogo`: entries with exactly `demo_ref`, `prodotto`, `release`, `zip_sha256`, `compiti`, `oracolo_sha256` (or null), `fixture_sha256`, `lingue`.
- `kat3x_store_demo_manifesti`: release manifests `prodotto`, `release`, `zip_sha256`. A catalogue entry enters only if its `zip_sha256` is the manifest's (`manifesto_assente`, `zip_non_di_release`) and it has an oracle (`oracolo_assente`).
- `kat3x_store_demo_istantanee`: snapshots with exactly `snapshot_ref`, `demo_ref`, `prodotto`, `release`, `zip_sha256`, `approvata`, `pubblicata_il`, `ricevuta_stato`, `conteggi`, `limiti`. Only approved snapshots of a `COERENTE` run are listed or read; one carrying a secret marker, an internal host or a server path is `WITHHELD`.

## Not in this release
The demo runner, quotas and time limits, publishing of snapshots, the receipt adapter and the comparison of procedures, and the technical events of the store: none of them is in this plugin. No outgoing connection.
