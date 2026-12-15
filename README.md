# Affiliate Engine

**Self-hosted affiliate management for WooCommerce.**

![Version](https://img.shields.io/badge/version-1.3.1-blue) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4) ![WooCommerce](https://img.shields.io/badge/WooCommerce-6.0%2B-96588a) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

[![Buy Me a Coffee](https://img.shields.io/badge/Buy%20Me%20a%20Coffee-FFDD00?style=for-the-badge&logo=buymeacoffee&logoColor=black)](https://buymeacoffee.com/inkorithm53)

Developed by **Sourabh Singh**.

Affiliate Engine adds a referral program to a WooCommerce store using its existing customer accounts. Store owners can track referral clicks, attribute orders, calculate commissions, review affiliates and record payouts without a separate affiliate platform. It does not send money or connect to payment provider APIs.

## Screenshots

**Display disclaimer:** These screenshots are for demonstration purposes. The actual appearance, layout, colors, typography and visible information may vary depending on your WordPress theme, WooCommerce templates, plugin settings, device, custom styling and the data you provide.

### Screenshot 1

![Affiliate Engine screenshot 1](screenshots/Screenshot%202026-12-15%20121557.png)

### Screenshot 2

![Affiliate Engine screenshot 2](screenshots/Screenshot%202026-12-15%20121641.png)

### Screenshot 3

![Affiliate Engine screenshot 3](screenshots/Screenshot%202026-12-15%20121652.png)

### Screenshot 4

![Affiliate Engine screenshot 4](screenshots/Screenshot%202026-12-15%20121730.png)

### Screenshot 5

![Affiliate Engine screenshot 5](screenshots/Screenshot%202026-12-15%20121748.png)

### Screenshot 6

![Affiliate Engine screenshot 6](screenshots/Screenshot%202026-12-15%20121754.png)

### Screenshot 7

![Affiliate Engine screenshot 7](screenshots/Screenshot%202026-12-15%20121939.png)

### Screenshot 8

![Affiliate Engine screenshot 8](screenshots/Screenshot%202026-12-15%20122009.png)

### Screenshot 9

![Affiliate Engine screenshot 9](screenshots/Screenshot%202026-12-15%20122044.png)

### Screenshot 10

![Affiliate Engine screenshot 10](screenshots/Screenshot%202026-12-15%20122630.png)

### Screenshot 11

![Affiliate Engine screenshot 11](screenshots/Screenshot%202026-12-15%20123447.png)

## Features

- Affiliate application, manual approval or optional auto-approval.
- Unique referral links (`?ref=CODE`) and configurable cookie duration.
- Product-specific affiliate links for logged-in, approved affiliates, plus Copy Link and Share Link controls on product pages and the dashboard.
- Referral click tracking and WooCommerce order attribution hooks for classic and block checkout.
- Configurable commission rate, individual overrides, and processing/completed order triggers.
- Optional tax-inclusive price adjustment for stores that embed GST in prices rather than using WooCommerce tax settings.
- Affiliate dashboard: clicks, referred orders, pending, approved and paid commissions.
- Editable UPI, PayPal and bank transfer payout destinations.
- Admin affiliate and commission management with manual payment recording.
- Application and approval emails via WordPress mail.
- Optional WhatsApp channel QR code and link.

## Payout methods

| Method | Details collected |
|---|---|
| UPI | UPI ID and mobile number |
| PayPal | PayPal email address; mobile optional |
| Bank transfer | Beneficiary name, bank name, bank country, account number or IBAN, routing/IFSC/sort/branch code and SWIFT/BIC where applicable; mobile optional |

Affiliates choose one preferred method during application and may edit it while pending or active. Switching methods clears the previous destination. Only the selected method is validated and saved. Format validation is not account ownership verification. Store owners must check that a chosen method is available in their jurisdiction and obtain any additional bank-specific information required before paying.

The admin Affiliates screen shows expandable payout details; the Commissions screen shows the current preferred method. Send payment independently, confirm it succeeded, then mark the approved commission paid. No automated transfers, PayPal API integration, bank verification, currency conversion or payment gateway credentials are involved. The existing minimum payout setting is informational only.

## Requirements

- WordPress 6.0 or later (declared minimum).
- WooCommerce 6.0 or later (declared minimum), installed and active.
- PHP 7.4 or later.
- MySQL or MariaDB through WordPress.
- HTTPS and private, uncached affiliate pages for handling payout information.

These minimum versions are inherited from the original plugin; this update has not been integration-tested against every supported version.

## Installation

1. Download `affiliate-engine.zip` from the repository's Releases page when published.
2. In WordPress, go to Plugins > Add New Plugin > Upload Plugin.
3. Upload and activate the ZIP. Ensure WooCommerce is active.
4. Open **Affiliate Engine > Settings** and configure commission rate, order trigger, cookie duration and optional post-application redirect.
5. Create an affiliate application page containing `[affiliate_registration]`.
6. Create an affiliate dashboard page containing `[affiliate_dashboard]`.
7. Exclude both pages and all personalized affiliate content from page/CDN caches. Test as an affiliate and as a different account before public use.
8. Approve applicants in **Affiliate Engine > Affiliates** and manage commissions in **Affiliate Engine > Commissions**.

For upgrades from 1.2.0 or earlier, back up the database and plugin first. The plugin adds new payout columns with WordPress dbDelta; existing UPI records default to UPI and retain their previous ID/mobile. Existing configured redirect URLs are retained. New installations default to staying on the application page. Test migration on staging before updating a live site.

## Product sharing

On single product pages, approved affiliates see a personal product referral link in the WooCommerce product summary, after the short description and before the add-to-cart area in standard classic templates. A secondary classic hook and a product-summary block filter provide fallback placement; custom themes may omit these hooks. If the section is missing, add `[affiliate_product_link]` to the single-product template using a shortcode block/widget. The shortcode renders only on a published product page for an active affiliate and suppresses duplicate output. The dashboard retains its store-wide referral URL. Both sections offer Copy Link, native device sharing where supported, and WhatsApp/email fallback links. HTTPS is recommended for clipboard and native sharing support.

Exclude logged-in product pages from page/CDN caching and purge existing caches after upgrading. The plugin sends no-cache headers for logged-in product requests, but upstream caches can bypass PHP. Test with two different affiliates, a pending affiliate and a logged-out visitor before deployment.

## Technology

PHP, WordPress Plugin API, WooCommerce order APIs, MySQL/MariaDB, HTML, CSS and vanilla JavaScript. Three custom database tables (using your site's actual prefix): `ae_affiliates`, `ae_clicks`, `ae_commissions`. No bundled third-party framework or external payout API.

## Privacy and security

Payout destinations are stored in the WordPress database in readable form, not separately encrypted. The affiliate's own authenticated forms and users with the `manage_woocommerce` capability (including applicable shop managers) can access the details. Payout details are not included in application notification emails. Use HTTPS, restrict administrative access, protect backups and database credentials, and avoid recording sensitive form submissions in logs. Configure cache exclusions independently of the plugin's no-cache headers; page builders and upstream caches may bypass them. Never ask for passwords, card security codes, PINs or OTPs. Referral tracking uses a cookie and stores a salted IP hash and landing URL; disclose this in the site's privacy/cookie notice, implement consent where required and establish retention/deletion procedures. No built-in privacy export/erasure workflow is provided.

## Known limitations

- Manual payouts only; no transaction reconciliation or payout history snapshots of bank destinations.
- Commission subtotal is before discounts; pending commissions are cancelled on full cancellation/refund, but approved/paid commissions and partial refunds require manual reconciliation.
- No currency-specific commission ledger, currency conversion, automated payout threshold or comprehensive fraud detection.
- No atomic uniqueness constraint for concurrent commission creation; review for duplicate commissions before payment.
- Payout details are format-checked, not verified by banks or PayPal.
- No live WordPress/WooCommerce integration testing or independent security audit for this update. Treat 1.3.1 as a testing release until validated on staging.

## Development and contribution

Report reproducible issues with WordPress, WooCommerce and PHP versions, without posting personal or payout data. A standalone PHP validation smoke test is available in `tests/` and uses minimal WordPress stubs; it does not replace integration testing.

## Support

If this project is useful, star the repository, report bugs or [support development on Buy Me a Coffee](https://buymeacoffee.com/inkorithm53).

## License

GPL-2.0-or-later, as declared by the original plugin's readme. See [LICENSE](LICENSE) for the GPL version 2 text. You may redistribute or modify this program under the terms of GPL version 2 or (at your option) any later version.
