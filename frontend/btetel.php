<?php if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly ?>

<p><?php esc_html_e( 'Hello there,', 'direct-payments-for-woocommerce' ); ?> <span class="tumaz_displayEmail"></span> <?php esc_html_e( 'just paid you', 'direct-payments-for-woocommerce' ); ?> <span class="digages-woodp-order-currency"></span><span class="digages-woodp-order-amount"></span></p>

<p></p>
<p><u><?php esc_html_e( 'Transaction Details:', 'direct-payments-for-woocommerce' ); ?></u></p> 
<p><b><?php esc_html_e( 'Full name:', 'direct-payments-for-woocommerce' ); ?></b> <span class="tumaz_displayFirstName"></span> <span class="tumaz_displayLastName"></span></p>
<p><b><?php esc_html_e( 'Order:', 'direct-payments-for-woocommerce' ); ?></b> #<span class="orderNumberDisplay"></span></span>, 
<?php 
// phpcs:disable
$formatted_date = gmdate('m/d/y, g:ia'); echo esc_html($formatted_date);
// phpcs:enable
?></p>    
<p><b><?php esc_html_e( 'Payment Method:', 'direct-payments-for-woocommerce' ); ?></b> <span class="tumazbankname"></span>, <span class="tumazbanknumber"></span>, <span class="tumazbankaccount"></span></p>

<p></p>
<p>
⭐ <a href="https://digages.com/direct-payments-for-woocommerce/"><?php esc_html_e( 'Upgrade to PRO', 'direct-payments-for-woocommerce' ); ?></a> <?php esc_html_e( 'to confirm or cancel payment from Telegram |', 'direct-payments-for-woocommerce' ); ?> <a href="<?php echo esc_html(site_url()); ?>/wp-admin/admin.php?page=digages-direct-payments/"><?php esc_html_e( 'View on Dashboard', 'direct-payments-for-woocommerce' ); ?></a>
</p> 
