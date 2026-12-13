# Kat3x Security Status Adapter: technical reference

Reference for integrators. The guides for site owners are en.md, it.md, de.md, fr.md and es.md.

## Functions
`dominio/abilities.json` (`kat3x.abilities/0.1`) is the single source of titles, descriptions, input and output schemas and error codes; `dominio/abilities.generato.php` is generated from it by the builder. All three reads are private (`mcp_public` false) and need the site administrator (`manage_options`, the `solo_amministratore` permission of the generator); a shop manager, a customer or a visitor is refused by WordPress with `ability_invalid_permissions`.
- `kat3x-security-status-adapter/security-health`: empty input. Output `stato` (`protetto`, `attenzione`, `NON_VERIFICABILE`, `STALE`, `NON_DISPONIBILE`, `INPUT_INVALID`), `fornitore_stato` (`attivo`, `inattivo`, `non_aggiornato`, `assente`), `protezione_login` and `mfa_amministratori` (`attiva`, `assente`, `UNKNOWN`), `observed_at`, `coverage` (`completa`, `parziale`, `nessuna`); `codice_errore` `source_unavailable` only with `NON_DISPONIBILE`.
- `kat3x-security-status-adapter/alerts-summary`: input `finestra` (`24h`, `7d`, `30d`; default `7d`). Output `stato` (`OK` or one of the states above), `finestra`, `totale_avvisi`, `per_categoria` (`login_bloccato`, `richiesta_bloccata`, `file_modificato`, `malware_segnalato`, `aggiornamento_mancante`, `altro`), `per_gravita` (`bassa`, `media`, `alta`, `critica`), `incidenti_aperti` (always null in 0.1.0), `observed_at`, `coverage`.
- `kat3x-security-status-adapter/recommendations`: empty input. Output `stato`, `raccomandazioni[{codice, gravita, azione_umana_richiesta (always true), capability_attuativa (always null), guida_ref}]` with `codice` in `mfa_assente_amministratore` (alta), `protezione_login_assente` (alta), `fornitore_non_aggiornato` (alta), `registrazione_aperta` (media, from the WordPress option `users_can_register`), `amministratori_in_eccesso` (media, administrators above the profile threshold).

An invalid input is refused by WordPress with the closed code `input_invalid`, without echoing the fields.

## Inputs (WordPress filters)
- `kat3x_security_status_adapter_sorgente`: `{fornitore_stato, protezione_login, mfa_amministratori, observed_at (UTC instant), avvisi[{categoria, gravita, at}]}`. Every other key is dropped; a category outside the list counts as `altro`; a malformed alert is not counted and makes `coverage` partial. Absent (null): `NON_VERIFICABILE`. Thrown, not an array or malformed: `NON_DISPONIBILE` with `source_unavailable`, without the original message.
- `kat3x_security_status_adapter_profilo`: `{finestra_stale_s (60..2592000), soglia_amministratori (1..100)}`. Absent: `NON_VERIFICABILE` with partial coverage; no value is invented.
- `kat3x_security_status_adapter_guide`: `{code: reference}` of the guides; only known codes and plain references pass.

## Not in this release
The incident register, the escalation job and its notifications, the events `security_provider_unavailable`, `security_incident_opened`, `security_incident_escalated`, `security_incident_acknowledged`, and the use of the inputs `authorization_denied` and `request_moderated`. No security setting is ever written; the denied names of the contract are never registered.
