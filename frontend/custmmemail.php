<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

echo '<h2>'. esc_html__('Mobile Money Details', 'direct-payments-for-woocommerce'). '</h2>';
echo '<ul>';
echo '<li><strong>'. esc_html__('Mobile Money Provider:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazmobname"></div</li>';
echo '<li><strong>'. esc_html__('Phone Number:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazmobnumber"></div></li>';
echo '<li><strong>'. esc_html__('Account Name:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazmobaccount"></div></li>';
echo '</ul>';
?>