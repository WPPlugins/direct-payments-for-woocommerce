<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
echo '<h2>'. esc_html__('Peer-to-Peer Details', 'direct-payments-for-woocommerce'). '</h2>';
echo '<ul>';
echo '<li><strong>'. esc_html__('Platform Name:', 'direct-payments-for-woocommerce'). '</strong> ' . esc_html($p2p['p2p_name']) . '</li>';
echo '<li><strong>' . esc_html($p2p['account_type']) . ':</strong> ' . esc_html($p2p['account_id']) . '</li>';
echo '<li><strong>'. esc_html__('Account Name:', 'direct-payments-for-woocommerce'). '</strong> ' . esc_html($p2p['account_name']) . '</li>';
echo '</ul>';
?>
 