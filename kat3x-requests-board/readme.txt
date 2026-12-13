=== Kat3x Requests Board ===
Contributors: office4llm
Tags: requests, community, woocommerce
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later

Public board of moderated plugin requests for the store: search, read, compare and own requests; new requests stay off.

== Description ==
Customers often need a plugin that the store does not sell yet, and they do not know whether someone already asked for it.
This plugin shows a public board of plugin requests: anyone can search and read the requests that a moderator has published,
with their public state and the date of each step.

A logged-in customer can also describe a need and see which products of the store seem to cover it and which open requests
look the same, and can see the state of the requests sent with their own account.

Example: a visitor looks for "labels". The board shows the published request "Bulk shipping label printing" in the state
"evaluated", registered on 1 November, with two verified supporters. Reading it shows the summary and the dates of each step.

A public state is not a commitment: no delivery date, no payment terms, no free use and no exclusivity is promised.
The name of who proposed a request appears only with their consent, as an alias.

Sending new requests is off in this release: the function answers that it is not enabled and stores nothing. Preparing
draft answers for forums is off too. Votes, moderation, state changes and a public web page of the board are not in this release.

The list of requests, the picture of the catalogue, the existing receipts and the preview right states come from other parts
of the store through four WordPress filters with their own names: kat3x_requests_board_registro, kat3x_requests_board_catalogo,
kat3x_requests_board_ricevute and kat3x_requests_board_diritti. When the list is absent, the board is empty and says so; when
the catalogue picture is absent, the comparison says it could not be checked.

No external service is contacted and no event is sent. The shared skeleton supplies the local site identity and text handling.
The private signing key of that identity is kept in a database option with autoload disabled; protect backups and site copies,
and give staging copies a new identity. Uninstalling removes local data; it is not an external revocation.

== Installation ==
1. Install WooCommerce, then this plugin, on a site with PHP 8.1 or newer and WordPress 6.9 or newer.
2. Activate it per site; network activation is refused.
3. Open WooCommerce > Kat3x Requests Board as a user who can manage the store to see how many requests are listed and published.

== Frequently Asked Questions ==
= Who can search and read the requests? =
Anyone, also a visitor who is not logged in. Only requests published by a moderator are shown, with a closed list of fields.

= Why can a customer not send a new request? =
Sending is off in this release and answers that it is not enabled; for now it is open only to administrators and stores nothing. Customers get it with a later version of the shared skeleton.

= What happens to a request that is waiting or hidden? =
It is not shown. Reading it gives the same "not found" answer as a request that does not exist.

= Is the name of who proposed a request shown? =
Only with their consent, and only as an alias chosen by them. Without consent nothing is shown.

= What does the comparison with the catalogue say when the store gives no catalogue picture? =
It says that the comparison could not be checked. It never says that there is no similar product.

= Does the plugin connect to other sites or send data? =
No. It reads only what the store gives it on the same site and sends nothing anywhere.

== Changelog ==
= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: search, read, compare and own requests; sending requests and forum drafts present but off.

== Upgrade Notice ==
= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The plugin reads only the list of requests, the catalogue picture, the receipts and the preview right states given by the store.
The public views never show accounts, e-mail addresses, sites or any private field of a request. It stores no visitor data.
Activation writes the local site identity options of the shared skeleton.
