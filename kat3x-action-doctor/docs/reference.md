# Action Doctor 0.1.2 technical reference

The installed distributable uses `Kat3x\ActionDoctor\Scheletro`; use the release classes for this product. No public repair operation or public identity-maintenance page is supplied. [F01 F10]

## 1. Abilities

### Ability inventory

| Name | Permission | Input | Output and limit |
|---|---|---|---|
| `kat3x-action-doctor/read-scheduler` | `manage_woocommerce` | Optional da_utc, a_utc, limite | New signed observation of scheduler; email is unsupported, dossier includes every channel. |
| `kat3x-action-doctor/read-cron` | `manage_woocommerce` | Optional da_utc, a_utc, limite | New signed observation of cron; email is unsupported, dossier includes every channel. |
| `kat3x-action-doctor/read-webhooks` | `manage_woocommerce` | Optional da_utc, a_utc, limite | New signed observation of webhooks; email is unsupported, dossier includes every channel. |
| `kat3x-action-doctor/read-email` | `manage_woocommerce` | Optional da_utc, a_utc, limite | New signed observation of email; email is unsupported, dossier includes every channel. |
| `kat3x-action-doctor/read-dossier` | `manage_woocommerce` | Optional da_utc, a_utc, limite | New signed observation of dossier; email is unsupported, dossier includes every channel. |
| `kat3x-action-doctor/node-status` | `manage_woocommerce` | Empty object | Local node, slug, release, build digest, state, shop reference and key ID; no secret. |
| `kat3x-action-doctor/node-key` | `manage_woocommerce` | Empty object | Public Ed25519 material only: forma, nodo, slug, release, build_digest, algoritmo, id_chiave, chiave_pubblica, generata_il. |

All abilities are declared read-only and MCP-public, subject to authenticated connector exposure and the permission callback. The page additionally requires a valid nonce. Domain input is an object with `additionalProperties=false`: `da_utc` and `a_utc` are strings of at most 20 characters, and `limite` is an integer from 1 through 50. Every field is optional. Runtime validation requires real UTC calendar dates, start before end, and at most 604800 seconds. Defaults are the current time minus and plus 86400 seconds and limit 50. No request/challenge, site selector, path, SQL, URL or callback is accepted. Invalid input becomes `richiesta_rifiutata`, without reflection. [F09 F10]

Each of the five reads has its own title and description. Titles, descriptions and the input and output schemas come from the contract `dominio/abilities.json`, registered through the generated `dominio/abilities.generato.php`; node status, node key and the five reads register together or not at all. The output schema describes the signed receipt and the error form (`code`, `message`, `data`); the declared error codes are `permission_denied`, `richiesta_rifiutata`, `nodo_non_configurato` and `observation_unavailable`. [F10 F18]

## 2. Receipt and signature

`action-doctor.receipt/0.4` contains `contract`, `receipt_id`, `phase` (`prima`), `request`, `producer`, `platform` (empty), `source_file` (null), `scope`, `observations`, `result`, `state`, `state_reasons`, `not_observable`, `calculation`, `privacy` and `signature`. `privacy.export_schema` is `action-doctor.export/0.1`. `request` carries request_id, nonce, issued_at and issued_by=plugin-locale; it is not an external freshness challenge. `producer` declares node, shop_ref, plugin slug/release/build_digest and installation_key_id. `scope` holds current site, at_instant and the three normalized parameters. [F12]

Each observation exposes source, independent_of, read_at, pages_expected, pages_read, records_seen, records_unique, duplicates_dropped, http_status, errors, watermark and cache_hint. These declarations do not prove independent transport or atomicity. `result.channels` has fonte, istante_utc, esito, completezza, motivo, conteggio (nullable), troncato, records and limiti. Supported readable sources additionally have record_non_interpretabili. Scheduler/cron add scaduti_osservati; cron adds cron_wp_disabilitato and cron_di_sistema. Webhooks add consegne_mancanti; email adds arrivo_destinatario. [F06 F07 F11]

Records use response-local alias `e0`, `e1`, etc. Scheduler records have stato, worker_bloccato=non_determinabile, istante_utc, scaduto; cron has alias, istante_utc, scaduto. Webhooks have stato (active/paused/disabled), nullable fallimenti, soglia_effettiva and causa_disattivazione (both non_determinabile). Scheduler states are pending, failed, complete, in-progress, canceled. The synthetic test-only email adapter uses stadio and arrivo_destinatario; it is not installed in this release. Unavailable channels retain empty records and non-observable metadata. Raw hook names, arguments, URL, payloads, recipients and source errors never enter these projections. [F06 F07 F13]

`calculation` declares engine_release=0.1.0 and late_after_seconds=300. Webhooks read current state rather than a historical window. Empty and unreadable sources remain different. Outer state vocabulary belongs to the shared framework and is not a promise that every state is reachable in this domain. No compatibility combination is admitted. [F11 F16]

### Verify using node-key

1. Keep the original complete receipt and obtain node-key via an authenticated connector.
2. Strictly base64-decode chiave_pubblica to 32 bytes. Require a canonical base64 round-trip and id_chiave equal to `ed25519:` followed by SHA-256 of the raw public bytes.
3. Match node, key ID, producer.installation_key_id and the signature public key. Strictly decode signature.value to 64 bytes; require alg=ed25519.
4. Remove only signature.value. Keep signature.alg, key_id, public_key and signed_at in the signed object.
5. Canonicalize the remaining object and verify the detached Ed25519 signature over those bytes with the selected trusted public key.
6. Assess key trust/admission/revocation, request freshness and scope separately. Embedded public material alone is not a trust anchor.

Canonical bytes sort ASCII object keys by byte comparison, preserve array order, preserve list/object distinctions, and allow null, booleans, strings and safe integers from -9007199254740991 through 9007199254740991. Floats are refused. Strings use PHP JSON escaping with JSON_UNESCAPED_SLASHES; Unicode is escaped, including surrogate pairs; DEL is escaped. No extra spaces are present. Use the bundled Canonico/Firma implementation rather than substituting another JSON canonicalization. [F12]

The local API `Kat3x\ActionDoctor\Scheletro\Firma::verifica($receipt, [$keyId => $rawPublic])` returns firma_assente, non_verificabile, firma_non_valida, contenuto_cambiato, chiave_sconosciuta or firma_valida. Covered-content maps are supported by the shared verifier, but this domain has no source file. The page does not offer a verification-upload control. Integrity does not prove recipient delivery, cause, freshness, running-code identity or host health. [F12]

## 3. Errors

### Error inventory

The literal-source inventory is a LIMITE INFERIORE for dynamic and third-party errors. It includes shared modules even when a method is not exposed by this product. Internal names are not all user-facing. Domain boundaries return permission_denied, richiesta_rifiutata, nodo_non_configurato or observation_unavailable; source-read exceptions become non-observable channels. [F14]

| Code | Literal emission source | Meaning and recovery |
|---|---|---|
| `ability_collision` | `scheletro/src/Abilities.php:31` | Ability definition, owner collision or registration failure; inspect the matching release and core API without bypassing permission. |
| `ability_invalid` | `scheletro/src/Abilities.php:29` | Ability definition, owner collision or registration failure; inspect the matching release and core API without bypassing permission. |
| `ability_registration_failed` | `scheletro/src/Abilities.php:38` | Ability definition, owner collision or registration failure; inspect the matching release and core API without bypassing permission. |
| `admission_code_invalid` | `scheletro/src/Nodo.php:189` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `canonical_invalid` | `scheletro/src/Canonico.php:18`, `scheletro/src/Canonico.php:27`, `scheletro/src/Canonico.php:34` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `identity_invalid` | `scheletro/src/Piano.php:14` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `input_invalid` | `scheletro/src/Abilities.php:16`, `scheletro/src/Ricevuta.php:44`, `scheletro/src/Ricevuta.php:47`, `scheletro/src/Ricevuta.php:49`, `scheletro/src/Ricevuta.php:53`, `scheletro/src/Ricevuta.php:56` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `key_invalid` | `scheletro/src/Chiavi.php:32`, `scheletro/src/Chiavi.php:48`, `scheletro/src/Chiavi.php:57`, `scheletro/src/Chiavi.php:65`, `scheletro/src/Chiavi.php:70`, `scheletro/src/Chiavi.php:73`, `scheletro/src/Chiavi.php:82`, `scheletro/src/Chiavi.php:84`, `scheletro/src/Chiavi.php:111`, `scheletro/src/Chiavi.php:113`, `scheletro/src/Nodo.php:139`, `scheletro/src/Nodo.php:145` | Local key, signing metadata or option identifier invalid; administrator reviews matching local material, never exports private bytes. |
| `load_check_failed` | `prodotti/kat3x-action-doctor/kat3x-action-doctor.php:34` | Release card or module-loading contract invalid; restore the complete matching release pair. |
| `manifest_invalid` | `scheletro/src/Fabbrica.php:11`, `scheletro/src/Fabbrica.php:13`, `scheletro/src/Fabbrica.php:92` | Release card or module-loading contract invalid; restore the complete matching release pair. |
| `node_address_changed` | `scheletro/src/Nodo.php:138` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `node_address_invalid` | `scheletro/src/Nodo.php:63` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `node_check_invalid` | `scheletro/src/Nodo.php:56` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `node_code_invalid` | `scheletro/src/Nodo.php:35`, `scheletro/src/Nodo.php:51` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `node_form_invalid` | `scheletro/src/Fabbrica.php:78`, `scheletro/src/Fabbrica.php:80` | Release card or module-loading contract invalid; restore the complete matching release pair. |
| `node_invalid` | `scheletro/src/Nodo.php:73`, `scheletro/src/Nodo.php:76`, `scheletro/src/Nodo.php:79`, `scheletro/src/Nodo.php:91` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `node_missing` | `scheletro/src/Fabbrica.php:69`, `scheletro/src/Fabbrica.php:82` | Release card or module-loading contract invalid; restore the complete matching release pair. |
| `node_network_activation_refused` | `scheletro/src/Nodo.php:87` | Network activation unsupported; use the supported single-site installation. |
| `node_outbound_not_allowed` | `scheletro/src/Fabbrica.php:70` | Release card or module-loading contract invalid; restore the complete matching release pair. |
| `node_random_invalid` | `scheletro/src/Nodo.php:25`, `scheletro/src/Nodo.php:100`, `scheletro/src/Nodo.php:177` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `node_sodium_missing` | `scheletro/src/Chiavi.php:34`, `scheletro/src/Chiavi.php:124`, `scheletro/src/Chiavi.php:149`, `scheletro/src/Chiavi.php:158`, `scheletro/src/Nodo.php:132`, `scheletro/src/Nodo.php:196`, `scheletro/src/Nodo.php:225`, `scheletro/src/Nodo.php:226` | The PHP sodium extension is missing: the shared node is off. Ask the host to enable sodium, then deactivate and activate the plugin. |
| `node_unavailable` | `prodotti/kat3x-action-doctor/dominio/Prodotto.php:61` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `nodo_non_configurato` | `prodotti/kat3x-action-doctor/dominio/Prodotto.php:62` | Local identity or key unavailable, including address mismatch; review lifecycle with the administrator. |
| `observation_unavailable` | `prodotti/kat3x-action-doctor/dominio/Prodotto.php:81` | Receipt/signature failed; preserve the fixed code and use a synthetic reproduction for support. |
| `option_invalid` | `scheletro/src/Chiavi.php:10` | Local key, signing metadata or option identifier invalid; administrator reviews matching local material, never exports private bytes. |
| `permission_denied` | `prodotti/kat3x-action-doctor/admin/Pagina.php:14`, `prodotti/kat3x-action-doctor/dominio/Prodotto.php:53` | Capability missing; authenticate an authorized current-site user. |
| `receipt_invalid` | `scheletro/src/Ricevuta.php:63`, `scheletro/src/Ricevuta.php:65`, `scheletro/src/Ricevuta.php:70`, `scheletro/src/Ricevuta.php:73`, `scheletro/src/Ricevuta.php:81`, `scheletro/src/Ricevuta.php:83` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `receipt_observation_invalid` | `scheletro/src/Ricevuta.php:101` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `receipt_value_invalid` | `scheletro/src/Ricevuta.php:89` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `request_invalid` | `scheletro/src/Ricevuta.php:19` | Shared structure/value validation refused; inspect the exact schema and release, without echoing free-form input. |
| `richiesta_rifiutata` | `prodotti/kat3x-action-doctor/kat3x-action-doctor.php:65`, `prodotti/kat3x-action-doctor/admin/Pagina.php:15`, `prodotti/kat3x-action-doctor/dominio/Prodotto.php:27`, `prodotti/kat3x-action-doctor/dominio/Prodotto.php:29`, `prodotti/kat3x-action-doctor/dominio/Prodotto.php:32`, `prodotti/kat3x-action-doctor/dominio/Prodotto.php:55`, `prodotti/kat3x-action-doctor/dominio/Prodotto.php:57` | Nonce, operation or bounded input invalid; reload the page or correct the input schema. |
| `shop_ref_invalid` | `scheletro/src/Nodo.php:166` | Shared node lifecycle validation failed; inspect identity/address/key status with the administrator; this read-only product does not offer that maintenance action. |
| `signing_invalid` | `scheletro/src/Firma.php:16`, `scheletro/src/Firma.php:19` | Local key, signing metadata or option identifier invalid; administrator reviews matching local material, never exports private bytes. |

## 4. Stored data

### Stored option inventory

| Option | Contents | Autoload | Retention and removal |
|---|---|---|---|
| `kat3x_action_doctor_node` | Node code, address-fingerprint secret, normalized-address HMAC, shop_ref and state | Disabled | Until uninstall or deliberate lifecycle replacement |
| `kat3x_action_doctor_installation` | Key ID, public/private material in base64, generated timestamp | Disabled | Until uninstall or deliberate key replacement |
| `kat3x_action_doctor_installation_public` | Public key ID, public material and generated timestamp | Disabled | Until uninstall or deliberate key replacement |

There are no domain report options, transients, files, custom tables or cleanup jobs. Activation provisions identity and key material; reads do not regenerate them. Deactivation alone does not remove these options. The uninstall callback removes the three local options, not saved copies, backups or an external registration. Private material is accessible to database readers and code on the site. Node reads use WordPress option APIs; external persistent cache behavior is not established by the diagnostic tests. [F04 F13]

## 5. Hooks and filters

The product defines no public extension hook or filter. It consumes init (translations), admin_menu (WooCommerce submenu), wp_abilities_api_categories_init (idempotent category), wp_abilities_api_init (registration) and wp_ability_validate_input (fixed input-error projection for owned read abilities). Activation and uninstall callbacks manage local lifecycle options. These core integrations are not a promised public customization API. No scheduled callback is registered. [F01 F10]
