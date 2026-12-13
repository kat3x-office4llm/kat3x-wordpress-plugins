# Kat3x View Statistics · 0.1.1

**The problem.** The shop team wants to know how many people read a guide, download a product or pay for it. Many statistics tools mix very different numbers, keep data about every visitor, and show zero when they simply did not look.

**The solution.** This plugin shows a few store counts for one window, without any data about people. For each number it says whether it was measured, for how many days, and from which source. A missing source is shown as "not available", never as zero.

**Example.** The shop manager opens the page for last week: 4 guide reads, 1 download, 1 paid order, coverage complete. The number of install attempts says "not available", because that source is not connected yet.

## Three steps
1. **Activate.** Install WooCommerce and this plugin on the store.
2. **Open.** Go to WooCommerce > Kat3x View Statistics: you see the last seven days.
3. **Read.** Check the coverage line before you compare two numbers.

## What it never does
It never shows a person, an address, a user, an order number or an amount, and it never connects to other websites.

## Limits
The numbers come from a snapshot that another part of the store prepares. This first release does not collect visits by itself: without the snapshot the page says "not available".
