# Kat3x Action Doctor · 0.1.2

Your store does work in the background, and you cannot always see if that work ran.
Action Doctor reads Action Scheduler, WP-Cron and WooCommerce webhooks on your current site.
You start each reading. You receive a signed dossier with source times and limits.
It does not repair or resend anything. No email channel is supported in 0.1. Multisite is unsupported.

## 1. What problem it solves and where it stops

The problem: Your store runs tasks in the background, such as scheduled actions, WP-Cron events and webhooks that send store data to other services. When something seems late or missing, it is hard to see in one place what is waiting, late or paused.

What it does: Action Doctor reads these three sources on your current site. It shows them in one dossier. The dossier says when each source was read and which limits apply. [F01]

What it does not do:

- It does not run actions, call hooks or resend webhooks.
- It does not send mail or call a network service.
- It does not save a report.

All described functions belong to `0.1.2`. There is no time limit and no paid gate. Activation and uninstall manage the local identity options separately. [F01]

## 2. Choose your reading path

Pick the row that matches your role.

| Reader | Sections |
|---|---|
| User | 4–9, 13, 14 |
| Administrator | 2, 3, 12, 15 |
| Technician | `reference.md` |
| Configured assistant | 10 |


## 3. Requirements

You need:

- WordPress `6.9` or later.
- PHP `8.1` or later, with Sodium.
- WooCommerce.
- The `manage_woocommerce` permission on the current single site.
- A local node and a valid installation key. They must already exist.

Without the permission, the reading is refused before any source is read. If a source table is missing, the channel shows `non_osservabile`. The plugin does not create missing tables. Network activation is refused. [F03]

## 4. Install, update and remove

**Before you start**
Use an authorized account on the intended single site. Keep the complete release ZIP. [F03]

1. Upload the complete release ZIP through the WordPress plugin upload page.
2. Activate it on the intended single site.
3. Open **WooCommerce > Action Doctor**.
4. For an update, replace the complete release. Keep a backup of the matching previous release.
5. To remove it, deactivate and delete it through WordPress.

**Verify**
After activation, check that the page opens and that a dossier can be read. Updates keep the identity options. Deactivation alone deletes nothing. Uninstall removes `kat3x_action_doctor_node`, `kat3x_action_doctor_installation` and `kat3x_action_doctor_installation_public`. Saved copies and backups stay. External revocation is a separate step. [F04]

**If something goes wrong**
If access or reading fails, use section 14. An error does not mean that a source is empty. [F14]


## 5. Read your first dossier

**Before you start**
Use an authorized account on the intended single site. Keep the complete release ZIP. [F03]

1. Open **WooCommerce > Action Doctor**.
2. Select **Read local dossier**.
3. In the displayed JSON, read the reading window (`scope`), each source time and `result.channels`.

**Verify**
Expect four channels: `scheduler`, `cron`, `webhooks`, `email`. Email is `non_osservabile`. A source that is available but has no accepted records shows `osservato_vuoto`. That is not a delivery claim. There is no built-in demonstration sample and no fixed record count. Use an isolated test site for synthetic examples. [F05]

**If something goes wrong**
If access or reading fails, use section 14. An error does not mean that a source is empty. [F14]


## 6. Inspect actions and cron

Use this when a scheduled task seems late.

Example (synthetic data on a test site):
- Before: One scheduled action is still `pending`. You cannot tell if it is late or only waiting.
- After: The dossier lists it under `scheduler` with a local alias such as `e0`. It marks it late, because it is older than its read time minus `300` seconds. It names neither the hook nor a cause.

**Before you start**
Use an authorized account on the intended single site. Keep the complete release ZIP. [F03]

1. Select **Read local dossier**.
2. Find `scheduler` and `cron` under `result.channels`.
3. Compare `scaduti_osservati`, `troncato` and `completezza` with the reading window (`scope`).

**Verify**
An event is late when it is older than its read time minus `300` seconds. For the scheduler, lateness applies to `pending`. The default window runs from the current time minus `86400` seconds to the current time plus `86400` seconds. Each source returns at most `50` records. `cron_wp_disabilitato` reflects `DISABLE_WP_CRON`. `cron_di_sistema` stays non-observable. Neither lateness nor that flag proves a stopped worker or a hosting fault. [F06]

**If something goes wrong**
If access or reading fails, use section 14. An error does not mean that a source is empty. [F14]


## 7. Inspect webhooks and email limits

Use this when another service stops receiving updates from your store.

Example (synthetic data on a test site):
- Before: A test webhook stopped sending updates. You do not know its current state.
- After: The dossier shows its state, for example `paused`, and its stored failure count. Completeness stays `parziale`. It does not say why the webhook stopped.

**Before you start**
Use an authorized account on the intended single site. Keep the complete release ZIP. [F03]

1. Select **Read local dossier**.
2. Find `webhooks`. Read the current `stato` and `fallimenti`.
3. Look at the email channel and its evidence limit separately.

**Verify**
Webhook states are `active`, `paused`, `disabled`. The stored failure count does not show the effective threshold. It does not show why a webhook was disabled. Webhook completeness stays `parziale`. Missing deliveries and log history are not rebuilt. Email has no real adapter in this release. Synthetic mailer or provider stages in tests are not supported delivery evidence. [F07]

**If something goes wrong**
If access or reading fails, use section 14. An error does not mean that a source is empty. [F14]


## 8. Keep and compare observations

Use this when you want to compare the same site at two moments.

Example (synthetic data on a test site):
- Before: You read a dossier, then change a setting on the test site. You want to compare the two moments.
- After: You keep two separate files. Each file has its own `receipt_id`, window and source times. The alias `e0` in one file is not the same event as `e0` in the other.

**Before you start**
Use an authorized account on the intended single site. Keep the complete release ZIP. [F03]

1. Copy the complete displayed JSON into a local text file. Do not edit any field.
2. Keep the source times and the reading window with that copy.
3. For a later observation, start a new reading. Keep it as a separate file.

**Verify**
Check that each copy has its own `receipt_id`, window and source times. Aliases such as `e0` belong to one response only. They cannot identify the same event across readings. The page has no report archive and no download control. Section 12 explains how to check the signature. [F08]

**If something goes wrong**
If access or reading fails, use section 14. An error does not mean that a source is empty. [F14]


## 9. Prepare parameters

| Parameter | Required | Example | Rule |
|---|---|---|---|
| `da_utc` | No | `2026-11-08T00:00:00Z` | Start in UTC |
| `a_utc` | No | `2026-11-09T00:00:00Z` | End in UTC, after start |
| `limite` | No | `50` | Integer from `1` to `50` |

The page sends an empty input and uses the defaults. Requests from an assistant accept only these parameters. All are optional. The maximum interval is `604800` seconds. Timestamps need real UTC dates in the displayed format. Nothing else is accepted: no CSV, separator, decimal convention, encoding choice, upload, URL, path, callback or site identifier. The JSON example below is synthetic. [F09]

```json
{"da_utc":"2026-11-08T00:00:00Z","a_utc":"2026-11-09T00:00:00Z","limite":50}
```

## 10. Use your configured assistant

You can ask an AI assistant to read the dossier for you. The assistant reaches your site through a connector that you configure and authenticate. An ability is a named action that the plugin offers to such a connector; all abilities here only read. A large language model (LLM) is the AI model behind the assistant. A payload is the data that a webhook sends.

Your connector needs `manage_woocommerce` and your consent before it passes a reduced receipt to an assistant. The plugin makes no model call. The abilities `read-scheduler`, `read-cron`, `read-webhooks`, `read-email` and `read-dossier` start fresh readings. `node-status` and `node-key` read identity and the public key. Prefix every name with `kat3x-action-doctor/`. Which abilities the assistant sees depends on your configured connector. [F10]

- “Read the current dossier and explain each source’s limits.”
- “Explain why this synthetic `pending` event is marked late without naming a cause.”
- “Compare the receipt signer with `node-key` and distinguish integrity from delivery.”

Reject claims of a successful repair, of delivery to a recipient or of a known hosting cause based only on this receipt. The receipt contains no private key, hook names, webhook URL, payload or recipient. A tool call that succeeds does not make every channel observable. See [Technical reference](reference.md). [F10]

## 11. Read the result

| Channel value | Meaning | Does not mean | Next action |
|---|---|---|---|
| `osservato` | Accepted records read | Delivery | Check the window |
| `osservato_vuoto` | Available source, no accepted records | No historical events | Check window |
| `non_osservabile` | Unsupported or unreadable source | Zero events | Review source availability |
| `parziale` | Truncation, invalid rows or webhook history limit | Complete coverage | Read reason and bounds |
| `completa_nella_finestra` | Accepted rows within the observed bound | Complete history or known cause | Keep the window and time |

`esito` and `completezza` belong to each channel. The outer receipt `state` is a separate overall assessment. Its words include `verified`, `partial`, `conflict`, `unknown`, `stale`, `denied`. This reader does not produce every one of them. Read `state_reasons` and `not_observable`. A signature does not turn a partial observation into a complete one. No compatibility combinations are admitted, so `combo_unknown` remains a limit. [F11]

## 12. Check the signed receipt

**Before you start**
Use an authorized account on the intended single site. Keep the complete release ZIP. [F03]

1. Keep the original complete receipt JSON.
2. Get `kat3x-action-doctor/node-key` through your authenticated connector.
3. Compare the node, the key ID and the decoded public key with the signer.
4. Apply the canonical byte rules and the Ed25519 procedure in [Technical reference](reference.md).
5. Judge freshness, trust and the reading window apart from the signature result.

**Verify**
A valid signature shows integrity against the selected public key. It does not show delivery, cause, freshness, revocation, admission or the identity of the running code. The page has no signature-upload checker. Never give a private key to an assistant. Unknown older keys need trusted public evidence that you kept separately. [F12]

**If something goes wrong**
If access or reading fails, use section 14. An error does not mean that a source is empty. [F14]


## 13. Data and privacy

Diagnostic requests save no report, file or diagnostic log. So there is no report retention period inside this plugin. You control how long you keep any copies you save. Observations export listed states, times, counts and aliases local to one response. Arguments, hook names, webhook URLs, webhook data, recipients and raw errors are left out. Reduced data can still contain node and shop pseudonyms and timing information. [F13]

Local identity uses the three options listed in section 4, with autoload disabled. The private key is in the database. Anyone with database access or code on the site can read it. Protect backups and copies. Reading the node uses WordPress option functions. External persistent object caches and other components are outside the tested diagnostic window. Source logs can have their own retention, but this plugin does not read or rebuild them. Nothing is sent out automatically. What reaches your assistant depends on your connector and your consent. [F13]

## 14. Troubleshoot by symptom

| Symptom or message | Likely cause | Confirm | Remedy and limit |
|---|---|---|---|
| Permission denied. | Missing permission | `manage_woocommerce` | Use an authorized account; do not bypass permission |
| Request refused. | Invalid nonce or parameters | `scope`, UTC, `limite`, nonce | Reload the page or correct the request parameters |
| Local node unavailable. Activate the plugin before reading. | Missing node, changed address or invalid key | `node-status`, `node-key` | Review activation and the site copy with an administrator; no automatic identity reset is offered |
| Observation unavailable. No delivery or cause is established. | Receipt or signing failed | `observation_unavailable`, release, `node-key` | Keep the fixed code and a synthetic reproduction for support; no cause is established |
| Network activation is not supported. Code: node_network_activation_refused | Network activation requested | `node_network_activation_refused` | Use only a supported single-site setup |
| `non_osservabile` | Source absent or unsupported | Source tables and channel | Review availability; email stays unsupported |

[F14]

## 15. Frequently asked questions

### Does it repair or resend?

No. Diagnostic requests only read. [F15]

### Does an email result prove delivery?

No real email adapter is supported in this release. [F15]

### Is an empty channel a complete history?

No. Check availability, the reading window and completeness. [F15]

### Can I choose another site?

No. Site and blog identifiers are refused. [F15]

### Is an assistant required?

No. The local page works without a model. [F15]

### Does a signature establish the cause?

No. It covers the declared observation bytes. [F15]

### Are reports saved?

No. Save your own copy if needed and control how long you keep it. [F15]

### Is the edition time-limited?

No. The described functions have no expiry and no paid gate. [F15]

## 16. Compatibility and known limits

The diagnostic bank observed WordPress `7.1.3`, WooCommerce `11.2.1` and PHP `8.3.36`. Minimum PHP is `8.1`. That minimum is a requirement, not a claim that every PHP version was tested. The bank uses synthetic data for permissions, read-only behavior, privacy, signatures and bounded channels. It does not cover every theme, host, cache or extension combination. [F16]

Not supported: multisite, an external email adapter, background scans and rebuilding log history. A dossier reads sources at different times. It is not one atomic snapshot across sources. The admitted combination list is empty. Labels are translated; result codes stay unchanged. [F16]

## 17. Version and support

This guide documents `0.1.2`. See the changelog in the matching `readme.txt`. For support, use the forum on the plugin’s WordPress.org listing when available; no publication is claimed here. Give the release, the fixed code, the channel and the bounds, with a synthetic reproduction. Do not send private keys, production webhook data or recipient data. [F17]
