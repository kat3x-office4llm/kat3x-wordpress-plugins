# Kat3x Cart Check · 0.1.0

Tests a cart in memory and explains price, coupon, tax and shipping step by step, with the source of each step. Creates no order.

## 1. The problem

A customer pays a different amount than you expect, and nobody can say which rule changed it. A coupon, a tax rate, a shipping zone or another plugin can each change the amount, and the checkout shows only the result.

## 2. The solution

Build a test cart from the dashboard. The plugin computes it in memory, step by step, and for each step it tells you where the number comes from. It creates no order, saves no cart, reserves no stock and sends no email.

**Example**

**Before**
A cart with two synthetic products at 10.00 EUR and the coupon "syn10" (10%) comes to 27.94 EUR at the checkout, and you expected 26.00 EUR.

**After**
The report says: price 10.00 per unit, coupon −2.00, tax for Italy 3.96, shipping rate 4.90 with its tax 1.08, total 27.94. The difference from the expected total is +1.94: check the shipping and the taxes.

## 3. What it checks

* **Product price** and the price of the selected variation, as WooCommerce uses it. When another component changes the price you see the change; the rule that made it is "Not seen": the plugin does not guess a plugin name.
* **Role of the test**: when another plugin can change prices by role, the price of another role is "Not seen", because it could be read only by logging in as that role.
* **Coupon**: valid, expired, below or above its spending limits, or not covering the products of the test.
* **Taxes** for the destination country, for prices entered without tax.
* **Packages** and **shipping rates** for the zone: flat rate, free shipping, local pickup; the reason when a rate disappears; the difference between an incomplete address and a destination without rates.
* **Total** and the difference from the **expected total** you write.
* **Checkout**: whether the shop uses the classic checkout or the block checkout, from the checkout page.
* **Comparison with WooCommerce**: the same cart is also computed by WooCommerce, on a cart that lives only in memory, without session and without cookie. When the two calculations differ, you see the difference at its step as "Needs review", without a plugin name.
* **Read-only check**: during the test the plugin blocks and counts every database write, network request and email.

## 4. Steps

1. Open **WooCommerce > Kat3x Cart Check** as a user with manage_options.
2. Write the product ID (it is in the product list) and the quantity; for a variable product write the variation ID too.
3. Choose the destination country and, if you like, a coupon, the role of the test and the expected total.
4. Press **Run the test**. To keep its summary, press **Run the test and keep its summary**.

**Check**
Below the form a table appears: one step per row, with its result, what the plugin found, the source and what you can do.

## 5. Reading the result

Each step has one of four results:

* **No issue seen**: the source was read and the step adds up.
* **Needs review**: the plugin saw a difference, for example from the expected total or between its own calculation and WooCommerce's.
* **Not seen**: the source could not be read; the reason is next to it. A missing value stays empty: it does not become zero.
* **Not applicable**: the source was read and the step does not concern this cart, for example a cart without shipping.

The report ends with the same line every time: "This is the calculation made with the rules the plugin could read. It is not the price the checkout will charge."

## 6. What it does not do, and known limits

* It computes with the rules it can read. A rule of another plugin that cannot be read comes out as "Not seen".
* It is not the price the checkout will charge: the real checkout can depend on the customer, the session and plugins that act only at payment time.
* In this version these are "Not seen": prices entered with tax included, compound tax rates, cost formulas in shipping methods, coupons limited by category, email or customer, and shipping methods of other plugins.
* For the few milliseconds of the test the plugin also blocks the writes of other plugins. An object cache server (Redis, Memcached) is outside the check.
* The test cart belongs to the administrator: customers and their carts are not touched.

## 7. Data and privacy

The plugin writes one option, kat3x_cart_check_ultima_prova, and only when you press "keep its summary": the steps, the results, the sources and the country of the test. It keeps no coupon code, postcode, city or customer data. It is not loaded automatically, it is at most 32 KB and it is removed when you uninstall the plugin. The plugin makes no network request.

## 8. Troubleshooting

* **"Some fields are not valid"**: check the product IDs, the quantities (1 to 100) and the expected total (digits only, with a comma or a dot).
* **"More information is needed to look up shipping rates"**: choose the country; if the settings ask for the full address, write the state, postcode and city too.
* **"Choose the shipping rate of the test"**: the zone has more than one rate; write the one to use, for example flat_rate:3.
* **"This test stopped after an attempted change was detected"**: a component tried to write during the test; the write was blocked. Run the test again on a copy of the site.

## 9. Frequently asked questions

### Does it create orders or change the shop?
No. The calculation is in memory. The only thing the plugin writes is the summary of the last test, and only when you ask.

### Who can run the test?
Only users with manage_options. A Shop Manager without manage_options does not see the page, and the two readings for assistants need the same permission.

### Does it tell me what the customer will pay?
No. It tells you what it computed with the rules it could read, and where it could not read.

### Does it work with my discount or shipping plugin?
This version has been tried on a test shop without third-party plugins, with small filters that imitate their rules. A rule of another plugin shows as a difference at its step, without a name, or as "Not seen".

## 10. Version and support

Kat3x Cart Check 0.1.0. For questions use the plugin forum on WordPress.org.
