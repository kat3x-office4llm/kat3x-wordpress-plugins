# Kat3x Security Status Adapter · 0.1.1

**The problem.** A shop owner often cannot tell at a glance whether the site is protected. The security console is full of technical detail and alerts that are hard to read.

**The solution.** This plugin shows the site administrator a short status: protected, needs attention, cannot be checked, old or not available. It counts the alerts of the last days and suggests the checks a person should do. It never changes anything.

**Example.** The administrator asks "is my site protected?". The answer is: "needs attention: two-step sign-in for administrators is missing". The list of checks says "turn on two-step sign-in for administrators", and a person does it in the console.

## Three steps
1. **Activate.** Install WooCommerce and this plugin on the site.
2. **Connect.** The security component chosen for the site passes its state to the plugin. Without this link the answer is "cannot be checked".
3. **Check.** Open WooCommerce > Kat3x Security Status Adapter as the administrator: you see what is connected and the current status.

## What it never does
It never blocks, deletes or changes settings, users, roles, keys or plugins. It never shows addresses, user names or emails, and it never connects to other sites.

## Limits
The plugin does not protect the site by itself: the chosen security component does. Only the administrator can read it. The incident register and notifications are not in this release.
