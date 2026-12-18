<?php if (!defined('ABSPATH')) { exit; } ?>
<dialog id="woodp-logo-library" class="dpwp-logo-library woodp-logo-library" aria-labelledby="woodp-logo-library-title">
    <header>
        <h2 id="woodp-logo-library-title"><?php esc_html_e('Logo Library','direct-payments-for-woocommerce'); ?></h2>
        <select multiple data-logo-country data-woodp-logo-country aria-label="<?php esc_attr_e('Logo country','direct-payments-for-woocommerce'); ?>">
            <option value="" selected><?php esc_html_e('All Countries','direct-payments-for-woocommerce'); ?></option>
            <?php foreach(($countries ?? WC()->countries->get_countries()) as $code=>$label): ?><option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?>
        </select>
        <label><i class="ph ph-magnifying-glass" aria-hidden="true"></i><input type="search" data-logo-search data-woodp-logo-search placeholder="<?php esc_attr_e('Search company','direct-payments-for-woocommerce'); ?>" aria-label="<?php esc_attr_e('Search company','direct-payments-for-woocommerce'); ?>"></label>
        <button type="button" class="dpwp-logo-library-close" data-woodp-logo-close aria-label="<?php esc_attr_e('Close Logo Library','direct-payments-for-woocommerce'); ?>"><i class="ph ph-x" aria-hidden="true"></i></button>
    </header>
    <div class="dpwp-logo-library-body">
        <div data-logo-grid data-woodp-logo-grid></div>
        <p data-logo-empty data-woodp-logo-empty hidden><?php esc_html_e('No logos match your search.','direct-payments-for-woocommerce'); ?></p>
    </div>
    <div data-logo-selection class="woodp-logo-selection" hidden>
        <img alt="" data-logo-preview data-woodp-logo-preview>
        <div class="dpwp-logo-details">
            <div class="dpwp-logo-details-title"><strong data-logo-name data-woodp-logo-name></strong><i class="ph ph-info" data-logo-info aria-label="<?php esc_attr_e('Logo information','direct-payments-for-woocommerce'); ?>"></i></div>
            <div class="dpwp-logo-details-meta"><span data-logo-dimensions data-woodp-logo-dimensions hidden></span><span class="dpwp-logo-meta-divider" data-logo-meta-divider hidden aria-hidden="true">|</span><span data-logo-attribution hidden><?php esc_html_e('by','direct-payments-for-woocommerce'); ?> <a data-logo-author target="_blank" rel="noopener noreferrer"></a></span><svg data-logo-verified hidden viewBox="0 0 20 20" role="img" aria-label="<?php esc_attr_e('Verified publisher','direct-payments-for-woocommerce'); ?>"><path fill="#1677ff" d="M10 0l2.2 2 3-.1.9 2.9L18.6 6l-.5 3 1.4 2.7-2.1 2.1-.4 3-3 .6L11.7 20 9 18.6l-3 .5-1.3-2.7-2.9-.9.1-3L0 10l2-2.2-.1-3 2.9-.9L6 1.4l3 .5z"/><path fill="none" stroke="#fff" stroke-width="1.7" d="M6 10l2.5 2.5L14 7"/></svg></div>
        </div>
        <select data-logo-library-placement data-no-enhance aria-label="<?php esc_attr_e('Logo placement','direct-payments-for-woocommerce'); ?>">
            <option value="checkout"><?php esc_html_e('Popup Logo','direct-payments-for-woocommerce'); ?></option>
            <option value="default"><?php esc_html_e('Checkout logo','direct-payments-for-woocommerce'); ?></option>
        </select>
        <button type="button" class="button button-primary" data-logo-use data-woodp-logo-use><?php esc_html_e('Use','direct-payments-for-woocommerce'); ?></button>
    </div>
    <footer>
        <label><?php esc_html_e('Items per page','direct-payments-for-woocommerce'); ?> <select data-logo-page-size data-woodp-logo-size data-no-enhance><option>15</option><option>30</option></select></label>
        <div><button type="button" class="button" data-logo-page="-1" data-woodp-logo-page="-1" aria-label="<?php esc_attr_e('Previous page','direct-payments-for-woocommerce'); ?>"><i class="ph ph-caret-left" aria-hidden="true"></i></button>
        <button type="button" class="button" data-logo-page="1" data-woodp-logo-page="1" aria-label="<?php esc_attr_e('Next page','direct-payments-for-woocommerce'); ?>"><i class="ph ph-caret-right" aria-hidden="true"></i></button></div>
    </footer>
    <script type="application/json" data-woodp-logo-catalog><?php echo wp_json_encode(woodp_library_methods_logo_catalog(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
</dialog>
