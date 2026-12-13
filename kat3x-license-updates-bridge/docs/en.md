# Kat3x License Updates Bridge · 0.1.2

A guide for the person who runs the shop.

## The problem it solves

A customer bought a plugin in your shop. Later they ask: "Is my purchase still valid? What can I download? Is there an update for my site?" Without help you answer by hand, order by order.

This plugin answers for you. The signed-in customer sees only what they bought: whether the right is active, which release they can download, and whether an update is waiting. When you refund or cancel an order, new downloads and updates stop for that order.

Example: a customer buys a plugin on 1 March. Until 1 March of the next year they can download it and get updates. On 10 May you refund the order. From that moment they cannot download it again or get updates. The copy already on their site keeps working.

## What you need

- WordPress 6.9 or later, PHP 8.1 or later, WooCommerce.
- One site. Network activation is refused.
- Each plugin you sell is a downloadable product in WooCommerce, with its release files attached.

## Everyday use

1. Sell the plugin as usual. When the order is paid, the right starts by itself.
2. Refund a whole order, or cancel it: the right of every line ends.
3. Refund only some lines: only those lines end. The other lines keep working.
4. After 12 months the right ends. A renewal is simply a new order.
5. Your customer finds fresh download links in My account > Downloads. Each link works for 24 hours.

## Publishing a new release

Only an administrator can do this, from WooCommerce > Licenses and updates.

1. Add the release file to the product.
2. Register the release with its signed fingerprint. A file that does not match its fingerprint is refused. A test build is refused.
3. Approve the release.
4. Publish it. If anything fails on the way, customers keep the previous release.
5. If a release causes trouble, choose "Go back to the previous release".

## The provisional settings

These values were set on 8 November 2026 so that the shop can start. The shop owner and the person who runs the shop can change them later. Each value lives in one place, and changing it does not need a new version of the plugin.

| What | Value today | What it means |
|---|---|---|
| Rights engine | WooCommerce | Downloadable products and download permissions decide. |
| Full refund, cancellation, chargeback | right ends | For every line of that order, downloads and updates. A chargeback counts when your payment plugin records it as a refund or a cancellation. |
| Partial refund | refunded lines only | A refund of an amount without lines ends nothing. |
| Duration | 12 months | Counted from the paid date. |
| Grace period | none | The day after the end, downloads and updates stop. |
| Sites | no per-site keys | The right belongs to the customer account. |
| Who approves releases | the shop owner | In WordPress: an administrator. |
| Download links | 24 hours | My account always gives a fresh one. |
| Free plugins on wordpress.org | not served here | For example Kat3x Catalog Guard updates from wordpress.org. |
| Trusted release keys | none yet | Add the public key that signs your releases before the first release. |

## How to change a setting (for a developer)

Every setting has a WordPress filter named `kat3x_license_updates_bridge_` followed by the setting name. Put the filter in a small site plugin, not in this plugin. Example: give 24 months instead of 12.

```php
add_filter( 'kat3x_license_updates_bridge_durata_mesi', static fn() => 24 );
```

| Setting name | Value today |
|---|---|
| `motore` | `woocommerce_core` |
| `stati_che_tolgono_il_diritto` | `['refunded', 'cancelled']` |
| `rimborso_parziale` | `solo_righe_rimborsate` |
| `durata_mesi` | `12` |
| `grazia_giorni` | `0` |
| `chiavi_per_sito` | `false` |
| `approva_release` | `founder` |
| `permesso_approvazione` | `manage_options` |
| `validita_link_ore` | `24` |
| `prodotti_canale_wordpress_org` | `['kat3x-catalog-guard']` |
| `chiavi_fidate_release` | `[]` (base64 Ed25519 public keys) |

A filter that returns a value of another type is ignored, and the value of today stays.

## What the plugin does not do

- It does not create license keys and does not count activations per site.
- It never contacts an outside server. No account with an outside service is needed.
- It does not remove a plugin already installed on a customer site.
- It does not set prices. Prices stay in WooCommerce.

## What it keeps on your site

- Two tables: `{prefix}kat3x_lub_diritti` (who has which right and until when) and `{prefix}kat3x_lub_registro` (its own event log, without names, emails or addresses).
- Two options: `kat3x_lub_schema` and `kat3x_lub_release`.
- A daily task, `kat3x_lub_scadenze`, that marks expired rights.

Uninstalling the plugin removes all of them.
