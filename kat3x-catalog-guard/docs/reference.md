# Catalog Guard 0.5.1 technical reference

This reference documents the public Factory forms in the exact source release.
The schema code blocks below are normative excerpts, not PHP to execute on a workstation.
The distributable rewrites `Kat3x\Scheletro` to `Kat3x\CatalogGuard\Scheletro`.
Use the bundled release classes, not classes from another product. [F03 F10 F12]

## 1. Abilities

### Ability inventory

| Name | Permission | MCP public | Input | Output and limits |
|---|---|---|---|---|
| `kat3x-catalog-guard/stato` | `manage_woocommerce` | `false` | No properties; empty object | `release`, `key_id`, `receipt_contract`, `export_schema`; not marked MCP-public |
| `kat3x-catalog-guard/node-status` | `manage_woocommerce` | `true` | No properties; empty object | `nodo`, `slug`, `release`, `build_digest`, `stato`, `shop_ref`, `id_chiave` |
| `kat3x-catalog-guard/node-key` | `manage_woocommerce` | `true` | No properties; empty object | `forma`, `nodo`, `slug`, `release`, `build_digest`, `algoritmo`, `id_chiave`, `chiave_pubblica`, `generata_il`; no private material |
| `kat3x-catalog-guard/receipt` | `manage_woocommerce` | `true` | Closed `schemaIngresso` below | Fresh read per call; closed signed receipt; CSV up to `1048576` bytes and `10000` parsed data rows; no paths or saved reports |

Abilities are read-only. Their common declared output schema is an object; receipt execution additionally validates its recursive closed domain schema before returning. No catalog mutation is exposed. The status function returns release-card and key metadata. Node status reads identity state; node-key reads the public option and does not load the private option. Missing APIs can prevent registration; a collision with another owner is not silently adopted. Administrative identity changes are page actions, not these abilities. [F10]

### Receipt input

Required: `csv` string, `mapping` object with required `chiave`, `decimal` as `.` or `,`, `whole` boolean and `phase` as `prima` or `dopo`. All objects reject unknown properties. Optional mapping fields accept string or null. A column may not serve two fields; mapped headers must exist. `request` is optional; when supplied it must declare `issued_by=kernel`. String length here is enforced as bytes, including CSV UTF-8 bytes. [F09 F10]

```json
{"csv":"SKU,Regular price,Stock\nSYN-A1,10.00,2\n","mapping":{"chiave":"SKU","prezzo":"Regular price","scorta":"Stock"},"decimal":".","whole":false,"phase":"dopo"}
```

No file is imported. `whole=false` selects comparison scope; `phase=dopo` is a label and does not execute an import. Without request the plugin creates `plugin-locale` request metadata. A structurally valid kernel label is not proof of actual kernel issuance or non-replay. [F10 F12]

### Exact input and request schema definitions

```php
    public static function schemaIngresso(): array
    {
        $mapping=[];
        foreach (Abbinamento::campi() as $field) { $mapping[$field]=['type'=>['string','null']]; }
        return self::oggetto([
            'csv'=>['type'=>'string','maxLength'=>self::RECEIPT_MAX_BYTES],
            'mapping'=>self::oggetto($mapping,['chiave']),
            'decimal'=>['type'=>'string','enum'=>['.',',']], 'whole'=>['type'=>'boolean'],
            'phase'=>['type'=>'string','enum'=>['prima','dopo']], 'request'=>Ricevuta::schemaRichiesta(true)
        ],['csv','mapping','decimal','whole','phase']);
    }

    /** Every object in the signed response has its own closed schema. */
```

```php
    public static function schemaRichiesta(bool $soloKernel = false): array
    {
        return ['type'=>'object','additionalProperties'=>false,
            'required'=>['request_id','nonce','issued_at','issued_by'], 'properties'=>[
                'request_id'=>['type'=>'string','pattern'=>self::NONCE],
                'nonce'=>['type'=>'string','pattern'=>self::NONCE],
                'issued_at'=>['type'=>'string','pattern'=>'^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$'],
                'issued_by'=>['type'=>'string','enum'=>$soloKernel ? ['kernel'] : ['kernel','plugin-locale']]]];
    }

    /** Closed recursive schemas supplied by the domain. Errors never contain input. */
```

The four request strings are `request_id`, `nonce`, `issued_at`, `issued_by`. Identifiers are 32 lowercase hexadecimal characters. Time is a real UTC calendar timestamp in `YYYY-MM-DDTHH:MM:SSZ`. No age or consumption check occurs here. [F12]

## 2. Receipt and signature

### Public fields and closed nested schema

The following is the complete public schema, including every nested field and enum. The helper `oggetto` creates an object with `additionalProperties=false` and required keys defaulting to all properties; `lista` creates an array. The input mapping fields are `chiave`, `nome`, `prezzo`, `scorta`, `stato`, `tipo`, `padre`, `saldo`, `inizio_saldo`, `fine_saldo`. Integers with a minimum are nonnegative. [F10 F12]

```php
    public static function schemaRicevuta(bool $firmata=true): array
    {
        $text=['type'=>'string']; $nullable=['type'=>['string','null']]; $number=['type'=>'integer','minimum'=>0];
        $texts=self::lista($text); $numbers=self::lista($number);
        $omitted=self::oggetto(['omesso'=>['type'=>'boolean','enum'=>[true]],'byte'=>$number,'classe_differenza'=>$text],['omesso','byte']);
        $value=$omitted; $value['type']=['string','null','object'];
        $value['pattern']='^(?:prodotto:[1-9][0-9]*|-?[0-9]+(?:\.[0-9]+)?|[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z|simple|variable|variation|external|grouped|publish|draft|pending|private|future|trash|parent|true|false|omesso)$';
        $observation=self::oggetto(['source'=>$text,'independent_of'=>$texts,'read_at'=>$text,
            'pages_expected'=>$number,'pages_read'=>$number,'records_seen'=>$number,'records_unique'=>$number,
            'duplicates_dropped'=>$number,'http_status'=>$numbers,'errors'=>$texts,'watermark'=>$nullable,'cache_hint'=>$nullable]);
        $plugin=self::oggetto(['slug'=>['type'=>'string','enum'=>['kat3x-catalog-guard']], 'release'=>$text,'build_digest'=>$nullable]);
        $producer=self::oggetto(['node'=>$text,'shop_ref'=>$text,'plugin'=>$plugin,'installation_key_id'=>$text],$firmata ? null : ['shop_ref','plugin','installation_key_id']);
        $platform=self::oggetto(['wordpress'=>$text,'woocommerce'=>$text,
            'importer'=>self::oggetto(['slug'=>$text,'version'=>$text,'zip_sha256'=>$nullable]),
            'translation_plugin'=>self::oggetto(['slug'=>$text,'version'=>$text])],[]);
        $source=self::oggetto(['sha256'=>$text,'bytes'=>$number,'encoding'=>$text,'bom'=>['type'=>'boolean'],
            'delimiter'=>$nullable,'quote'=>$text,'newline'=>$nullable,'rows_total'=>$number,'mapping_digest'=>$text]);
        $scope=self::oggetto(['identity'=>$text,'fields_supported'=>$texts,'fields_excluded'=>$texts,'at_instant'=>$text]);
        $counts=[]; foreach (['expected','observed','matched','differing','missing','unexpected'] as $field) { $counts[$field]=$number; }
        $finding=self::oggetto(['kind'=>['type'=>'string','enum'=>['difference','missing','unexpected','ambiguous_locale','orphan_variation','duplicate_key','type_changed','parent_managed_stock','sale_window','not_authorized','deleted']],
            'entity'=>['type'=>'string','pattern'=>'^prodotto:[1-9][0-9]*$'],
            'field'=>['type'=>'string','enum'=>['sku','name','regular_price','sale_price','stock_quantity','status','type','parent_sku','sale_from','sale_to','attributes']],
            'expected'=>$value,'observed'=>$value,'provenance'=>['type'=>'string','enum'=>['db_crud','permission']],'evidence'=>$numbers]);
        $signature=self::oggetto(['alg'=>['type'=>'string','enum'=>['ed25519']],'key_id'=>$text,'public_key'=>$text,'signed_at'=>$text,'value'=>$text]);
        if (!$firmata) { $signature['type']=['object','null']; }
        return self::oggetto(['contract'=>['type'=>'string','enum'=>['catalog-guard.receipt/0.4']],
            'receipt_id'=>$text,'phase'=>['type'=>'string','enum'=>['prima','dopo']], 'request'=>Ricevuta::schemaRichiesta(),
            'producer'=>$producer,'platform'=>$platform,'source_file'=>$source,'scope'=>$scope,'observations'=>self::lista($observation),
            'result'=>self::oggetto(['counts'=>self::oggetto($counts),'findings'=>self::lista($finding)]),
            'state'=>['type'=>'string','enum'=>['verified','partial','conflict','unknown','stale','denied']],
            'state_reasons'=>$texts,'not_observable'=>$texts,'calculation'=>self::oggetto(['engine_release'=>$text,'ruleset_digest'=>$text]),
            'privacy'=>self::oggetto(['export_schema'=>['type'=>'string','enum'=>['catalog-guard.export/0.1']]]),'signature'=>$signature]);
    }

    /** Internal observations are validated before the public projection. */
```

The observation projection drops internal raw records, dependency lists and comparison objects. It retains source, declared independence, time, pages and records, HTTP statuses, bounded error names, watermark and cache hint. Receipt name values are omission objects with `omesso=true`, `byte` and optional `classe_differenza`. The ability maps entities and key references to `prodotto:<positive integer>` within that receipt. Numeric/status/date values follow the allowlist in `uscitaPorta`; unsupported free text becomes `omesso`. Page-export policy differs: do not treat the two signed projections as identical. [F08 F12 F13]

### Verify step by step using node-key

1. Retain original receipt bytes and the exact CSV referenced by `source_file.sha256`.
2. Discover the installed release and capabilities using authenticated `node-status`; stop version-dependent instructions if it differs from `0.5.1`.
3. Obtain `node-key` through your authorized connector. Check `forma=kat3x.nodo-chiave/0.1`, node and release. This is public material, not a request for private keys.
4. Base64-decode `chiave_pubblica` strictly and require 32 bytes with a canonical base64 round-trip. Derive `ed25519:` plus lowercase SHA-256 of raw public bytes and compare `id_chiave`.
5. Require matching `signature.key_id`, `producer.installation_key_id`, node and public bytes. Strictly decode signature value as 64 bytes. Check `signature.alg=ed25519` and the timestamp shape.
6. Remove only `signature.value`. Keep the other signature metadata in the object.
7. Canonicalize with the exact rules below and verify Ed25519 detached signature over those bytes. Do not sign a hash string or pretty-printed JSON instead.
8. Supply the original CSV as covered content and compare `source_file.sha256` and `source_file.bytes`. A pure signature check does not automatically verify external bytes.
9. Independently resolve trust/admission/revocation of the key and freshness or prior consumption of the request. The embedded public key alone is not an external trust anchor.
10. Inspect state, reasons, scope, excluded fields, compatibility and observations before relying on any finding.

Verify: integrity success means that this declaration matches the selected trusted key and, if supplied, its covered content. It does not establish store truth, freshness or running-code attestation. Retain historical trusted public keys separately; rotation does not maintain a local historical key archive. [F12]

Canonical form sorts ASCII object keys by byte comparison, preserves array order, allows null, booleans, strings and safe integers from -9007199254740991 through 9007199254740991, and rejects floats. Strings use PHP JSON escaping with `JSON_UNESCAPED_SLASHES`; Unicode is escaped, including surrogate pairs as produced by PHP; DEL is `\u007f`. There are no extra spaces. Empty list/object distinctions must be preserved by an independent verifier. Use the release class if available rather than assuming a generic JSON canonicalization standard. [F12]

```php
// Run in the authorized WordPress/plugin environment, not as an HTTP upload.
// $receipt is parsed original JSON; $nodeKey is the actual node-key response.
$public = base64_decode($nodeKey['chiave_pubblica'], true);
$known = [$nodeKey['id_chiave'] => $public];
$result = \Kat3x\CatalogGuard\Scheletro\Firma::verifica(
    $receipt, $known, ['source_file.sha256' => $originalCsv]
);
// Inspect the fixed result code, then independently check request and scope.
```

The local page calls the verifier with the current installation key but no covered-content map. Result codes are `firma_assente`, `non_verificabile`, `firma_non_valida`, `contenuto_cambiato`, `chiave_sconosciuta`, `firma_valida`; see the user-guide troubleshooting table. A valid embedded signer outside the supplied known-key map yields unknown key. [F12 F14]

## 3. Errors

### Error inventory

This inventory includes literal exceptions from product runtime and bundled skeleton, plus literal WP_Error branches. Internal validation errors may be converted to `input_invalid` or `operation_failed` at the public boundary; do not assume every internal name is shown in the page. The static extraction is a LIMITE INFERIORE for dynamic or third-party code, not a global PHP call analysis. [F14]

| Code | Emission source | Response |
|---|---|---|
| `ability_collision` | `scheletro/src/Abilities.php:31` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `ability_invalid` | `scheletro/src/Abilities.php:29` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `ability_registration_failed` | `scheletro/src/Abilities.php:38` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `action_invalid` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:107`, `prodotti/kat3x-catalog-guard/admin/Pagina.php:160` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `admission_code_invalid` | `scheletro/src/Nodo.php:189` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `canonical_invalid` | `scheletro/src/Canonico.php:18`, `scheletro/src/Canonico.php:27`, `scheletro/src/Canonico.php:34` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `database_unavailable` | `prodotti/kat3x-catalog-guard/dominio/LetturaDb.php:17`, `prodotti/kat3x-catalog-guard/dominio/LetturaDb.php:20` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `date_invalid` | `prodotti/kat3x-catalog-guard/dominio/Valori.php:69` | Review input/schema before retry; no input is echoed. |
| `decimal_invalid` | `prodotti/kat3x-catalog-guard/dominio/Valori.php:22` | Review input/schema before retry; no input is echoed. |
| `download_invalid` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:150` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `encoding_invalid` | `prodotti/kat3x-catalog-guard/dominio/Csv.php:19` | Review input/schema before retry; no input is echoed. |
| `encoding_unsupported` | `prodotti/kat3x-catalog-guard/dominio/Csv.php:17` | Review input/schema before retry; no input is echoed. |
| `file_too_large` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:86`, `prodotti/kat3x-catalog-guard/admin/Pagina.php:88`, `prodotti/kat3x-catalog-guard/admin/Temporanei.php:30`, `prodotti/kat3x-catalog-guard/admin/Temporanei.php:44`, `prodotti/kat3x-catalog-guard/dominio/Csv.php:12` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `header_invalid` | `prodotti/kat3x-catalog-guard/dominio/Csv.php:39` | Review input/schema before retry; no input is echoed. |
| `header_missing` | `prodotti/kat3x-catalog-guard/dominio/Csv.php:33` | Review input/schema before retry; no input is echoed. |
| `identity_invalid` | `prodotti/kat3x-catalog-guard/dominio/Confronto.php:16`, `scheletro/src/Piano.php:14` | Review input/schema before retry; no input is echoed. |
| `input_invalid` | `prodotti/kat3x-catalog-guard/dominio/Guard.php:222`, `prodotti/kat3x-catalog-guard/dominio/Guard.php:237`, `scheletro/src/Abilities.php:16`, `scheletro/src/Ricevuta.php:44`, `scheletro/src/Ricevuta.php:47`, `scheletro/src/Ricevuta.php:49`, `scheletro/src/Ricevuta.php:53`, `scheletro/src/Ricevuta.php:56` | Review input/schema before retry; no input is echoed. |
| `key_invalid` | `scheletro/src/Chiavi.php:32`, `scheletro/src/Chiavi.php:48`, `scheletro/src/Chiavi.php:57`, `scheletro/src/Chiavi.php:65`, `scheletro/src/Chiavi.php:70`, `scheletro/src/Chiavi.php:73`, `scheletro/src/Chiavi.php:82`, `scheletro/src/Chiavi.php:84`, `scheletro/src/Chiavi.php:111`, `scheletro/src/Chiavi.php:113`, `scheletro/src/Nodo.php:139`, `scheletro/src/Nodo.php:145` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `load_check_failed` | `prodotti/kat3x-catalog-guard/kat3x-catalog-guard.php:35`, `prodotti/kat3x-catalog-guard/admin/Pagina.php:97` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `manifest_invalid` | `scheletro/src/Fabbrica.php:11`, `scheletro/src/Fabbrica.php:13`, `scheletro/src/Fabbrica.php:92` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `mapping_invalid` | `prodotti/kat3x-catalog-guard/dominio/Abbinamento.php:73`, `prodotti/kat3x-catalog-guard/dominio/Abbinamento.php:75`, `prodotti/kat3x-catalog-guard/dominio/Abbinamento.php:76` | Review input/schema before retry; no input is echoed. |
| `mode_invalid` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:114` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_address_changed` | `scheletro/src/Nodo.php:138` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_address_invalid` | `scheletro/src/Nodo.php:63` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_check_invalid` | `scheletro/src/Nodo.php:56` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_code_invalid` | `scheletro/src/Nodo.php:35`, `scheletro/src/Nodo.php:51` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_form_invalid` | `scheletro/src/Fabbrica.php:78`, `scheletro/src/Fabbrica.php:80` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_invalid` | `scheletro/src/Nodo.php:73`, `scheletro/src/Nodo.php:76`, `scheletro/src/Nodo.php:79`, `scheletro/src/Nodo.php:91` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_missing` | `scheletro/src/Fabbrica.php:69`, `scheletro/src/Fabbrica.php:82` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_network_activation_refused` | `scheletro/src/Nodo.php:87` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_outbound_not_allowed` | `scheletro/src/Fabbrica.php:70` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_permission_denied` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:100` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_random_invalid` | `scheletro/src/Nodo.php:25`, `scheletro/src/Nodo.php:100`, `scheletro/src/Nodo.php:177` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `node_sodium_missing` | `prodotti/kat3x-catalog-guard/kat3x-catalog-guard.php:53`, `prodotti/kat3x-catalog-guard/kat3x-catalog-guard.php:64`, `prodotti/kat3x-catalog-guard/admin/Pagina.php:150`, `scheletro/src/Chiavi.php:34`, `scheletro/src/Chiavi.php:124`, `scheletro/src/Chiavi.php:149`, `scheletro/src/Chiavi.php:158`, `scheletro/src/Nodo.php:132`, `scheletro/src/Nodo.php:196`, `scheletro/src/Nodo.php:225`, `scheletro/src/Nodo.php:226` | The PHP sodium extension is missing: signed receipts and the node are off, comparison of two files still works. Ask the host to enable sodium, then deactivate and activate the plugin. |
| `numeric_range_exceeded` | `prodotti/kat3x-catalog-guard/dominio/Confronto.php:31` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `option_invalid` | `scheletro/src/Chiavi.php:10` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `permission_denied` | `prodotti/kat3x-catalog-guard/dominio/Guard.php:219` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `receipt_invalid` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:157`, `scheletro/src/Ricevuta.php:63`, `scheletro/src/Ricevuta.php:65`, `scheletro/src/Ricevuta.php:70`, `scheletro/src/Ricevuta.php:73`, `scheletro/src/Ricevuta.php:81`, `scheletro/src/Ricevuta.php:83` | Review input/schema before retry; no input is echoed. |
| `receipt_observation_invalid` | `scheletro/src/Ricevuta.php:101` | Review input/schema before retry; no input is echoed. |
| `receipt_value_invalid` | `scheletro/src/Ricevuta.php:89` | Review input/schema before retry; no input is echoed. |
| `request_invalid` | `prodotti/kat3x-catalog-guard/dominio/Guard.php:226`, `scheletro/src/Ricevuta.php:19` | Review input/schema before retry; no input is echoed. |
| `row_limit_exceeded` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:120`, `prodotti/kat3x-catalog-guard/dominio/Confronto.php:58`, `prodotti/kat3x-catalog-guard/dominio/Csv.php:49` | Review input/schema before retry; no input is echoed. |
| `row_width_invalid` | `prodotti/kat3x-catalog-guard/dominio/Csv.php:47` | Review input/schema before retry; no input is echoed. |
| `session_expired` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:145`, `prodotti/kat3x-catalog-guard/admin/Temporanei.php:41` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `shop_ref_invalid` | `scheletro/src/Nodo.php:166` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `signing_invalid` | `scheletro/src/Firma.php:16`, `scheletro/src/Firma.php:19` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `temporary_invalid` | `prodotti/kat3x-catalog-guard/admin/Temporanei.php:39` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `temporary_unavailable` | `prodotti/kat3x-catalog-guard/admin/Temporanei.php:33`, `prodotti/kat3x-catalog-guard/admin/Temporanei.php:43`, `prodotti/kat3x-catalog-guard/dominio/Csv.php:24`, `prodotti/kat3x-catalog-guard/dominio/Esportazione.php:17` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `truncated_payload` | `prodotti/kat3x-catalog-guard/dominio/LetturaRest.php:24`, `prodotti/kat3x-catalog-guard/dominio/LetturaRest.php:29`, `prodotti/kat3x-catalog-guard/dominio/LetturaRest.php:32`, `prodotti/kat3x-catalog-guard/dominio/LetturaRest.php:34`, `prodotti/kat3x-catalog-guard/dominio/LetturaRest.php:38` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `upload_directory_unavailable` | `prodotti/kat3x-catalog-guard/admin/Temporanei.php:19`, `prodotti/kat3x-catalog-guard/admin/Temporanei.php:21`, `prodotti/kat3x-catalog-guard/admin/Temporanei.php:23` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `upload_invalid` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:85` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |
| `woocommerce_unavailable` | `prodotti/kat3x-catalog-guard/admin/Pagina.php:133`, `prodotti/kat3x-catalog-guard/dominio/Guard.php:231` | Review the relevant access, local key or release pair; use the fixed code and synthetic reproduction for support. |

The receipt checks permission before input processing (`permission_denied`). Invalid input/CSV/mapping becomes `input_invalid`; malformed accepted request validation can return `request_invalid`. Missing WooCommerce returns `woocommerce_unavailable`. Node address/key/node runtime failures preserve their allowlisted names; other unexpected failures become `operation_failed`. The page exposes its own fixed known-code list and otherwise `operation_failed`. Source-state errors may appear inside observations instead of as an outer exception. [F14]

## 4. Stored data

### Stored option inventory

| Option | Contents | Autoload | Removal |
|---|---|---|---|
| `kat3x_catalog_guard_installation` | Key ID, public and private material in base64, generated timestamp | Disabled on creation/update | Uninstall; replacement on deliberate identity/key change as applicable |
| `kat3x_catalog_guard_installation_public` | Public key ID, public bytes in base64, generated timestamp | Disabled on creation/update | Uninstall; replacement on deliberate identity/key change as applicable |
| `kat3x_catalog_guard_node` | Node code, address fingerprint secret, normalized-address HMAC, shop_ref and state | Disabled on creation/update | Uninstall; replacement on deliberate identity/key change as applicable |

Transient `kat3x_catalog_guard_<user-id>` stores temporary filenames, mode, step and result for 3600 seconds. Upload payloads live under the WordPress upload base `/kat3x-catalog-guard/`, random 32-hex filenames, mode 0600 requested, with index/access-blocking files. Read refuses symlinks and files older than 3600 seconds. WP-Cron hourly cleanup can be delayed. New loading removes the preceding session files. Deactivation clears the hook and payloads and the current user's transient. Uninstall callback removes the three options; it does not enumerate other user transients or recursively remove the directory. No custom tables are created. Local uninstall does not revoke external admission. [F04 F13]

Node state values include `nuovo`, `shop_ref_configurato`, `chiave_non_valida`, `chiave_da_ammettere` and computed `indirizzo_cambiato`. `shop_ref` permits `locale-non-ammesso` or `negozio:` with 26 Crockford characters. An admission code permits 1–128 characters from ASCII letters, digits, underscore and hyphen. Admission output contains `chiave`, `frase`, `firma`; its phrase is `kat3x.nodo-ammissione/0.1|<node>|<key-id>|<code>`. It sends nothing. [F12]

## 5. Hooks and filters

There is no product-defined public extension hook or filter documented by this release. The plugin registers WordPress lifecycle callbacks and consumes the following core hooks; listing them does not promise a stable customization API. The cleanup action is an internal scheduling identifier. [F04 F10]

| Hook | Use |
|---|---|
| `init` | Load text domain |
| `admin_menu` | Register WooCommerce submenu and contextual help |
| `admin_init` | Permission/nonce-protected page actions |
| `kat3x_catalog_guard_cleanup` | Internal temporary payload cleanup |
| `before_woocommerce_init` | Declare custom order tables compatibility |
| `wp_abilities_api_categories_init` | Register category idempotently |
| `wp_abilities_api_init` | Register product and node abilities |
| `wp_ability_validate_input` | Normalize input errors for owned public abilities |

Support follows the user guide section 17. No external assistant environment, publication or end-to-end customer connector is claimed by this reference.
