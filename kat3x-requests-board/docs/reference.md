# Kat3x Requests Board: technical reference

Reference for integrators. The guides for merchants are en.md, it.md, de.md, fr.md and es.md.

## Functions
`dominio/abilities.json` (`kat3x.abilities/0.1`) is the single source of titles, descriptions, input and output schemas and error codes; `dominio/abilities.generato.php` is written by the builder only. Every answer carries `stato`: `OK` or the upper-case form of a declared error.
- `kat3x-requests-board/requests-search` (anonymous allowed): optional `testo` (1-100 characters), `stato` (one of the nine public states), `pagina`, `per_pagina` (1-50). Returns `richieste` with exactly `id`, `titolo`, `stato_pubblico`, `data_registrazione`, `voti_verificati`, plus `totale`, `pagina`, `copertura`. Only requests with `moderazione` `pubblicata`. Error: `input_invalid`.
- `kat3x-requests-board/requests-get` (anonymous allowed): `id`. Returns the page: summary, `storia` with dates, `ideato_da` (alias only with consent), `ricevute` (only references present in the declared receipts, with their `sha256`), `stato_e_un_impegno` always false. Unpublished, hidden and unknown give the same `NOT_FOUND`. Errors: `input_invalid`, `not_found`.
- `kat3x-requests-board/requests-match` (logged-in account): `bisogno` (10-2000 characters). Returns `candidati_catalogo`, `richieste_simili` (open published requests), `suggerimento` (`NESSUNO`, `USA_PRODOTTO`, `VOTA_O_UNISCI`) and `confronto_catalogo` (`VERIFICATO`, or `NON_VERIFICABILE` when the catalogue picture is absent). Two texts are similar when they share at least two words of four letters or more and at least half of the shorter one. Error: `input_invalid`.
- `kat3x-requests-board/requests-own` (logged-in account): optional `stato`. Returns the requests whose `account_ref` is the calling account, with `moderazione`, `ideato_da` and `diritto_anteprima`. Error: `input_invalid`.
- `kat3x-requests-board/requests-submit` (a private write, operation `requests.submit`, not destructive, idempotent with its key; WordPress permission `manage_options` and the REST nonce for browser calls; not public): off; always `NOT_ENABLED` with `attende` `skeleton-0.3.1`, it writes nothing. Customers get it when the skeleton supports their writes. The closed input refuses status, proposer, partner, price, deadline, attachment and site address fields. Errors: `not_enabled`, `input_invalid`.
- `kat3x-requests-board/answer-prepare` (WordPress permission `manage_woocommerce`, not public): off; always `NOT_ENABLED` with `attende` `remote-transport`. Errors: `not_enabled`, `input_invalid`.

Registration is all or nothing: the skeleton 0.3.0 compares card, definitions and contract (`card_mismatch`, `contract_incomplete`); the product registers its four permission groups and removes them again if one call fails.

## Declared inputs
Four WordPress filters. An absent or malformed value counts as absent.
- `kat3x_requests_board_registro`: requests with `id`, `titolo`, `riassunto`, `stato_pubblico`, `moderazione` (`pubblicata`, `in_attesa`, `nascosta`), `data_registrazione`, `voti_verificati`, `account_ref`, `consenso_attribuzione`, `alias`, `storia`, `ricevute`. Other fields are private and never shown. Absent: an empty board.
- `kat3x_requests_board_catalogo`: products with `product_ref`, `titolo`, `descrizione`. Absent: `NON_VERIFICABILE`.
- `kat3x_requests_board_ricevute`: receipts with `riferimento` and `sha256`.
- `kat3x_requests_board_diritti`: preview right states with `id` and `stato` (`richiesto`, `concesso`, `revocato`, `scaduto`). Absent: `non_verificabile`.

## Not in this release
Writing requests, votes, moderation, state changes, merging, the request for a preview right, the public web page, the export of the signal for the factory and the technical events of the store: none of them is in this plugin. The table `kat3x_requests_board_richieste` is declared for the future registration and removed on uninstall, but never created in 0.1.0; no own options. No outgoing connection.
