=== Affiliate Engine ===
Contributors: sksingh
Tags: affiliate, woocommerce, referral, commission
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, self-hosted affiliate program for WooCommerce. No monthly fees, no third-party platform.

== Description ==

Affiliate Engine adds a complete referral program to your WooCommerce store:

* Customers apply to become affiliates from the front end, selecting UPI, PayPal or bank transfer and submitting the corresponding payout details so you know where to send their payout.
* On a successful application they're redirected to a URL you configure (with a confirmation message), and receive a confirmation email; you get an email too.
* Each approved affiliate gets a unique referral link in the form `yoursite.com/?ref=CODE`.
* Visits through that link are tracked and attributed via a cookie (default 30 days).
* Commissions are calculated automatically when a referred order reaches your chosen status.
* You approve affiliates, can set a custom commission rate per affiliate, and approve or mark commissions as paid from the WordPress admin. Approved affiliates get an email with their referral link.
* Affiliates get a front-end dashboard showing their link, clicks, referred orders, earnings broken down by pending / approved / paid, their payout details (editable), and a QR code to join your WhatsApp affiliate channel (optional, set under Settings).

Commission is calculated on the order subtotal (shipping and tax are excluded) using either the site-wide rate or that affiliate's own override.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or go to Plugins > Add New > Upload Plugin and upload the zip.
2. Activate the plugin. WooCommerce must already be installed and active.
3. Go to **Affiliate Engine > Settings** and set your commission rate, cookie duration, and which order status should trigger a commission.
4. Create a page (e.g. "Become an Affiliate") with the shortcode `[affiliate_registration]`.
5. Create a page (e.g. "My Affiliate Dashboard") with the shortcode `[affiliate_dashboard]`.
6. As applications come in, approve them under **Affiliate Engine > Affiliates**.
7. As referred orders reach the trigger status, commissions appear under **Affiliate Engine > Commissions** for you to approve and mark paid once you've sent the money (bank transfer, UPI, PayPal, however you pay affiliates — the plugin doesn't process payouts itself, it just tracks them).

== Frequently Asked Questions ==

= Does this create WordPress user accounts for affiliates? =
No — anyone with an existing customer/user account on your site can apply. There's no separate affiliate login system to maintain.

= Can I give one affiliate a better rate than the rest? =
Yes, set a per-affiliate override on the Affiliates page. Leave it blank to use the site-wide default.

= What happens if an order is refunded or cancelled? =
Any pending commission tied to that order is automatically marked cancelled.

= Does this work with the WooCommerce block-based checkout? =
Yes, order attribution hooks into both the classic and block (Store API) checkout flows.

== Changelog ==

= 1.3.1 =
* Adds product-specific referral links for logged-in active affiliates.
* Adds Copy Link and Share Link to product pages and the affiliate dashboard, with WhatsApp and email fallbacks.
* Adds [affiliate_product_link] shortcode for custom product templates and no-cache headers for logged-in product pages.
* No database schema change.

= 1.3.0 =
* Adds PayPal email and international bank transfer details alongside UPI.
* Method-specific validation, editable destinations and admin payout detail display.
* Existing UPI details retained through database upgrade.
* Payout destinations excluded from notification emails; payouts remain manual.
* Removes hardcoded external post-application redirect for new installs.
* Updates author metadata and handles order objects from block checkout.

= 1.2.0 =
* New Settings field: "GST included in your prices (%)". If you bake GST into product prices yourself instead of using WooCommerce's own tax system, set your rate here so commission is calculated on the price excluding GST, not on top of it.

= 1.1.0 =
* Application form now collects UPI ID and mobile number, validated before submission.
* Successful application redirects to a configurable URL with a visible confirmation message (instead of a silent redirect back to the same page).
* Email notifications: admin alert on new application, applicant receipt, and an approval email with the affiliate's referral link.
* Affiliates page in admin now shows each affiliate's UPI ID and mobile number.
* Affiliates can edit their payout details from the dashboard (or while their application is pending).
* Settings page can upload a WhatsApp channel QR code (and an optional link), shown on the affiliate dashboard.
* Existing installs upgrade their database schema automatically, no need to deactivate/reactivate.

= 1.0.0 =
* Initial release: referral tracking, commission calculation, affiliate dashboard, admin management.
