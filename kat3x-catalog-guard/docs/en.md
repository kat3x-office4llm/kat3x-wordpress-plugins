# Kat3x Catalog Guard · 0.5.1

You receive product lists, and you need to know where they differ from each other or from your store.
Catalog Guard compares two product lists, or one list with the current WooCommerce catalog.
It shows differences, duplicate keys and values that cannot be read without doubt.
This release reads catalog data. It does not change products.
Keep the original files with your report, so you can check later what it covered. [F01]

## 1. What problem it solves and where it stops

The problem: You receive product lists from suppliers, exports or imports, and prices, stock or SKU codes can differ between two lists or between a list and your store. Checking row by row by hand is slow, and a single wrong row can go unnoticed.

What it does: Catalog Guard compares two comma-separated values (CSV) files. It can also compare one file with what the store shows now. A stock keeping unit (SKU) is the key that matches the rows. You confirm the columns and the decimal conventions. Then you read the differences and the totals reconciliation. [F01]

What it does not do:

- It does not import, repair, delete or update products.
- It does not read orders or customer data.
- It does not call external services.
- A report describes only what it covered. It does not prove that a whole store or an importer is correct.

Everything in this guide belongs to release `0.5.1`. No future edition is presented as available. The store comparison uses two reading layers over the same database. A mistake in that database is shared by both layers, so their agreement cannot prove what is true in the store. A signature protects the integrity of the node's declaration, as far as you trust its key. A compromised site can sign false data. [F01]

## 2. Choose your reading path

| You want to | Read |
|---|---|
| Compare and investigate | Sections 4–9, 13, 14 |
| Administer the installation | Sections 2, 3, 12, 15 |
| Integrate or verify bytes | [Technical reference](reference.md) |
| Use a configured assistant | Section 10 |

Start with the built-in demonstration when you first use a new installation. When you review a report from another person, start with the identity of the source files, the matched fields and the observation state. A matching total does not mean that each product matches. A report without exceptions can still leave out fields that were not matched. [F02]

## 3. Requirements

You need:

- WordPress `6.9` or later.
- PHP `8.1` or later.
- Active WooCommerce.

The release card lists WordPress `7.1.3` and WooCommerce `11.2.1` as tested. PHP sodium supports keys and signatures. Windows-1252 conversion needs `iconv`. Unicode normalization classification needs `intl`. Without `intl`, the original differences remain and a fallback note can appear. [F03]

The page and the four assistant tools need `manage_woocommerce`. Node settings also need `manage_options`. Without the reading permission, the page is refused. Without the administrative permission, the identity controls are hidden. Network activation is refused: activate the plugin per site. You do not need an AI model for the page. Optional assistance needs your configured connector, authentication and consent. [F03]

## 4. Install, update and remove

### Install the complete release

**Before you start**
Read the requirements and permissions in section 3. Keep the complete release and the original evidence you need. [F03] [F04]

1. Open the WordPress plugin upload screen.
2. Upload `kat3x-catalog-guard-0.5.1.zip`.
3. Activate it for the individual site.
4. Open **Kat3x Catalog Guard** under WooCommerce.
5. Check that the file loading controls appear.

**Verify**
Find **Use the demonstration sample** and the two comparison modes. Activation creates node and key material, or reuses it. Use the distributable ZIP, not the bank or test ZIP. If the page is refused, check the permissions. If network activation is refused, activate on an individual site. [F04]

**If something goes wrong**
Check the symptom, evidence and remedy in section 14 before you repeat the operation. Keep the original files so you can compare the result. [F14]

### Update with a matching pair

**Before you start**
Read the requirements and permissions in section 3. Keep the complete release and the original evidence you need. [F03] [F04]

1. Keep your previous complete release and your maintenance backup.
2. Install the complete matching replacement release.
3. Activate it and run section 5.

**Verify**
Compare the demonstration counts and totals with section 5. Code and configuration must belong together. A loading-check error is an installation problem. It is not a reason to edit the CSV. Existing valid node material is reused. Activation can restore the public copy from valid saved key material. It does not recover an invalid private key. To go back, you need the previous matching pair. [F04]

**If something goes wrong**
Check the symptom, evidence and remedy in section 14 before you repeat the operation. Keep the original files so you can compare the result. [F14]

### Deactivate and uninstall

**Before you start**
Read the requirements and permissions in section 3. Keep the complete release and the original evidence you need. [F03] [F04]

1. Download the evidence you need before you deactivate.
2. Deactivate the plugin through WordPress.
3. Delete the plugin through WordPress when you want to uninstall it.

**Verify**
Deactivation clears the scheduled cleanup hook. It removes temporary upload data and deletes the current user's comparison transient. Uninstall removes `kat3x_catalog_guard_node`, `kat3x_catalog_guard_installation` and `kat3x_catalog_guard_installation_public`. It does not go through other users' transients. It does not remove the protected upload folder and its content. Local removal does not revoke any external registration. [F04]

**If something goes wrong**
Check the symptom, evidence and remedy in section 14 before you repeat the operation. Keep the original files so you can compare the result. [F14]

## 5. Run the demonstration

**Before you start**
Read the requirements and permissions in section 3. Keep the complete release and the original evidence you need. [F03] [F04]

1. Open the Guard page.
2. Select **Use the demonstration sample**.
3. Review **2. Match columns**.
4. Keep the proposed mappings, with dot decimals for A and comma decimals for B.
5. Select **Compare**.
6. Review **Exceptions** and **Totals reconciliation**.
7. Download the exception CSV and the unsigned local report.

**Verify**
Expect `15` exceptions: `9` different values, `2` only in A, `1` only in B, `1` duplicate key, `1` ambiguous reading and `1` unreadable value. Keys are `20` in A, `19` in B and `17` uniquely matched. Stock totals are `1672` and `1613`, difference `59`. Value totals are `1288400` and `1214990` cents, difference `73410`. The oracle checks each exception, not only the count. [F05]

The demonstration tests file comparison. It does not test an importer or store coverage. Without `intl`, the Unicode name classification can differ. The original difference stays, and the report shows `normalizzazione_non_disponibile`. Read row values and classification together. If the demonstration fails, repeat it in a fresh session and check the installation before you look at your own data. [F05]

**If something goes wrong**
Check the symptom, evidence and remedy in section 14 before you repeat the operation. Keep the original files so you can compare the result. [F14]

## 6. Compare two lists

Use this when you have two lists and want to see where they differ. The result compares the matched fields in A and B. Totals use A minus B. A difference does not tell you which side to edit. [F06]

Example (synthetic data):
- Before: List A says `SYN-A1` costs `10.00` and `SYN-A2` has `5` in stock. List B says `12.00` and `4`. You do not know which rows differ.
- After: The report shows a price difference for `SYN-A1` and a stock difference for `SYN-A2`, each with its original row reference.

**Before you start**
Prepare stable SKU keys and unique headers. Only the key is required. To compare an optional field, match it on both sides. Totals that need an unmatched field are not calculable. Each CSV allows `5242880` bytes. The two files together allow `10000` data rows. Keep the originals apart from the exports. [F06]

Use this synthetic A. In B, change the `SYN-A1` price to `12.00` and the `SYN-A2` stock to `4`.

```csv
SKU,Name,Regular price,Stock
SYN-A1,SYN-item-A,10.00,2
SYN-A2,SYN-item-B,8.00,5
```

1. Choose **Compare two files**.
2. Select A under **File A (CSV, up to 5 MB)**.
3. Select B under **File B (required for two files)**.
4. Select **Load files**.
5. Review **2. Match columns** and **Alternatives:**.
6. Select the key and each optional field on both sides.
7. Confirm **Price decimal convention** for each file.
8. Select **Compare**.
9. Read the exceptions, the excluded fields and the reconciliation.
10. Download the exception CSV and the local report.

**Verify**
Find the price difference for `SYN-A1` and the stock difference for `SYN-A2`. Confirm the fields and the original row references. Check the categories that explain the total difference. A reconciled total can still contain differences in single rows. Zero exceptions can appear together with unmatched fields. [F06]

**If something goes wrong**
Use **Change column mapping** to correct a proposal. Even an exact alias is only a proposal about a header. It does not confirm what the column means for your business. Use **Not matched** for an optional field you cannot identify. Do not match one column to several fields. Check decimals and encoding before you edit values. After the session expires, load the originals again. [F06]

## 7. Compare a list with the store

Use this before or after an import that you run with your own tool. The import phase only labels the receipt. It does not run an import or rebuild the previous catalog. [F07]

Example (synthetic data):
- Before: You imported a synthetic list with `SYN-A1` at `10.00`. You are not sure that the store now shows the same price.
- After: The report shows the state of the reading first. If the store shows another price for `SYN-A1`, the report lists it as a finding, together with the fields that were not compared.

**Before you start**
Decide if A describes a selection or the entire catalog. The whole-catalog choice decides if the receipt reports unexpected products. Products without SKU are counted apart. Variation names are excluded, because WooCommerce builds them from parents and attributes. The two readers, the internal REST reader and the database reader, are local and share the same database. If the second reader is missing, coverage is partial. [F07]

1. Select A under **File A (CSV, up to 5 MB)**.
2. Choose **Compare with the store (read only)**.
3. Select **Load files**.
4. Confirm the key and the supported columns.
5. Review **Price decimal convention**; store mode starts from the store setting.
6. Choose **Before import** or **After import** under **Import phase**.
7. Enable **The file describes the entire catalog (report unexpected products)** only when this is true.
8. Select **Compare**.
9. Read the state, reasons, coverage and exclusions before the findings.
10. Download the local report and the offered signed receipt.

**Verify**
Confirm the phase, the source digest, the mapping and the coverage. Read **Products without SKU (not compared):**, the page coverage and **Fields not compared:**. For a synthetic SKU in doubt, check the current WooCommerce values as a separate observation at a later moment. Changes between the two observations can explain a new difference. [F07]

**If something goes wrong**
Investigate `conflict` or `stale` before you run the comparison again. With `conflict`, `stale`, `unknown` and `denied`, comparison findings are cleared and totals become not calculable. Empty rows in those states do not approve the catalog. For `partial`, read the reasons. Stock managed by a parent carries its parent as origin. Attributes and unsupported custom fields are outside this comparison. [F07]

## 8. Keep and investigate evidence

Use this when you need to keep proof of a result or study it row by row. Use the exception CSV to study rows. Use the local JSON for the full comparison. Use a signed receipt to check the integrity of the node's declaration. These files have different purposes and different disclosure rules. [F08]

Example (synthetic data):
- Before: The demonstration shows `15` exceptions on screen. You want to study only the different values and keep proof.
- After: **Filter by type** shows one class. **All types** shows all `15` again. You keep `eccezioni.csv`, `resoconto.json` and the original CSV files together.

**Before you start**
The local report includes full names and values. Signed receipts leave out name content. The receipt given to an assistant also replaces SKU references with opaque identifiers that are local to that receipt. The signed page download and the signed assistant response show different parts of the result. Removing names alone does not make evidence anonymous. [F08]

1. Open **Exceptions**.
2. Use **Filter by type** to look at one class.
3. Return to **All types** before you draw a conclusion about the whole result.
4. Select **Download exceptions CSV** for `eccezioni.csv`.
5. Select **Download local report JSON (unsigned)** for `resoconto.json`.
6. Select **Download signed receipt JSON (names omitted)** when it is offered.
7. Keep the original CSV files with the downloads.
8. Follow section 12 to check a signature.

**Verify**
Open the files locally. Check the release, the unfiltered counts and the reconciliation. The exception CSV uses UTF-8 with a byte order mark, semicolons, quoted cells and CRLF line ends. Values that start like a formula get an apostrophe for the spreadsheet export. When this matters, use the source values in the local JSON. [F08]

**If something goes wrong**
Download before the session expires. Cached results still need the user's temporary files. With `session_expired`, load the originals again and compare again. Filtering changes the display, not the result. For support, prepare a synthetic reproduction instead of sharing a full production report. [F08]

## 9. Prepare files

| Field | Required | Example | Notes |
|---|---|---|---|
| SKU → `chiave` | Yes | `SYN-A1` | Matching key; duplicates are reported |
| Name → `nome` | No | `SYN-item-A` | Original bytes; variation names excluded in store mode |
| Regular price → `prezzo` | No | `10.00` | Confirm decimal convention |
| Stock → `scorta` | No | `2` | Integer; parent-managed stock has provenance |
| Published → `stato` | No | `1` | Comparison status, not a write operation |
| Type → `tipo` | No | `simple` | Product type, not a creation command |
| Parent → `padre` | No | `SYN-PARENT` | Store resolves `id:` through observed products |
| Sale price → `saldo` | No | `8.00` | Separate from regular price |
| Date sale price starts → `inizio_saldo` | No | `2026-11-07T10:00:00Z` | Site zone used for store comparison dates |
| Date sale price ends → `fine_saldo` | No | `2026-11-08T10:00:00Z` | Effective price depends on instant |

The reader picks comma, semicolon or tab by counting the cells of the parsed header. A separator inside quotes does not split a cell. Headers must exist, be unique and not be empty. Each row must have as many cells as the header. Blank lines are ignored. Quoted cells over several lines keep their original row references. [F09]

Use UTF-8, with or without a byte order mark. Invalid UTF-8 starts a Windows-1252 conversion through `iconv`. Other encodings are not supported. SHA-256 and the byte count identify the original uploaded bytes, before conversion. Saving again from a spreadsheet can change quoting, encoding, line ends or decimals, while the cells look the same. [F09]

Confirm dot decimals with comma thousands, or comma decimals with dot thousands. Prices accept at most `2` decimal digits and are stored as whole cents. A blank cell means absent, not zero. A value that also reads under the other convention can be ambiguous. It is not corrected silently. Quantities accept signed whole numbers. Malformed or out-of-range values are rejected. Bounded totals can give `numeric_range_exceeded`. [F09]

Published status turns `1`, `pubblicato`, `publish`, `published` into `publish`; `0`, `privato`, `private` into `private`; `-1`, `bozza`, `draft` into `draft`; `pending`, `in attesa` into `pending`. These are forms for comparison, not instructions to publish. Images, categories, attributes, metadata and shipping fields are not supported. They are excluded or ignored, as declared. [F09]

## 10. Use your configured assistant

You can ask an AI assistant to work with Catalog Guard for you. The assistant reaches your site through a connector that you configure. You may meet these words:

- An ability is a named action that the plugin offers to a connector. Catalog Guard offers four.
- MCP (Model Context Protocol) is a common way for an assistant to reach such actions.
- A large language model (LLM) is the AI model behind the assistant.

All four abilities need `manage_woocommerce`. They read the status, the node identity, the public key and a newly calculated receipt. Controls that change identity stay in the page and need `manage_options`. The status ability is not MCP-public. The other three are marked public, subject to what your connector exposes and to authentication. [F10]

Example requests:

- “Compare this synthetic CSV with the current store after import using `whole=false`; explain state and excluded fields before findings.”
- “Read the node public key and check whether it matches this receipt's signer; distinguish integrity from freshness.”
- “Explain `partial` and `conflict` for this synthetic receipt without changing products.”

The receipt ability accepts CSV text, mapping, `decimal`, `whole`, `phase` and an optional `request`. It does not accept paths, URLs or saved page results. Each call reads the store again. Its CSV limit is `1048576` bytes. The [Technical reference](reference.md) defines its closed schema. [F10]

Review disclosure and consent before a connector sends a reduced receipt through your model or another service. The plugin does not call a model itself. Reject an assistant that infers importer compatibility from a signature, a global SKU identity from an opaque reference, or completeness from a partial reading. A tool call that succeeds is not the same as a `verified` observation state. [F10]

## 11. Read the result

| State | Meaning | Does not mean | Next action |
|---|---|---|---|
| `verified` | Complete independent layers agree | Not store truth | Review coverage and findings |
| `partial` | Incomplete evidence or fields | Not agreement on omissions | Inspect reasons and exclusions |
| `conflict` | Independent readings disagree | No selected truth | Investigate sources and cache |
| `stale` | Watermark moved during reading | Not current evidence | Investigate concurrent changes then reread |
| `unknown` | Reading did not complete | Not a passed check | Diagnose source failure |
| `denied` | Required source access refused | Not product absence | Restore access and reread |

Reasons include `pages_missing`, `single_observation`, `same_dependency`, `identity_ambiguous`, `field_excluded` and `permission_denied`. `combo_unknown` is a compatibility reason, not a separate state. The current release card admits no combinations. So an observation can be `verified` and still carry that reason. [F11]

File exceptions include different values, keys only in A or only in B, duplicate keys, ambiguous readings and unreadable values. Receipt findings use structured kinds and evidence. A kind that a schema allows is not a promise that every run produces it. Reconciliation explains totals by category. It does not prove that the mapping is correct. Differences that cancel each other out can leave a matching total. [F11]

## 12. Check the signed receipt

Ed25519 covers the canonical receipt bytes, except `signature.value`. The other signature metadata is covered. Integrity does not prove freshness, revocation, admission, importer compatibility or store truth. Database access or site code can expose private material. [F12]

**Before you start**
Read the requirements and permissions in section 3. Keep the complete release and the original evidence you need. [F03] [F04]

1. Keep the original `ricevuta.json` and the referenced CSV bytes.
2. Read `kat3x-catalog-guard/node-key` through your authenticated connector.
3. Compare the node, the key identifier and the decoded public key with the receipt.
4. Follow the canonical byte check in [Technical reference](reference.md).
5. Check the SHA-256 and size of the original CSV against `source_file`.
6. Upload the receipt in the signature-check area of the page.
7. Select **Check signature**.
8. Read the message. Then judge state, coverage and request separately.

**Verify**
A local success means that the signature matches the key of this installation. The page does not give the original CSV bytes to the checker. `chiave_sconosciuta` can mean a mathematically valid signature from outside the known key set. Rotation replaces the locally known key. If you need to check older receipts, keep trusted public-key evidence separately. [F12]

Without an external challenge, the request says `plugin-locale`. A `kernel` request is checked for structure and UTC calendar. It is not checked for real issue or earlier use. The checker that asks must judge freshness and replay. `build_digest` declares a build. It does not prove which PHP code is running. [F12]

**If something goes wrong**
Check the symptom, evidence and remedy in section 14 before you repeat the operation. Keep the original files so you can compare the result. [F14]

### Maintain node identity

**Before you start**
Read the requirements and permissions in section 3. Keep the complete release and the original evidence you need. [F03] [F04]

1. Read **Node identity** and its state.
2. For a planned address change of the same site, choose **Keep the same identity**; for a separate copy, choose **Create a new identity**.
3. Use **Rotate the signing key** when you replace its signer.
4. Save an allowed **Shop reference** with **Save shop reference** when needed.
5. Enter **Admission code** and select **Create an admission request** only with a code from your admission process.
6. Read the node status and the public key again.

**Verify**
Check the node identifier, the key identifier, `shop_ref` and the state against your choice. A new identity resets `shop_ref` to `locale-non-ammesso` and rotates the key. Rotation keeps the node but sets `chiave_da_ammettere`. The address fingerprint detects changes of normalized host, port and path. It does not detect every clone. Creating an admission request sends nothing and does not admit the node. [F12]

**If something goes wrong**
Check the symptom, evidence and remedy in section 14 before you repeat the operation. Keep the original files so you can compare the result. [F14]

## 13. Data and privacy

Uploads go to `kat3x-catalog-guard` under the WordPress uploads folder, with random filenames and files that block access. Apache access rules do not work on every host: your administrator must check exposure on your server. The plugin reads lists and catalog data, not orders or customers. It makes no outgoing service call. [F13]

The per-user transient is `kat3x_catalog_guard_` followed by the user ID. It expires after `3600` seconds. Temporary data older than that is refused when read. The hourly WP-Cron cleanup depends on site visits, so the real deletion can run late. A new upload removes the temporary data of the previous session. Downloads do not extend retention. [F13]

The three saved options hold the node, the private installation key and a copy of the public key, with autoload disabled. Database administrators or code on the site can read the private material. Protect backups and copies. Give a separate copy a new identity. Receipts leave out names, but lengths, classification, node and shop pseudonyms and other evidence can remain. The `prodotto:` references of the assistant's receipt are local to that receipt. They are not global identifiers. [F13]

Downloaded local reports contain full names. If you use assistance, your configured services control disclosure and retention beyond the local cleanup. Local uninstall does not revoke an external registration. Section 4 gives the exact removal limits. [F13]

## 14. Troubleshoot by symptom

| Symptom/code | Likely cause | Evidence | Remedy | Limit |
|---|---|---|---|---|
| `file_too_large` | CSV over byte limit | Original byte count | Reduce below `5242880`; assistant `1048576` | Hosting can be lower |
| `row_limit_exceeded` | Too many rows | Parsed data rows | Stay within `10000` combined rows | Separate comparisons stay separate |
| `mapping_invalid` | Invalid column assignment | Key and reused columns | Choose existing unique mappings | Aliases are proposals |
| `decimal_invalid` | Unsupported convention | Selected decimal | Choose dot or comma | Ambiguity still needs review |
| `encoding_invalid` | Conversion failed | Original encoding | Export UTF-8 | Keep original digest bytes |
| `encoding_unsupported` | Missing conversion support | Non-UTF-8 and iconv | Use UTF-8 or review iconv | Not every encoding |
| `header_invalid` | Empty or duplicate header | First CSV record | Use unique nonempty headers | CSV quoting applies |
| `header_missing` | No header read | Empty file | Supply a header | Filename is not a header |
| `row_width_invalid` | Cell count mismatch | Header and quoted row | Correct quoting and columns | Multiline cells possible |
| `identity_invalid` | Invalid identity cell | SKU values | Provide intended key | No invented match |
| `session_expired` | Temporary state expired | Session and file age | Reload originals and compare | Cached result insufficient |
| `upload_invalid` | Upload incomplete | File input and host limits | Retry permitted upload | Host may reject first |
| `woocommerce_unavailable` | Reader unavailable | Active WooCommerce | Restore source then reread | No invented source |
| `numeric_range_exceeded` | Calculation bound exceeded | Selected magnitudes | Review values and coverage | No unbounded totals |
| `load_check_failed` | Release pair mismatch | Installed complete files | Restore matching pair | CSV edits cannot repair code |
| `node_address_changed` | Address fingerprint changed | Node state and site purpose | Choose same or new identity deliberately | Copies need distinct identity |
| `key_invalid` | Invalid or inconsistent key | Node/key status | Review recovery or deliberate rotation | No silent regeneration on reads |
| `shop_ref_invalid` | Invalid reference format | Entered reference | Use reference format | Not a display name |
| `node_permission_denied` | Administrative permission missing | `manage_options` | Use authorized administrator | Read permission insufficient |
| `admission_code_invalid` | Invalid admission code | Code from admission process | Supply allowed code | Request is not admission |
| `operation_failed` | Unexposed operation failure | Stage and synthetic reproduction | Retry sample then ask support | Input and paths hidden |

Messages use fixed codes. They do not repeat cells, file paths or transport details. The exact translated messages of the page are listed below. If a state is `conflict` or `stale`, investigate the source. Do not treat an empty result as approval. Technical error names and internal failure limits are in [Technical reference](reference.md). [F14]

| Displayed message | Related evidence | Recovery and limit |
|---|---|---|
| You do not have permission to use Catalog Guard. | `manage_woocommerce` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The session has expired. Load the files again. | `session_expired` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| Node unavailable. Reactivate the plugin or review the local key. | `node_invalid / key_invalid` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The operation could not finish. Code: | `operation_failed` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The receipt has no signature. | `firma_assente` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The signature check could not run. | `non_verificabile` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The signature does not match the receipt. | `firma_non_valida` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| A referenced content has changed. | `contenuto_cambiato` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The signing key is not known to this installation. | `chiave_sconosciuta` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |
| The signature matches this installation key. This does not establish freshness or store truth. | `firma_valida` | Check access, session or the trusted original. A valid signature does not prove that the store is correct now. |

## 15. Frequently asked questions

### Does it correct differences?
No. It reads and compares. You decide if and how to act, in your usual way of working. [F15]

### Is SKU the only required column?
Yes. Optional fields need mappings. If something they depend on is missing, the dependent totals are not calculable. [F15]

### Does verified mean an import succeeded?
No. It is about agreement between readings and coverage. It is not about how an importer ran or about business correctness. [F15]

### Can I compare a selection?
Yes. Leave the whole-catalog choice off when the file is a subset. Unexpected-product findings in the receipt depend on that choice. [F15]

### Why do signed and unsigned downloads differ?
They have different purposes and export rules. The local JSON keeps the full comparison details. Signed receipts reduce them. The receipt for an assistant also replaces SKU references. [F15]

### Is an assistant required?
No. The page works without a model. Optional assistance needs your configured connector, authentication and consent. [F15]

### What happens when I copy the site?
The database copy can contain the old node and signer. Create a new identity for a separate copy, then read the node and key details again. An address change can block signing until you resolve it. [F15]

### Does deletion revoke the signer externally?
No. Uninstall removes the local options. External revocation and checking older receipts are separate processes. [F15]

## 16. Compatibility and limits

The card's declared tested versions are WordPress `7.1.3` and WooCommerce `11.2.1`. The minimum is WordPress `6.9` and PHP `8.1`. The release bank runs the Guard alone, the coexistence probe, and both loaded together. That does not cover every theme, extension, host or importer combination. The admitted combination list is empty; `combo_unknown` is not approval. [F16]

Network activation is refused. Matching uses SKU, not name. Variation names and attributes are excluded from the store comparison. A shared database, changes made at the same time and an old REST cache can limit the two readings. Without `intl`, the original Unicode differences remain. [F16]

Page CSV limit: `5242880` bytes each. Assistant CSV limit: `1048576` bytes. Data rows: `10000`, combined for two files. Hosting can set smaller upload limits. Splitting a file or repeating a reading does not merge reports into one complete history. [F16]

## 17. Version and support

This guide documents `0.5.1`. Read the changelog in the matching `readme.txt`. For support, give the release, the stage, the fixed error code, the state and the excluded fields, with a synthetic reproduction. Do not share private key material or a full production report. [F17]

Use the support forum on the plugin's WordPress.org listing when available. This does not claim that this release is already published there. Platform help is available at [WordPress plugins](https://wordpress.org/plugins/) and [WooCommerce documentation](https://woocommerce.com/documentation/). [F17]
