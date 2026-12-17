=== Kat3x SEO Coherence ===
Contributors: office4llm
Tags: seo, structured-data, robots-txt, llms-txt, diagnostics
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.4
License: GPL-2.0-or-later

Reads what your pages publish for search engines and assistants, and reports contradictions to the administrator. Changes nothing.

== Description ==
The problem: a site can tell search engines and assistants two different things without anyone noticing. Two plugins
print two main addresses, the same questions appear twice in the structured data, or robots.txt closes the whole site.

This plugin reads what your site publishes and tells the administrator, in plain words, where it contradicts itself.
It changes nothing on the site: every fix is described in words and left to you.

Five checks in this version:

* robots.txt: whether it blocks the whole site (Disallow: / or Disallow: /* for every reader), and whether it names a
  sitemap. Blocking one folder is not reported. On a site in a sub-folder of its domain it says "Not seen": search
  engines read only the robots.txt at the root of the domain. The plugin does not read it because it does not connect
  to the internet.
* llms.txt: whether there is none, a file in the site folder, or the list served by Kat3x Store GEO.
* Main address (canonical) of the page: missing, printed twice, or pointing to another page.
* Structured data (JSON-LD): blocks that cannot be read, and the same item described in separate blocks.
* Frequently asked questions: questions in the structured data that people cannot see in the page text, also when
  they are linked by @id. When all the questions read are found in the page text, the report gives their number.
  Typographic apostrophes, quotation marks, dashes and ellipsis count as the plain ones.

How a page is read: from Tools > Kat3x SEO Coherence the administrator opens a page of the site through a link with a
security check. While WordPress sends that page, the plugin keeps a short summary of it (counts, types and at most five
addresses) in one option of its own. The page itself is not stored. Visitors are not affected: for them the page goes
out exactly as before. A page that is not in the list can be chosen by writing its address in a field: only an address
of the same site is accepted, nothing is downloaded, and the plugin gives the link to open it.

Each check gives one of four results: "No problem seen", "To check", "Not seen" (the source could not be read, with the
reason) or "Not applicable" (the source was read and there was nothing to check, for example no questions on the page).

Limits, stated plainly:

* One page at a time, opened by an administrator. The page read is the one a logged-in administrator receives, with the
  toolbar turned off for that request only; an anonymous visitor can receive a different page.
* What the web server or a CDN changes after WordPress is not seen. A page served from a cache without PHP is not read,
  and the report says that nothing was read.
* SEO plugins are not recognised by name in this version: the report says what the page prints, whoever prints it.
* A check that could not read its source says "Not seen" with the reason. It never reports a pass in its place.

The plugin does not connect to the internet. It does not write titles, canonical
addresses, sitemaps, robots.txt, structured data or llms.txt, and it does not change the settings of other plugins.
The report says what was read on the site; it does not say how search engines or assistants will use it.

Technical note: titles, descriptions and schemas of the two readings come from the plugin's contract file. Their agreement
with the plugin card is checked when the plugin is built (product lint), not by the shared code when WordPress loads it.

The interface text is in English. The release ZIP carries the POT template; translations can come through
translate.wordpress.org. The guides are in the ZIP: docs/en.md and docs/it.md.

== Installation ==
1. Install the release ZIP on a site with PHP 8.1 or later and WordPress 6.9 or later. WooCommerce is not needed.
2. Activate the plugin on one site; network activation is refused.
3. As a user with manage_options, open Tools > Kat3x SEO Coherence.
4. Open one of the listed pages, then come back to the same screen to read the report.

== Frequently Asked Questions ==
= Does the plugin fix what it finds? =
No. It reads and reports. Each problem comes with the fix described in words; you decide and act in the plugin or
theme that prints the element.

= Does it change my pages for visitors? =
No. Without the administrator's link and its security check nothing is hooked, and the page goes out unchanged.

= Who can see the report? =
Only users with manage_options. Nothing of the report is public, and the two readings registered with the WordPress
Abilities API need the same permission.

= What does it store? =
One option, kat3x_seo_coherence_lettura, with the summary of the last page read (time, address, counts and types),
not loaded automatically, at most 16 KB. Uninstalling the plugin removes it. Activation also stores the local node
identity options of the shared plugin code; uninstalling removes them too.

= Does it contact any service? =
No. The page is read while WordPress sends it; robots.txt and llms.txt are read from the site folder and from
WordPress itself.

= Why does a check say "Not seen"? =
Because its source could not be read: no page has been read yet, the page was larger than 2 MB, an item of the
questions in the structured data could not be read, or the site lives in a sub-folder of its domain (for robots.txt).
"Not seen" is not a pass.

= Does it work with my SEO plugin? =
It reads what the page prints, whoever prints it. This version has been tried on a test site without third-party SEO
plugins, and with pieces of pages printed by an SEO plugin in a field test, used as test files; it does not recognise
SEO plugins by name.

= Is a structured data repetition always a mistake? =
Not always. Two items of the same type in separate blocks usually mean two plugins doing the same job; the report
says so as an error for pages, questions and products and as a warning for other types.

== Changelog ==
= 0.1.4 =
Tested with WordPress 7.2. No change in behaviour.

= 0.1.3 =
Page reading uses the standard WordPress output buffer. The checks give the same results.

= 0.1.2 =
Clarifies why the robots.txt check reports Not seen on a site in a sub-folder. The frequently asked questions check now says how many questions it read when it finds them all. The checks give the same results.

= 0.1.1 =
Corrections after a field test: questions linked by @id (as some SEO plugins write them) are now read; curly apostrophes, quotation marks, dashes, ellipsis and special spaces no longer give false errors; the same main address with and without the final slash counts once; on a site in a sub-folder the robots.txt check says Not seen; a new result, Not applicable, when there was nothing to check; Disallow: /* counts as blocking the whole site; a field to write the address of a page of this site.

= 0.1.0 =
First release: five read-only coherence checks (robots.txt, llms.txt, main address, structured data, visible
questions), read from the page the administrator opens. The plugin does not connect to the internet.

== Upgrade Notice ==
= 0.1.4 =
Compatibility release for WordPress 7.2. Nothing to do after the update.

= 0.1.3 =
Page reading uses the standard WordPress output buffer. The checks work as before.

= 0.1.2 =
Clarifies two report messages. The checks work as before.

= 0.1.1 =
Fixes false results found in a field test (questions linked by @id, typographic punctuation, repeated main address, site in a sub-folder). Read-only as before.

= 0.1.0 =
First release. Read-only; stores one summary option.

== Privacy ==
The plugin keeps only a summary of the last page read: time, address, counts and types. It stores no page text, no
comments and no visitor data, and it sends nothing outside the site. The option is removed when the plugin is
uninstalled. Protect database access and site copies as usual: the shared code also keeps local node key options.
