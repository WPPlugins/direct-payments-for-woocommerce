<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

echo '<h2>'. esc_html__('Crypto Details', 'direct-payments-for-woocommerce'). '</h2>';
echo '<ul>';
echo '<li><strong>'. esc_html__('Cryptocurrency:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazcrypname"></div</li>';
echo '<li><strong>'. esc_html__('Wallet Address:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazcrypnumber"></div></li>';
echo '<li><strong>'. esc_html__('Network:', 'direct-payments-for-woocommerce'). '</strong> <div class="tumazcrypaccount"></div></li>';
echo '</ul>';
?>
