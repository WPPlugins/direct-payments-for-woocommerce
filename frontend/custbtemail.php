<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
echo '<h2>'. esc_html__('Bank Transfer Details', 'direct-payments-for-woocommerce'). '</h2>';
echo '<ul>';
echo '<li><strong>'. esc_html__('Bank Name:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazbankname"></div></li>';
echo '<li><strong>'. esc_html__('Account Number:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazbanknumber"></div></li>';
echo '<li><strong>'. esc_html__('Account Name:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazbankaccount"></div></li>';
echo '</ul>';
?>

