<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
?>
<div class="tumaz-direct-container">

<div class='wrap'>
    <div class="tablenav bottom">

        <div class="alignleft actions bulkactions"></div>
        <div class="alignleft actions"></div>

        <div class='tablenav-pages'>

            <span class="displaying-num"><?php echo wp_kses_post($all_orders_count);?> items</span>
            

            <span class='pagination-links'>
                <?php if ($current_page > 1) : ?>

                    <a href="<?php echo esc_url(add_query_arg('paged', $current_page - 1)); ?>">
                        <span class="tablenav-pages-navspan button" aria-hidden="true">&lsaquo;</span>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('paged', 1)); ?>">
                        <span class="tablenav-pages-navspan button" aria-hidden="true">&laquo;</span>
                    </a>
                <?php else : ?>
                    <a href="<?php echo esc_url(add_query_arg('paged', $current_page - 1)); ?>">
                        <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('paged', 1)); ?>">
                        <span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>
                    </a>
                <?php endif; ?>

                <?php echo esc_html($current_page); ?> of <?php echo esc_html($total_pages); ?>

                <?php if ($current_page < $total_pages) : ?>

                    <a href="<?php echo esc_url(add_query_arg('paged', $current_page + 1)); ?>">
                        <span class="next-page button" aria-hidden="true">&rsaquo;</span>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('paged', $total_pages)); ?>">
                        <span class="last-page button" aria-hidden="true">&raquo;</span>
                    </a>
                <?php else : ?>

                    <a href="<?php echo esc_url(add_query_arg('paged', $current_page + 1)); ?>">
                        <span class="next-page button disabled" aria-hidden="true">&rsaquo;</span>
                    </a>

                    <a href="<?php echo esc_url(add_query_arg('paged', $total_pages)); ?>">
                        <span class="last-page button disabled" aria-hidden="true">&raquo;</span>
                    </a>
                <?php endif; ?>
            </span>

        </div>

        <br class="clear" />
    </div>
</div>





<div id="orderDetailsModal" class="digages_popup digages-order-drawer-overlay" aria-hidden="true">
    <button type="button" class="digages-order-drawer-backdrop digages_close" aria-label="<?php echo esc_attr__( 'Close payment details', 'direct-payments-for-woocommerce' ); ?>"></button>
    <aside class="digages_popup-content digages-order-drawer" role="dialog" aria-modal="true" aria-labelledby="orderDrawerTitle">
        <header class="digages-order-drawer__head">
            <div><p><?php echo esc_html__( 'Direct Payments order', 'direct-payments-for-woocommerce' ); ?></p><div class="digages-order-drawer__title"><h2 id="orderDrawerTitle"><?php echo esc_html__( 'Payment details', 'direct-payments-for-woocommerce' ); ?></h2><div id="orderhead"></div></div><p id="orderDrawerCustomer"></p></div>
            <button type="button" class="digages_close digages-order-drawer__close" aria-label="<?php echo esc_attr__( 'Close', 'direct-payments-for-woocommerce' ); ?>"><i class="bi bi-x"></i></button>
        </header>
        <div id="orderDetails" class="digages-order-drawer__body"><div class="digages-order-drawer__loading"><span class="spinner is-active"></span><p><?php echo esc_html__( 'Loading payment…', 'direct-payments-for-woocommerce' ); ?></p></div></div>
        <footer class="digages-order-drawer__foot">
            <button type="button" class="digages-order-action is-cancel" id="cancelOrderBtn"><i class="bi bi-x"></i> <?php echo esc_html__( 'Cancel payment', 'direct-payments-for-woocommerce' ); ?></button>
            <button type="button" class="digages-order-action is-confirm" id="confirmOrderBtn"><i class="bi bi-check"></i> <?php echo esc_html__( 'Confirm payment', 'direct-payments-for-woocommerce' ); ?></button>
        </footer>
    </aside>
</div>
