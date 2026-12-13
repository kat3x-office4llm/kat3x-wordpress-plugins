# Kat3x Localization Requests · 0.1.1

**The problem.** A customer wants to read a plugin or a guide of the store in their own language. They do not know whether a checked translation already exists, and they should never get a quick machine translation that nobody has checked.

**The solution.** This plugin, on the store, lists the languages the store supports and tells whether a checked translation exists for a plugin release or a public guide. When the language is missing, it says so and names the fallback language. A signed-in customer can also preview a request for a new language and follow the state of their own requests.

**Example.** A customer asks the chat "is the guide SYN-G01 available in Korean?". The chat asks the store and gets the answer "not available, you can read it in English". The customer then sees in the preview that nothing exists yet and that sending a request is not possible in this version.

## Three steps
1. **Activate.** Install WooCommerce and this plugin on the store.
2. **Check.** Open WooCommerce > Kat3x Localization Requests: it shows which parts of the store are connected.
3. **Try.** Ask the chat in which languages a plugin or a guide can be read.

## What it never does
It never translates, never checks text and never delivers files. It never shows the private guides of one customer to another customer or to visitors.

## Limits
Sending a new language request is not enabled in this version. The language list, the catalogue and the translations come from other parts of the store: when one is missing, the answer says so.
