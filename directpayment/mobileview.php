<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
?>
<div class="tumaz-direct-container">
<div class="d-sm-none">

    <?php if (!empty($orders)) : ?>
        <?php foreach ($orders as $order) : ?>
            <div class="status-<?php echo esc_attr(str_replace('wc-', '', $order->post_status)); ?>"> 

                <div class="container text-start tumazrebgor">
                    <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">

                        <div class="colt"> 
                            <div class="rowt">  

                                <div class="colt-1t position-relative">  
                                    <span class="position-absolute top-50 start-50 translate-middle">
                                        <?php echo '<i class="bi bi-clock-fill ' . esc_attr($order->status) . '"></i>'; ?> 
                                    </span>
                                </div>

                                <div class="colt-11">
                                    <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">  

                                        <div class="colt">
                                            <span><?php echo esc_html(ucwords(str_replace('wc-', '', $order->payment_method_title))); ?></span>
                                            &nbsp;&nbsp;| &nbsp;&nbsp;<span class="ordat">Amount: </span>
                                            <span class="ordat2"> <?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></span>
                                        </div>
                                        <div class="colt">
                                            <a href="<?php echo esc_url(admin_url('admin.php?page=wc-orders&action=edit&id=' . esc_attr($order_id))); ?>">
                                                # <?php echo esc_html($order->id); ?> <?php echo esc_html($customer_name); ?>
                                            </a>
                                        </div>
                                        
                                    </div> 
                                </div>
                            </div> 
                        </div> 

                    </div>
                </div>

                <div class="container text-center tebgor">
                    <div class="rowt">
                        <div class="colt-1t">
                            <input type="checkbox" name="post[]" value="<?php echo esc_attr($order->id); ?>">
                        </div>
                        <div class="colt-7">
                            <span class="ordat"> 
                            <?php echo esc_html(gmdate('F Y', strtotime($order->get_date_created()))); ?></span> 
                        </div>
                        <div class="colt-4">
                            <button type="button" class="mtwov view-order" data-order-id="<?php echo esc_attr($order->id); ?>">
                                <span class="dashicons dashicons-visibility"></span> View
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        <?php endforeach; ?>
    <?php else : ?>
        <div class="container text-center tumazrebgor">
            <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">
                <div class="colt">NNo payments found</div>
            </div>
        </div>
    <?php endif; ?>


    
</div> 
</div> 