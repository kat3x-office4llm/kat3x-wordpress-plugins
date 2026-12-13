=== Kat3x Guides Knowledge ===
Contributors: office4llm
Tags: documentation, knowledge, guides
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.2
License: GPL-2.0-or-later

Show the guides of each plugin release to your customers, with their sources and limits.

== Description ==
The problem: a customer buys a plugin and does not know how to use it, or reads a guide
written for another version. This plugin shows the guide that belongs to the release the
customer has, and says plainly when a guide is old, missing in a language or not yet
written in plain words.

What it does:
* It shows each guide as a web page and in a search box, with no assistant needed.
* It answers four read-only questions: search the guides, open a guide, explain a task
  step by step, and look up a problem by its symptom.
* Every answer names the release, the guide version and the sources it comes from.
* A guide that has no problem statement or no example is shown with a notice that it is
  still being rewritten in plain words.

Example: a visitor searches "missing column". Before, the store showed a guide for any
version. After, the visitor gets the section of the guide of the current release, with
a link to the same section in the other languages of that release.

Limits:
* Read only. Visitors and assistants never change anything. Guide packages change only
  from WP-CLI or from the admin page, with the manage_woocommerce permission and a nonce.
* No automatic translation. A guide missing in your language is shown in its fallback
  language, with a notice that says so. New languages arrive as approved packages.
* It serves what the plugin factory wrote and approved. It does not check your site.
* It needs other store parts for some jobs: the store gateway lets an outside assistant
  read the guides (S01); the store catalog gives public product names (S04); the
  licence and release service says which release is promoted or withdrawn (S08).
  Until those parts exist, these signals are entered with WP-CLI.
Read the full guide in docs/en.md (English) or docs/it.md (Italian).

== Installation ==
1. Use the release ZIP on a site with WordPress 6.9 or later, PHP 8.1 and WooCommerce.
2. Activate it on one site. Network activation is refused.
3. Load a guide package with WP-CLI: wp kat3x-guides carica package.json --user=admin.
4. Open WooCommerce > Plugin guides, approve the package, then publish it.
5. Add the [kat3x_guide] and [kat3x_guides_search] shortcodes to a page.

== Frequently Asked Questions ==
= Can visitors change a guide? =
No. Public answers only read published guides. Changes need an administrator.

= Does it translate guides? =
No. A missing language is shown in its fallback language with a notice, never translated
by the plugin. A new language is added to the language list and then loaded as a package.

= What happens when a release is withdrawn? =
Its guides are no longer shown. The previous release comes back with its own guides.

= What if a source of a guide changes? =
The guide is marked as possibly out of date until a new package is approved.

= Does it look at my shop to find a cause? =
No. Troubleshooting answers come from the guide and say the cause is documented,
not observed on your site.

= Is an assistant required? =
No. Guide pages and the search box work in any browser. See docs/en.md.

= Where is the guide stored? =
In one database option with autoload off, removed when you delete the plugin.

== Changelog ==
= 0.1.2 =
The admin form and the public guide page read each field by name and sanitize it; the admin form checks its nonce before reading anything else.

= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: guide pages, search box, four read-only answers, approval and publishing
of guide packages, withdrawal and plain-word notices.

== Upgrade Notice ==
= 0.1.2 =
Security hardening of form input. No change in what you see.

= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release. Load and approve a guide package before publishing.

== Privacy ==
No personal data about readers is stored. The plugin keeps guide packages, approvals and
technical events in one database option. Events carry no reader identity. Nothing is sent
to an outside service. Node identity options and signing material stay local and are
removed on uninstall; protect database backups and site copies.
