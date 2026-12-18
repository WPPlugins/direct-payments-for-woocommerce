<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// phpcs:disable
$testimg = plugins_url('../assets/img/test.svg', __FILE__);  
$abandonedimg = plugins_url('../assets/img/abandoned.svg', __FILE__);  
// phpcs:enable
?>
<div class="tumaz-direct-container">
<div class="d-sm-none">

    <?php if (!empty($orders)) : ?>
        <?php foreach ($orders as $order) : ?>
            
            <?php
            // phpcs:disable
              $order_id = $order->get_id();
              $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
              // phpcs:enable
            ?>
            <div class="status-<?php echo esc_attr(str_replace('wc-', '', $order->post_status)); ?>"> 

                <div class="digagescontainerm text-start tumazrebgor">
                    <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">

                        <div class="colt"> 
                            <div class="rowt">  

                                <div class="colt-1t position-relative">  
                                    <span class="position-absolute top-50 start-50 translate-middle"> 
                                        <?php
                                            if(($order->status) == 'test')
                                            { ?>
                                            <?php
                                        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                                        ?><img src="<?php echo esc_url($testimg) ?>" width="14px" height="14px" />
                                        <?php
                                        // phpcs:enable 
                                            }
                                            elseif(($order->status) == 'abandoned')
                                            { ?>
                                            <?php
                                        // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
                                        ?> <img src="<?php echo esc_url($abandonedimg) ?>" width="14px" height="14px" /> 
                                        <?php
                                        // phpcs:enable 
                                            }
                                            elseif(($order->status) == 'cancelled')
                                            { 
                                            echo ' <i class="bi bi-x-circle-fill '.esc_html($order->status).'"></i> ';
                                            }
                                            elseif(($order->status) == 'failed')
                                            { 
                                            echo ' <i class="bi bi-x-circle-fill '.esc_html($order->status).'"></i> ';
                                            }

                                            elseif(($order->status) == digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ))
                                            { 
                                            echo ' <i class="bi bi-check-square-fill '.esc_html($order->status).'"></i> ';
                                            }

                                            elseif(($order->status) == 'processing')
                                            { 
                                            echo ' <i class="bi bi-x-circle-fill '.esc_html($order->status).'"></i> ';
                                            }
                                            elseif(($order->status) == 'completed')
                                            { 
                                            echo ' <i class="bi bi-x-circle-fill '.esc_html($order->status).'"></i> ';
                                            } 
                                            
                                            else
                                            {
                                            echo ' <i class="bi bi-clock-fill pending"></i> ';
                                            }
                                            ?> 
                                    </span>
                                </div>

                                <div class="colt-11">
                                    <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">  

                                        <div class="colt">
                                            <span><?php echo esc_html(ucwords(str_replace('wc-', '', $order->payment_method_title))); ?></span>
                                            &nbsp;&nbsp;| &nbsp;&nbsp;<span class="ordat"><?php esc_html_e( 'Amount:', 'direct-payments-for-woocommerce' ); ?> </span>
                                            <span class="ordat2"> <?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></span>
                                        </div>
                                        <div class="colt">
                                            <a href="<?php echo esc_url(admin_url('admin.php?page=wc-orders&action=edit&id=' . esc_attr($order_id))); ?>">
                                                # <?php echo esc_html($order_id); ?> <?php echo esc_html($customer_name); ?>
                                            </a>
                                        </div>
                                        
                                    </div> 
                                </div>
                            </div> 
                        </div> 

                    </div>
                </div>

                <div class="digagescontainerm text-center tebgor">
                    <div class="rowt">
                        <div class="colt-1t">
                            <input type="checkbox" name="post[]" value="<?php echo esc_attr($order_id); ?>">
                        </div>
                        <div class="colt-7">
                            <span class="ordat"> 
                            <?php
                            // phpcs:disable
$date_created = $order->get_date_created(); // Get the date created object.
if ($date_created) {
    $date = $date_created->date('Y-m-d H:i:s'); // Get the date in a usable format.
    $date_obj = new DateTime($date); // Convert to a DateTime object.
    
    // Current timestamp.
    $current_date = new DateTime();
    $is_today = $date_obj->format('Y-m-d') === $current_date->format('Y-m-d');

    // Format: "Today, 2:09pm - 09/10/24, 8:56pm".
    $formatted_date = sprintf(
        '%s, %s',
        $is_today ? 'Today' : $date_obj->format('d/m/y'),
        $date_obj->format('g:iA')
    );

    echo esc_html($formatted_date);
}
// phpcs:enable
?>
</span> 
                        </div>
                        <div class="colt-4">
                            <button type="button" class="mtwov view-order" data-bs-toggle="digages_popup" data-bs-target="#orderDetailsModal" data-order-id="<?php echo esc_attr($order_id); ?>">
                                <span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'View', 'direct-payments-for-woocommerce' ); ?>

                            </button>
                        </div>
                    </div>
                </div>
            </div>

        <?php endforeach; ?>
    <?php else : ?>
        <div class="digagescontainerm text-center tumazrebgor">
            <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">
                <div class="colt"><?php esc_html_e( 'No payments found', 'direct-payments-for-woocommerce' ); ?></div>
            </div>
        </div>
    <?php endif; ?>


    
</div> 
</div> 
