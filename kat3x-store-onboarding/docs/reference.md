# Kat3x Store Onboarding: technical reference

Reference for integrators. The guides for merchants are en.md, it.md, de.md, fr.md and es.md.

## Functions
`dominio/abilities.json` (`kat3x.abilities/0.1`) is the single source of titles, descriptions, input and output schemas and error codes; `dominio/abilities.generato.php` is generated from it by the builder.
- `kat3x-store-onboarding/instructions` (public read): input `destinazione` (`store_edge`, `sito_cliente`), `lingua` (`it`, `en`, `de`, `fr`, `es`), optional `client_ref`. Output: revision `S05-I-R1`, steps with `id`, `tipo`, `testo`, `fonte`, known chat apps with `stato_prova`, static guide reference, warnings.
- `kat3x-store-onboarding/connection-check` (public read): empty input. Output `stato` `OK` or `NON_DISPONIBILE`, always with `canale` `edge_store` and `stato_sito_cliente` `NON_OSSERVABILE_DALLO_STORE`.
- `kat3x-store-onboarding/first-task` (signed-in customer): `operazione` `piano` or `verifica_ricevuta`, `prodotto_ref` `P01` (Guard 0.4.1). The check needs `consenso_invio_ricevuta` true (else `NEGATO`) and a Guard receipt `catalog-guard.receipt/0.4` of at most 65536 bytes. Outcomes: `VERIFICATA_INTEGRITA`, `NON_VERIFICABILE`, `RIFIUTATA`, `NEGATO`, `INPUT_INVALID`.

An invalid input is refused by WordPress with the closed code `input_invalid`, without echoing the fields.

## Inputs of the other store parts (WordPress filters)
- `kat3x_store_onboarding_sessione`: `{classe_sessione, registry_revision, capability_visibili[{nome, versione}]}` from the store front door (S01). Absent or malformed: `NON_DISPONIBILE`.
- `kat3x_store_onboarding_client`: list of `{client_ref, stato_prova, versione_provata, evidence_ref}`. An entry `PROVATA` without version and evidence is dropped. No configuration link is produced.
- `kat3x_store_onboarding_guida_statica`: `{revisione, ref}` of the static guide (S03). Only identifiers pass.

## Receipt check
Signature with the shared `Firma::verifica` (Ed25519). No node key is admitted while the trust model is open, so `origine_attestata` is always false and an intact signature is reported as `valida`. A release other than 0.4.1 gives `NON_VERIFICABILE` with `release_non_corrispondente`. Nothing of the receipt is kept or returned as free text.

## Not in this release
Events `install_attempt` and `first_task_ok` towards the store statistics, the idempotency memory they need, configuration links per chat app, the comparison of the static guide step by step.
