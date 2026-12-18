=== Direct Payments for WooCommerce - Bank Transfer, Mobile Money, Crypto and Peer-to-Peer (P2P) Payments ===
Contributors: Digages, timleyi
Tags: payment gateway, woocommerce, crypto, mobile money, bank transfer
Requires at least: 5.0
Tested up to: 7.1
Stable tag: 3.0.1
Requires PHP: 7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html/


Accept bank transfers, mobile money, crypto, peer-to-peer payments and optional Stripe or Paystack payments in WooCommerce.

== Description ==
Let customers pay your business directly using bank accounts, mobile money, crypto wallets or peer-to-peer payment apps. Create a manual method, enter your account details and payment instructions, and decide where customers see them during checkout. Manual methods do not need gateway API keys. You can also connect Stripe or Paystack for automatic payments where the provider supports your store.

With Direct Payments for WooCommerce, you can accept payments via:
---------------------

* Bank Transfers - International & Local
* Mobile Money - MTN MoMo, M-Pesa, Airtel, Vodafone, and many more
* Crypto Payments - BTC, ETH, USDT, SOL, BNB, ADA, MATIC, and many more
* Peer-to-Peer (P2P) Platforms - Zelle, Venmo, PayPal, GCash, Cash App, Apple Pay, Monzo, Google Pay, Payoneer, Skrill, Paytm, Monzo, Wise, and many more
* QR Codes

Unlock all features with [Pro Version](https://digages.com/direct-payments-for-woocommerce/)

[Demo Direct Payments](https://digages.com/demo/) | [Free vs PRO](https://digages.com/direct-payments-for-woocommerce/free-vs-pro/)

Why use Direct Payments for WooCommerce?
---------------------

* **Any Payment Method**: Let your customers pay with their preferred options — bank transfers, mobile money, crypto or P2P platforms.
* **Manual payments without a plugin transaction fee.** Your bank, wallet, or payment provider may charge its own fees. Stripe and Paystack have separate provider fees.
* **Guided setup.** Configure the store and add payment methods in the setup wizard. Connect a provider account only if you enable an automatic gateway.
* **Choose how payments are confirmed.** Review manual payment evidence in WooCommerce or let a connected gateway verify automatic payments.
* **Checkout selection.** Save multiple manual payment methods in either edition. Free lets you choose one for Direct Payments checkout. Pro lets you offer several.
* **Geo-Currency**: Improve checkout experience by automatically showing payment methods available in the customer’s location.
* **Multiple Currencies [PRO]**: Sell globally with multi-currency support, with exchange rates set automatically or updated manually for full control.
* **Instant Payment Alert Notifications**: Receive alerts to your Telegram and email for every payment, enabling you to manage transactions in real time.
* **Simple Dashboard Management**: Confirm or cancel payments directly from your WordPress dashboard.
* **Payment Timeline**: Give customers and store staff a clear, timestamped history of payment instructions, submitted evidence, reviews, confirmations, status changes, and refunds.
* **Popup customization.** Preview colors, control the checkout timer and set what happens when the popup closes or a payment expires. Pro also lets you set the timer duration.
* **Email Payment Confirmation [PRO]**: Easily confirm or cancel payments via email without logging in.
* **Translation Ready**: Fully compatible with translation plugins like [Loco Translate](https://wordpress.org/plugins/loco-translate/), making it easy to use in any language.
* **Premium Support [PRO]**: Create support tickets and get fast, prioritized assistance to resolve any issues quickly.

= Using the payment library in 3.0 =
Open **WooCommerce > Settings > Payments > Direct Payments > Payment Methods** and choose **Add new**. Search for a template, filter the library by category or country, or start with a blank method. Review the account fields and instructions before saving. Templates fill in starting details for the editor. Listing a template does not connect a provider account.

Use the **Options** tab to choose a **Checkout logo** and a separate **Popup Logo**. Select a logo from the library or use the WordPress Media Library to select or upload your own image. Use the **QR Code** tab to select a scannable image for a manual payment method.

**📄 Quick Guides**
---------------------
* [How to Add Zelle Payment Option to WooCommerce](https://digages.com/article/how-to-add-zelle-payment-option-to-woocommerce/)
* [How to Accept QR Code Payments on WooCommerce](https://digages.com/article/how-to-accept-qr-code-payments-on-woocommerce/)
* [How to Accept Crypto Payments on Woocommerce](https://digages.com/article/how-to-accept-crypto-payments-on-woocommerce/)
* [How to Accept Peer-to-Peer (P2P) Payments on WooCommerce](https://digages.com/article/how-to-accept-peer-to-peer-p2p-payments-on-woocommerce/)
* [How to Accept Mobile Money Payments on Woocommerce](https://digages.com/article/how-to-accept-mobile-money-payments-on-woocommerce/)
* [How to Accept Bank Transfer Payments on WooCommerce](https://digages.com/article/how-to-accept-bank-transfer-payments-on-woocommerce/)

Read more on our [documentation](https://digages.com/docs/)



**What's Next?:**
---------------------
If you like this plugin, then consider checking out our other plugins:

* [Direct Payments for WooCommerce - Bank Transfer, Mobile Money, Crypto and Peer-to-Peer (P2P) Payments](https://wordpress.org/plugins/direct-payments-for-woocommerce/)

* [Direct Payments WP - Receive Payments with Forms](https://wordpress.org/plugins/direct-payments-wp/)

* [Direct Invoices - Invoicing & Payment Requests for WordPress](https://wordpress.org/plugins/digages-direct-invoices/)

* [Engraver for WooCommerce - Personalize and Customize WooCommerce Products](https://wordpress.org/plugins/digages-engraver/)

* [APL – Auto-Pickup Locations for WooCommerce](https://wordpress.org/plugins/auto-pickup-locations-for-woocommerce/)

* [Digages Role Manager - User Roles & Permissions](https://wordpress.org/plugins/digages-role-manager/)

* [SVG Editor: Upload & Change Colors](https://wordpress.org/plugins/svg-editor/)

* [Digages Website Monitor](https://wordpress.org/plugins/digages-website-monitor/)

* [Digages Restock Alert](https://wordpress.org/plugins/digages-restock-alert/)



== Translations ==

The plugin uses standard WordPress translation APIs for PHP and JavaScript. It includes 38 locale packs matching the supported locales documented in languages/README.md. Choose the site language in Settings > General or the admin language in your WordPress user profile.

Bundled translations are machine generated and should be reviewed by fluent speakers before public release. Missing or unsafe translations fall back to English. Saved merchant wording and account data are preserved. Regional locales share base-language translations, and English locales use source English. Translation files do not automatically add approved languages to the WordPress.org plugin listing.

== Installation ==
WooCommerce must be installed and active.

= Install the Free edition =
1. Go to **Plugins > Add New Plugin** in WordPress.
2. Search for **Direct Payments for WooCommerce**, then select **Install Now** and **Activate**.
3. For manual installation, use **Plugins > Add New Plugin > Upload Plugin** and select the Free plugin ZIP.


= Configure payments =
1. Go to **WooCommerce > Settings > Payments** and open **Direct Payments for WooCommerce**.
2. Add or edit your methods under **Payment Methods**, then choose which manual methods are available in **Checkout Payment Methods** under **General**.
3. Enable Direct Payments, save your settings and test checkout. If you enable Stripe or Paystack, configure the provider and run a test payment before switching it to live mode.
4. Use **Customize** to preview colors and set the close or expiration behavior. Use **Messages** to edit the customer's payment text.

See the [knowledge base](https://digages.com/docs/) for setup guides.

== Frequently Asked Questions ==

= What payment methods are supported? =
Create manual methods for bank transfers, mobile money, crypto and peer-to-peer platforms. The template library includes examples such as M-Pesa, MTN MoMo, Zelle, PayPal and USDT. Stripe and Paystack are optional automatic gateways. Availability depends on your provider account, the store currency and country settings.

= Can I save more than one method in Free? =
Yes. Save multiple manual methods in the Payment Methods library. Free lets you select one for the Direct Payments checkout option. Pro lets you make multiple manual methods available at once.

= What does Pro add to the payment editor? =
Pro supports fixed or percentage fees per method, custom QR display options, QR payment links and a custom popup timer duration. It also includes other Pro features such as multi-currency settings and approval actions from payment emails. See the [Free and Pro comparison](https://digages.com/direct-payments-for-woocommerce/free-vs-pro/).

= Can I customize the popup? =
Yes. Go to **Customize** to preview colors, show or hide the countdown, and choose separate close and expiration actions. To restore the default #222222 accent and other default colors, use **Reset to default** and save. Edit customer-facing labels and status text under **Messages**.

= What happens when a customer cancels the popup? =
That depends on the configured action. With **Cancel order and restore cart**, the customer is asked to confirm. If they proceed and the order is still unpaid, its items are returned to the cart. Other actions can show an exit confirmation or simply close the popup.

= Where do the templates and logos come from? =
Direct Payments fetches the public [template catalog](https://pub.digages.com/wp-json/dpwp-library/v1/catalog) and [logo catalog](https://pub.digages.com/wp-json/dpwp-library/v1/logos) from Digages. The editor can refresh stale catalog data when it opens. A temporary connection problem leaves the last valid catalog in place, and the plugin includes a starter library for an installation that has never connected.

== Screenshots ==

1. The payment screen for PC & Tablet
2. The payment screen for Mobile
3. Direct Payments on your website Checkout
4. Direct Payments dashboard
5. Direct Payments confirmation page

== Changelog ==

= 3.0.1 =
* Fit square QR images in the popup and refine the popup icons and hover colors.
* Added separate popup button background and text colors for the main and Change buttons.
* Corrected the Customize page title.
* Added Light and Dark popup icons and a separate Button Color setting in Free and Pro.
* Linked Copy and Change borders to Stroke Color. Change now uses a translucent white background.
* Linked the selected payment method background to Background color and primary button labels to Text Color.
* Expanded the live preview to cover account switching and QR controls.

= 3.0.0 =
* Added Stripe and Paystack as optional WooCommerce payment gateways with test and live modes.
* Added gateway support for classic and block checkout, including webhook payment verification.
* Redesigned the payment method editor with searchable templates, category filters, country filters and pagination.
* Improved the setup wizard with a unified payment editor and responsive progress indicators.
* Updated hosted template and logo libraries with improved caching and fallback support.
* Added separate checkout and popup logo settings.
* Integrated the WordPress Media Library for logo and QR image selection.
* Rebuilt the checkout payment method selector.
* Added more control over how manual payment methods appear at checkout.
* Moved popup appearance settings to Customize, with live preview and reset options.
* Added configurable popup closing and payment expiration actions.
* Improved the customer payment popup with a loading spinner, live countdown and updated messaging.
* Expanded customer-facing message customization.


= 2.6.9 =
* Align payment popups, account editors and setup wizard with the current design.
* Use the complete payment-method editor throughout setup.


= 2.6.8 =
* Added a payment-popup message when payment instructions are unavailable, using the standard popup width and styling.
* Added an admin warning when Direct Payments is enabled without any selected payment details.
* Updated the empty-payment messages and added a Select Payment Method link that scrolls to the checkout payment-method selector.
* Moved the Direct Payments and Refunds headers above setup widgets and notices, with wrapping navigation on mobile.
* Fixed delayed popup controls by binding payment handlers during the existing document-ready callback.


= 2.6.7 =
* Fixed the Free payment popup to match Pro. Clicking the close icon now opens a confirmation with Keep paying and Cancel payment options.
* Removed the separate Cancel checkout and return to cart button from the payment popup.

= 2.6.6 =
* Fixed premature order expiry by measuring the cleanup window from payment submission. Older orders use their most recent update when the submission time is unavailable.
* Removed the extra new-order email request from checkout and prevented overlapping customer and admin cancellation notices from going to the same billing address.
* Added a confirmation step to the Confirm and Cancel links in payment emails.
* Fixed the payment popup close button on smaller screens and added safe defaults for older payment methods. Customers can submit payment details or cancel an unpaid checkout and return items to the cart.

= 2.6.5 =
* Removed the duplicate new-order email request from checkout.

= 2.6.4 =
* Fixed: Repeated timeout emails when unpaid orders reach the configured expiry limit.
* Fixed: Overlapping workflow requests and status cycles could repeatedly process the same order.
* Fixed: Timeout checks now use UTC and protect paid orders from automatic expiry.


= 2.6.3 =
* Added: WordPress translation support, PHP and JavaScript translation templates, and 38 bundled locale packs (admin review recommended).
* Fixed: Duplicate customer order emails after submitting direct payment details.
* Added: WordPress Visual/Text editors for checkout payment descriptions in gateway settings and the Add/Edit Payment Method Options tab.
* Fixed: Custom Change Payment messages are preserved when switching payment methods.

= 2.6.2 =
* Fixed: Separately displayed payment methods are now registered as individual WooCommerce gateways for compatibility with payment-method rules plugins.

= 2.6.1 = 
* Added: Customer and merchant Payment Timeline with secure event tracking and audit history.
* Added: Payment Timeline enable/disable and automatic log-retention controls in Preferences.
* Fixed: Direct Payments stock is now restored reliably when orders are cancelled or abandoned.

= 2.6.0 = 
* Added: Checkout Icons
* Added: Separate payment method at checkout
* Added: Improved WP admin direct payment admin
* Improved: Customer receipt system
* Added: Payment Method templates
* Improved: WooCommerce Compatibility
* Added: Abandoned Payment Recovery.
 
= 2.5.8 =
* Fixed: Minor bug fixes.

= 2.5.7 =
* Added: Customer refund account details
* Added: Partial and full refund records
* Added: Refund reference number
* Added: Admin refund-proof upload
* Added: “Refund sent” customer email
* Added: Staff notes
* Added: Refund approval roles
* Added: Refund status timeline
* Added: Outstanding refund dashboard

= 2.5.6 =
* Fixed: Minor bug fixes.
* Improved: Minor update.

= 2.5.5 =
* Fixed: Minor bug fixes.
* Added: Customer Payment Center
* Added: A Direct Payments section under WooCommerce My Account where customers can:
* Added: View pending direct-payment orders
* Added: Reopen payment instructions
* Added: Change payment method before paying
* Added: Upload or replace proof
* Added: Enter a transaction reference
* Added: See confirmation status
* Added: Download a payment receipt
* Added: Contact the Admin about a payment


= 2.5.4 =
* Added: Feature to customize customer payment method details.
*Fixed: Admin email payment amount duplicate values

= 2.5.3 =
* Security: Require WooCommerce order ownership or matching order key before payment confirmation, proof upload, email resend, and cancel/restore actions.
* Security: Removed logged-out access from admin order confirm/cancel/detail AJAX actions.
* Credit: Thanks to Pedro Pinho for reporting the authorization issue.

= 2.5.2 =
* Improved: Minor update.

= 2.5.1 =
* Improved: Minor update.

= 2.5.0 =
* Improved: Minor update.

= 2.4.9.1 =
* Improved: Minor update.

= 2.4.9 =
* Improved: Minor update.

= 2.4.8 =
* Improved: Minor update.

= 2.4.6 =
* Improved: Minor update.

= 2.4.5 =
* Improved: Minor update.

= 2.4.4 =
* Added: Multiple admin email notification receivers.

= 2.4.3 =
* Improved: Minor update.

= 2.4.2 =
* Improved: Minor update.

= 2.4.1 =
* Improved: Minor update.

= 2.4.0 =
* Added: Workflow settings tab.
* Added: WadSow AI option to general settings.

= 2.3.6 =
* Improved: Minor update.

= 2.3.5 =
* Improved: Minor update.

= 2.3.4 =
* Improved: Minor update.

= 2.3.2 =
* Added: live with Analytics.
* Added: Test Payments.

= 2.3.1 =
* Improved: Minor update.

= 2.3.0 =
* Added: QR Code feature to the payment methods.

= 2.2.4 =
* Improved: Compatibility with Loco Translate.

= 2.2.3 =
* Added: Telegram notifications for payment alerts.

= 2.2.2 =
* Improved: Made currency switcher optional.

= 2.2.1 =
* Fixed: Minor bug fix.

= 2.2.0 =
* Added: Multi-currency support.
* Added: Geo-based currency detection.
* Added: Fiat currency auto conversion.
* Added: Crypto currency auto conversion.
* Improved: Minor performance improvements.

= 2.1.4 =
* Improved: Minor performance improvements.

= 2.1.3 =
* Added: Messages tab to customize success message heading and description.
* Added: Option to make payment proof upload optional.
* Improved: Compatibility and performance.

= 2.1.1 =
* Fixed: Minor bug fix.

= 2.1.0 =
* Fixed: Minor bug fix.

= 2.0.9 =
* Fixed: Minor bug fix.

= 2.0.8 =
* Fixed: Minor bug fix.

= 2.0.7 =
* Fixed: Minor CSS bug.

= 2.0.6 =
* Fixed: Minor CSS bug.

= 2.0.5 =
* Fixed: General bug fixes.

= 2.0.4 =
* Fixed: General bug fixes.

= 2.0.3 =
* Added: Routing Number field to Bank Transfer payment option.

= 2.0.2 =
* Fixed: Payment popup issue.

= 2.0.1 =
* Fixed: Payment popup issue.

= 2.0.0 =
* Added: Help Center with popular guides and articles.
* Added: Setup Wizard for easier onboarding.
* Added: Widgets to guide admin on next steps after payments.
* Improved: Compatibility with popular WordPress themes.

= 1.5.6 =
* Improved: Minor update.

= 1.5.5 =
* Improved: Compatibility with other plugins.

= 1.5.4 =
* Fixed: Checkout page theme compatibility issues.

= 1.5.3 =
* Fixed: Frontend popup issue.

= 1.5.2 =
* Improved: Minor changes.

= 1.5.1 =
* Fixed: Theme compatibility issues.

= 1.5.0 =
* Added: Cryptocurrency payment option.
* Added: Email screenshot attachment.
* Fixed: Popup theme compatibility issues.

= 1.0.8 =
* Fixed: Account number overflow in frontend payment popup.
* Fixed: Payment details pagination.
* Fixed: Theme compatibility issues.

= 1.0.7 =
* Fixed: PHP error on website accent characters.

= 1.0.6 =
* Fixed: Frontend payment popup not responding on mobile on first try.

= 1.0.5 =
* Fixed: Nonce verification error in Admin general settings.

= 1.0.4 =
* Fixed: Payment options not clickable on mobile version of payment popup.

= 1.0.3 =
* Fixed: Redirect issues in frontend popup after screenshot upload on customized checkout pages.

= 1.0.2 =
* Improved: Direct Payments page counter and status colors.
* Improved: Empty state text (“No payments found”).
* Changed: Payment method selection logic in free version (only one option allowed).
* Changed: Upgrade box text and moved it under payment methods section in settings.
* Added: Target="_blank" to all external links.

= 1.0.1 =
* Fixed: Nonce verification error in General settings when Pro version installed.
* Fixed: Spelling error in P2P email (Plaftform → Platform).
* Fixed: Cancel icon in payment popup.
* Fixed: Order confirm/cancel email issue.
* Added: Currency & comma in email subject.
* Added: Countdown (5–0) in payment popup.

= 1.0.0 =
* Initial release of Direct Payments for WooCommerce.


== Upgrade Notice ==

= 3.0.1 =
Choose Light or Dark popup icons and set the main button background independently of the accent.

= 3.0.0 =
Upgrade for the refreshed checkout and setup wizard, expanded template and logo libraries, optional Stripe and Paystack gateways, and new popup controls. Free can save multiple manual methods and select one for Direct Payments checkout.

= 2.6.8 =
Upgrade for clear missing-payment-details messages and admin headers above notices on desktop and mobile.

= 2.6.7 =
Upgrade to restore the payment popup close confirmation and remove the separate cancel checkout button.

= 2.6.6 =
Upgrade to fix unresponsive checkout controls, prevent duplicate new-order emails from the popup, and require confirmation before payment email links can change an order.

= 2.6.4 =
Upgrade to prevent repeated timeout emails and repeated expiry processing for unpaid orders. Includes workflow concurrency guards and UTC timeout checks.

= 2.6.3 =
Upgrade to prevent duplicate customer order emails and edit checkout payment descriptions with WordPress Visual/Text editors.
 