=== Kat3x Security Status Adapter ===
Contributors: office4llm
Tags: security, status, woocommerce
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later

Read-only security status for the site administrator: protection state, alert counts and recommended human actions.

== Description ==
A shop owner often cannot tell at a glance whether the site is protected, and the security console is full of technical detail. This plugin gives the site administrator a short status instead, and it never changes anything.

It offers three reads, for the site administrator only:

* The security status: protected, needs attention, cannot be checked, old, or not available, with the state of the security component, login protection and two-step sign-in for administrators.
* A count of the security alerts of the last day, week or month, by category and gravity. Only counts: no address, user name, email, request or file path.
* A short list of checks a person should do, each with its gravity. Every check needs a person: the plugin never names a tool that would act.

The plugin does not protect the site by itself: the security component chosen for the site does. When that component is off, the site stays exactly as protected as before.

Inputs are WordPress filters with their own names, filled by the security component or by the site set-up: kat3x_security_status_adapter_sorgente (the state of the security component), kat3x_security_status_adapter_profilo (time window and threshold) and kat3x_security_status_adapter_guide (guide references). When a filter is empty, the answer says that the status cannot be checked.

No external service is contacted. No notification or event is sent in this release.

== Installation ==
1. Install and activate WooCommerce.
2. Install and activate this plugin on the site. Network activation is refused.
3. Open WooCommerce > Kat3x Security Status Adapter as the site administrator to see which inputs are connected.

== Frequently Asked Questions ==
= Does it protect my site? =
No. It reads and shows the state of the security component chosen for the site. Turning the plugin off does not change the protection.

= Who can read the status? =
Only the site administrator. A shop manager, a customer or a visitor is refused. The administration page needs the same permission.

= Can it block an address or change a setting? =
No. It never blocks, deletes or changes anything. A person does that in the security console or in WordPress.

= What happens when the security component is not connected? =
The status answers that it cannot be checked. It never answers "protected" when it cannot see the component.

= Does it show who tried to sign in? =
No. Alerts are only counted by category and gravity. Addresses, user names and emails are never shown or kept.

= Are translations included? =
The texts are in English and ready for translation. Language packs are not part of this release.

== Changelog ==
= 0.1.1 =
Directory compliance: ABSPATH guard with exit in every PHP file, Contributors office4llm, Plugin Check without warnings. No change in behaviour.

= 0.1.0 =
First release: security status, alert counts and recommended human checks, read-only, for the site administrator.

== Upgrade Notice ==
= 0.1.1 =
Maintenance release for the WordPress.org directory rules; no change in behaviour.

= 0.1.0 =
First release.

== Privacy ==
The plugin reads no customer data and keeps no log. It counts alerts without addresses, user names or emails. Node identity and signing material of the plugin itself are local options created at activation and removed on uninstall.
