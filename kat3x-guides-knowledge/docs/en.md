# Kat3x Guides Knowledge · 0.1.2

**The problem**
Your customers buy a plugin and then cannot find how to use it, or they read a guide written for another version. They give up, or they ask you the same questions again and again.

This plugin shows each customer the guide of the release they have, with the sources behind every section, and says plainly when a guide is old, missing in a language or still being rewritten.

## 1. What it does and where it stops

It shows the guides that the plugin factory wrote and approved for each release. Visitors read them as web pages or through a search box. An outside assistant can ask four read-only questions: search the guides, open a guide, explain a task step by step, and look up a problem by its symptom.

It never changes your shop, never translates a guide by itself and never says it has checked your site.

## 2. Example

**Example**

**Before**
A visitor searches the store for "missing column". The store shows a page about an older version, and the steps no longer match the screen.

**After**
The visitor gets section 6 of the guide for the current release, with the steps, how to check the result and what to do if it fails. A row of links leads to the same section in the other languages of the same release.

## 3. Requirements

Use WordPress 6.9 or later, PHP 8.1 or later and WooCommerce, on one site. You need the manage_woocommerce permission to load, approve and publish guides. Network activation is refused.

## 4. Install the plugin

**Before you start**
Keep the release ZIP and an administrator account ready.

1. Upload the release ZIP on the WordPress plugin upload page.
2. Activate it on the site where your store runs.
3. Open **WooCommerce > Plugin guides**.

**Verify**
The page opens and shows an empty list of guide packages.

**If something goes wrong**
If the page does not appear, check that WooCommerce is active and that your account can manage the store.

## 5. Load, approve and publish a guide package

A guide package holds the guides of one plugin release in up to five languages, with a fingerprint for every file. The plugin factory builds it for each release.

**Before you start**
Get the package file of the release from the plugin factory, and the ZIP fingerprint of that release.

1. Load the package: wp kat3x-guides carica package.json --user=admin
2. Mark the release as qualified: wp kat3x-guides evento qualified.json --user=admin
3. Open **WooCommerce > Plugin guides**, read the package and choose **Approve**.
4. Choose **Publish**.

**Verify**
The release shows the state PUBBLICATO. A visitor page with the guide shows the release number in its links.

**If something goes wrong**
If the package is refused, the plugin names the reason, for example a changed file or a fact without a source. Ask the plugin factory for a new package. Nothing is published until the package is approved.

## 6. Show guides and the search box on your site

**Before you start**
Publish at least one guide package.

1. Create a page and add the shortcode [kat3x_guides_search].
2. To show one guide, add [kat3x_guide document="kat3x-catalog-guard.guide" lang="en"].
3. Save the page and open it as a visitor.

**Verify**
The search box returns sections with links. Each guide page shows links to the same guide in its other languages.

**If something goes wrong**
If a guide says it is shown in another language, your language is missing from the package and the fallback language is used. The plugin never translates it.

## 7. Withdraw a release

When the licence service withdraws a release, its guides go with it.

**Before you start**
Keep the event file that names the withdrawn release.

1. Apply the event: wp kat3x-guides evento withdrawn.json --user=admin
2. Open the guide page of the plugin.

**Verify**
The previous release is shown again, with its own guides. The withdrawn release is no longer shown, even when asked by number.

**If something goes wrong**
If no previous release exists, visitors see that no guide is published.

## 8. Read the notices

- "You are reading the guide of an older version of the plugin." The visitor asked for an older release.
- "This guide may be out of date." One of its sources changed after approval.
- "This guide is still being rewritten in plain words." The guide has no problem statement or no example yet.
- "This guide is not available in your language yet. It is shown in another language." The language is missing from the package; the page shows its fallback language.

## 9. Data and privacy

The plugin keeps guide packages, approvals and technical events in one database option with autoload off. It stores nothing about who reads a guide. Nothing is sent to an outside service. Deleting the plugin removes this option and the local node identity.

## 10. Limits

- Read only for visitors and assistants; changes need an administrator, with a nonce on the admin page.
- Guides come from the plugin factory. The plugin does not check that a guide is right for your site.
- No automatic translation. A missing language is shown in its fallback language, with a notice. A new language is first added to the language list (wp kat3x-guides lingua ko-KR ltr en --user=admin), then its guides arrive as an approved package.
- Some signals come from other store parts that are not ready yet: the store gateway for outside assistants, the store catalog for product names, the licence service for promoted and withdrawn releases. Until then you enter these signals with WP-CLI.
- A plain-word notice is a measure of the guide layout: problem first, example with before and after, steps and limits. It does not judge how clear the sentences are.

## 11. Version and support

This guide documents release 0.1.0. Other languages will follow in a later release. When you ask for help, give the release number, the notice you saw and the steps you followed, with test data only.
