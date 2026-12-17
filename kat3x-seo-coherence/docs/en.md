# Kat3x SEO Coherence · 0.1.4

Reads what your pages publish for search engines and assistants, and reports contradictions to the administrator. It changes nothing on your site.

## 1. The problem

A site can tell search engines and AI assistants two different things without anyone noticing. Two plugins print two main addresses for the same page, the same questions appear twice in the structured data, or a robots.txt file closes the whole site. Each piece looks right on its own; together they contradict each other.

## 2. The solution

The plugin reads what one page of your site prints, and two files of the site, and tells you where they disagree, in plain words. It does not fix anything: each problem comes with the fix described in words, and you decide.

**Example**

**Before**
Your theme prints a main address for the page "SYN-PAGINA-1" and an SEO plugin prints a second one. Nobody sees it, because the page looks the same.

**After**
The report says "This page declares 2 different main addresses" and suggests letting only one plugin print it.

**The language of the report.** The plugin ZIP carries only the translation template. The report comes in your language with the language pack of that language (from translate.wordpress.org). Without a language pack the report is in English.

## 3. What it checks

| Check | What it reads | When it reports a problem |
|---|---|---|
| LS-16 robots.txt | the `robots.txt` file in the site folder, or the one WordPress builds when there is no file; it also says whether it names a sitemap (a `Sitemap:` line) | only when every reader is asked not to read any page (`Disallow: /` or `Disallow: /*` for `User-agent: *`, without an `Allow: /` in the same group); closing one folder, for example `/api/` or `/_next/`, is not a problem. With the site in a sub-folder of its domain it says **Not seen** (see section 6) |
| LS-18 llms.txt | a file `llms.txt` in the site folder, and whether Kat3x Store GEO serves its list | when two sources serve it; no llms.txt at all is only a note |
| LS-01 main address | the `canonical` links in the head of the page | none (warning), the same twice (warning), two different ones (error) |
| LS-02 main address | the main address compared with the page you opened | when it points to another page (warning) |
| LS-04 and LS-05 structured data | the JSON-LD blocks of the page | a block that cannot be read (error); the same item in separate blocks (error for pages, questions and products, warning for other types) |
| LS-08 visible questions | the questions and answers of the structured data, looked for in the page text; also questions linked by `@id` in the same block, as some SEO plugins write them. When all the questions read are found, the report gives their number, for example “The 3 questions in the structured data are also in the page text.” With one question, it says “The 1 question in the structured data is also in the page text.” | when people cannot see a question or its answer (error). Typographic apostrophes, quotation marks, dashes and ellipsis count as the plain ones. When an item of the questions cannot be read, it says **Not seen** and how many, never "no questions" |

## 4. Steps

1. Install the release ZIP on a site with PHP 8.1 or later and WordPress 6.9 or later. WooCommerce is not needed.
2. Activate the plugin on one site. Network activation is refused.
3. As an administrator, open Tools > Kat3x SEO Coherence.
4. Under **Read a page**, open one of the listed pages. The page opens as usual.
   **Write the address** of a page that is not in the list in the field "Or write the address of a page of this site" and press "Check the address". The plugin accepts only addresses of your site, with the same address at the start, and gives you the link to open it; it downloads nothing.
5. Come back to Tools > Kat3x SEO Coherence and read the **Report**.

**Verify**
The line "Last page read" shows the address you opened and the time in UTC, and the table has one row for each check.

## 5. Reading the result

| Result | What it means | What it does not mean |
|---|---|---|
| **No problem seen** | the check read its source and found no contradiction | that search engines will use the page in a certain way |
| **To check** | the check found a contradiction; the row says what and suggests a fix | that the page is broken for visitors |
| **Not seen** | the source could not be read; the row says why | a pass: nothing was checked |
| **Not applicable** | the check read its source and there was nothing to check: LS-02 without a main address, LS-04 and LS-05 without structured data blocks, LS-08 without frequently asked questions in the structured data | that the page is fine: on that point there was nothing to compare |

The **Severity** column says **Error** when the site says two things that contradict each other, **Warning** for a probable incoherence to look at, and **Note** for information.

## 6. What it does not do and known limits

- It does not write titles, main addresses, sitemaps, robots.txt, structured data or llms.txt, and it does not change the settings of other plugins.
- The plugin does not connect to the internet.
- It reads one page at a time, opened by an administrator. The page read is the one a logged-in administrator receives, with the toolbar turned off for that request only; an anonymous visitor can receive a different page.
- What the web server or a CDN changes after WordPress is not seen. A page served from a cache without PHP is not read.
- SEO plugins are not recognised by name in this version. The report says what the page prints, whoever prints it.
- An llms.txt served by another plugin, or by the web server without a file, is not seen.
- When WordPress lives in a sub-folder of its domain (for example `https://example.test/site/`), the robots.txt that search engines read is the one at the root of the domain, which the plugin does not read because it does not connect to the internet: LS-16 says **Not seen**. For LS-18 an `llms.txt` file in the site folder is allowed: the report says that it is not at the root of the domain and that some readers may look for it only there.

## 7. Data and privacy

The plugin keeps one option, `kat3x_seo_coherence_lettura`, with the summary of the last page read: time, address, counts and types, at most five addresses and at most 16 KB. It is not loaded automatically. No page text, comment or visitor data is stored. Uninstalling the plugin removes the option. Activation also stores the local node identity options of the shared plugin code; uninstalling removes them.

## 8. Troubleshooting

| Symptom | Probable cause | How to confirm | Remedy |
|---|---|---|---|
| Every page check says **Not seen** | no page has been read yet | the line "Last page read" is missing | open a page from **Read a page** |
| A page check says "too large to be read whole" | the page is larger than 2 MB | the source of the page is longer than 2 MB | read a lighter page; this version reads pages up to 2 MB |
| The report did not change after opening a page | the page came from a cache and PHP did not run | the time in "Last page read" is older | open the page again after clearing the cache, or exclude logged-in users from the cache |
| You do not have permission to read this report. | the user lacks `manage_options` | the menu item is missing | use an administrator account |
| LS-16 says **Not seen** and mentions a sub-folder | the site lives in a sub-folder of its domain | the site address in Settings > General ends with a folder | check the robots.txt at the root of the domain by hand |
| LS-08 says **Not seen** and counts items that cannot be read | an item of the questions in the structured data leads to a question that is not on the page, is empty, or is of another type | the message says how many | tell the author of the plugin that prints the questions |
| "This address is not a page of this site." | the address written in the field belongs to another site | the start of the address differs from your site's | write the address of a page of your site |

## 9. Frequently asked questions

### Does it fix what it finds?

No. It reads and reports, and describes the fix in words.

### Do visitors see any difference?

No. Without the administrator's link nothing is hooked and the page goes out unchanged.

### Who can see the report?

Only users with `manage_options`.

### Does it contact any service?

No. It reads the page while WordPress sends it, and the two files from the site folder or from WordPress.

### Does it work with my SEO plugin?

It reads what the page prints, whoever prints it. This version was tried on a test site without third-party SEO plugins, and with pieces of pages printed by an SEO plugin in a field test, used as test files. It does not recognise SEO plugins by name.

### What is the line at the end of the report?

A reminder of what the report is: it says what was read on your site, not how search engines or assistants will use it.

## 10. Version and support

This guide documents version 0.1.1. The changes are in the Changelog of the readme. Support is on the forum of the plugin page on wordpress.org.
