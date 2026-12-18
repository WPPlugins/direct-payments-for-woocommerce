# WooCommerce presentation adapters

These scoped assets adapt the WP plugin's visual designs to the WooCommerce UI. They retain the existing markup identifiers, AJAX actions, nonces, account settings, checkout flow and feature limits. No WP plugin is required at runtime.

- `checkout.css` / `checkout.js`: the 216px method sidebar, 456px details panel, proof and success states. The adapter reads the existing order context and observes checkout replacements; it never creates, prices, submits or cancels an order.
- `methods.css` / `methods.js` and `method-chooser.php`: centered method chooser, search/filter/pagination, then the existing Details / QR / Options editor. Preset buttons still use the existing account-type limit and save handlers.
- `logos.css` / `logos.js` and `logo-library.php`: bundled artwork picker with search, country filtering, preview, and compact pagination. Selection updates the existing `checkout_logo` input through the original image-field renderer; the account save handler remains unchanged. No unverified author metadata is invented.
- `wizard.css` / `wizard.js`: full-page wizard layout and progress navigation around the existing WooCommerce steps. No step, setting, feature, license control or consent handler is removed.

Stripe and Paystack are not added to this plugin. Backend payment handling remains outside this presentation module.

The chooser and account editors follow the reference two-column layout. The frontend account picker and cancellation screen retain their original selection and cart-restoration handlers. WooCommerce-specific settings remain available even where the WP reference has different product features.

The setup wizard reuses the complete Payment Methods editor (Details, QR Code, Options). Its scoped action menus avoid duplicate legacy IDs. WordPress jQuery is retained so select widgets survive. WooCommerce release: 3.0.0.
