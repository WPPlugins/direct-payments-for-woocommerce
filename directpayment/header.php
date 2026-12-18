<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// phpcs:disable
$settingsimg = plugins_url('../assets/img/settingsblack.svg', __FILE__);  
$arrowupimg = plugins_url('../assets/img/arrowup.svg', __FILE__);  
$nonce = wp_create_nonce('digages_direct_payments_nonce');
// phpcs:enable
?>
<div class="digages-aplwoo-settings-headbg">
    <div class="digages-aplwoo-settings-headbg-item">
        <div class="digages-aplwoo-settings-headbg-item-txt1"><?php echo wp_kses_post($digages_page_title); ?></div>
    </div>

    <div class="digages-aplwoo-settings-headbg-item2">
        <div><a href="./admin.php?page=wc-settings&tab=checkout&section=digages_direct_payments"><?php
              // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
            ?> <img src="<?php echo esc_url($settingsimg) ?>" />
            <?php
             // phpcs:enable
            ?> Settings</a></div>
        <div>|</div>

        <?php if ( function_exists( 'digages_refunds_user_can' ) && digages_refunds_user_can( 'digages_view_refunds' ) ) : ?>
        <div><a href="<?php echo esc_url( add_query_arg( 'page', 'direct-payments-refunds', admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Refunds', 'direct-payments-for-woocommerce' ); ?></a></div>
        <div>|</div>
        <?php endif; ?>

        <div>
            <?php

            echo '<a href="' . esc_url(add_query_arg(['page' => 'direct-payments-about', '_wpnonce' => $nonce], admin_url('admin.php'))) . ( '"  >' . esc_html__( 'Help Center', 'direct-payments-for-woocommerce' ) . '</a>' ); 
            ?> 
        </div>
        <div>|</div>
        <div><a href="https://digages.com/contact/" target="_blank"><?php esc_html_e( 'Support', 'direct-payments-for-woocommerce' ); ?></a> &nbsp;<?php
              // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
            ?> <img src="<?php echo esc_url($arrowupimg) ?>" />
            <?php
             // phpcs:enable
            ?>
             </div> 
        <div>|</div>
        <div><a href="https://digages.com/docs/" target="_blank"><?php esc_html_e( 'Doc', 'direct-payments-for-woocommerce' ); ?></a> &nbsp;
            <?php
              // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
            ?> <img src="<?php echo esc_url($arrowupimg) ?>" />
            <?php
             // phpcs:enable
            ?>
            </div> 
    </div>
</div>

<div class="digages-aplwoo-setting-mbm"></div>
