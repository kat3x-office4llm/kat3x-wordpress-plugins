# KAT3X WordPress plugins

Open-source WordPress and WooCommerce plugins by KAT3X for the Office4LLM store. Each folder holds one plugin, exactly as it is in its tested release package.

## Plugins

| Plugin | What it does | Version | Folder |
|---|---|---|---|
| Kat3x Action Doctor | Read-only observations of Action Scheduler, WP-Cron and WooCommerce webhooks, with explicit evidence limits. | 0.1.2 | [kat3x-action-doctor](./kat3x-action-doctor/) |
| Kat3x Cart Check | Tests a cart in memory and explains price, coupon, tax and shipping step by step, with the source of each step. Creates no order. | 0.1.1 | [kat3x-cart-check](./kat3x-cart-check/) |
| Kat3x Catalog Guard | Compare product lists and read the store catalog without changing it. | 0.5.1 | [kat3x-catalog-guard](./kat3x-catalog-guard/) |
| Kat3x Guides Knowledge | Public guides of each plugin release, with sources and limits, readable as pages, search and four read-only queries. | 0.1.2 | [kat3x-guides-knowledge](./kat3x-guides-knowledge/) |
| Kat3x License Updates Bridge | Private views of your own rights, downloads and updates from authorized local sources. | 0.1.2 | [kat3x-license-updates-bridge](./kat3x-license-updates-bridge/) |
| Kat3x Localization Requests | Reads the published language registry, finds existing translations of products and guides, and shows the state of your own requests. | 0.1.1 | [kat3x-localization-requests](./kat3x-localization-requests/) |
| Kat3x Requests Board | Public board of moderated plugin requests for the store: search, read, compare and own requests; new requests stay off. | 0.1.1 | [kat3x-requests-board](./kat3x-requests-board/) |
| Kat3x Security Status Adapter | Read-only security status for the site administrator: protection state, alert counts and recommended human actions. | 0.1.1 | [kat3x-security-status-adapter](./kat3x-security-status-adapter/) |
| Kat3x SEO Coherence | Reads what your pages publish for search engines and assistants, and reports contradictions to the administrator. Changes nothing. | 0.1.4 | [kat3x-seo-coherence](./kat3x-seo-coherence/) |
| Kat3x Store Catalog | Public catalog of Kat3x plugins: which plugin solves which shop problem, with releases, facts with sources and proven compatibility. | 0.1.2 | [kat3x-store-catalog](./kat3x-store-catalog/) |
| Kat3x Store Demo | Lists synthetic product demos of the store and shows their approved public snapshots; live demo starts stay off until decided. | 0.1.1 | [kat3x-store-demo](./kat3x-store-demo/) |
| Kat3x Store GEO | Prepares an index of approved Store Catalog products for /llms.txt with review, publication receipts and older versions. | 0.1.3 | [kat3x-store-geo](./kat3x-store-geo/) |
| Kat3x Store Onboarding | Neutral connection steps, a check of the caller's own store session and a guided first task with a receipt check. | 0.1.1 | [kat3x-store-onboarding](./kat3x-store-onboarding/) |
| Kat3x View Statistics | Aggregated store statistics for the shop team: visits, guide reads, downloads, orders and first tasks, with no personal data. | 0.1.1 | [kat3x-view-statistics](./kat3x-view-statistics/) |

## Install

1. Download this repository with Code, Download ZIP, or copy the single plugin folder.
2. Put the plugin folder into wp-content/plugins on your site.
3. Activate it from the Plugins screen of WordPress.

## Requirements

Each plugin states its minimum WordPress and PHP versions in its own readme.txt. Plugins for stores also need WooCommerce.

## Release packages

| Plugin | Version | ZIP SHA-256 | License |
|---|---|---|---|
| kat3x-action-doctor | 0.1.2 | 476a709a97e222e9c58a82d693d9e353e25800d04a228c54bca738ad18a7e084 | GPL-2.0-or-later |
| kat3x-cart-check | 0.1.1 | a0560b264e90a0fec57def4d403c21067adda2c5dd675897d52e7c6221408cf0 | GPL-2.0-or-later |
| kat3x-catalog-guard | 0.5.1 | 2149027a9d42cb620e1cbcc14d0cc4b25b2e36fdb0490fe9908c1b926df9ea74 | GPL-2.0-or-later |
| kat3x-guides-knowledge | 0.1.2 | 302537255a76f6dc6fe2f652c9b02ca67bdba94272b95be35dfc00f66440e476 | GPL-2.0-or-later |
| kat3x-license-updates-bridge | 0.1.2 | f8e4c2ad596a8d75513f1a491f4c4080174160427c81836d150aed3690343c1a | GPL-2.0-or-later |
| kat3x-localization-requests | 0.1.1 | 039ad4c25d14f494b664720d440a4b94576b70874f2f7faaa49b5600beade571 | GPL-2.0-or-later |
| kat3x-requests-board | 0.1.1 | 803853b589c84838bb3a746c13b1cda4799f063393aac857990915057f2d42ea | GPL-2.0-or-later |
| kat3x-security-status-adapter | 0.1.1 | b2070ac65c186741a0f82c7f564787d998d475e33f2b814875351e7127c03309 | GPL-2.0-or-later |
| kat3x-seo-coherence | 0.1.4 | dd853332f94efeaf93d1d36a90520ca1fb74d2558375c8a868bee61a8bf39c4a | GPL-2.0-or-later |
| kat3x-store-catalog | 0.1.2 | b4c32c2f30d21eca220c87d3ac6cc50548e239f02be7220eab380bc39cc2dedf | GPL-2.0-or-later |
| kat3x-store-demo | 0.1.1 | 68d1e580446a16f9fc586759a7017b537e153177c9714128d8333d84a31e3ef3 | GPL-2.0-or-later |
| kat3x-store-geo | 0.1.3 | d2bb363652bfe1b00062c8251bd696a469eb867bc4454666b330de1730dba1c9 | GPL-2.0-or-later |
| kat3x-store-onboarding | 0.1.1 | 78fb1ab55b9d13251c7b630e241f9f47cfcb2f69e7e0fbaeeab5ec0df53290b0 | GPL-2.0-or-later |
| kat3x-view-statistics | 0.1.1 | b8c1790001ee44679f1d7cbee04b916f35823f06247e67bff06a978ffda40ed2 | GPL-2.0-or-later |

## License

Each plugin is released under the license shown in the table above.

## Contact

Website https://kat3x.com
LinkedIn https://www.linkedin.com/company/kat3x/
