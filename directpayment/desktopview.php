<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
// phpcs:disable
$testimg = plugins_url('../assets/img/test.svg', __FILE__);  
$abandonedimg = plugins_url('../assets/img/abandoned.svg', __FILE__);  
$editpenblueimg = plugins_url('../assets/img/editpenblue.svg', __FILE__);  
// phpcs:enable
?>
<div class="tumaz-direct-container">
<div class="d-none d-sm-block"> 
			 <div class='wrap'>
                 
<table class="wp-list-table widefat striped "> 
<thead>
	<tr>
		<td style="padding: 16px 18px !important;"  >
		<input type="checkbox" id="select-all" /></td> 
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Payment Method', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important; width: 10px !important"  scope="colt"></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Status', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Amount', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Order', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Date', 'direct-payments-for-woocommerce' ); ?></th>  
			</tr>
	</thead>
    <tbody>
        <?php if (!empty($orders)) : ?>
            <?php foreach ($orders as $order) : ?>
              <?php
              // phpcs:disable
              $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
              // phpcs:enable
        ?>
                 <tr>
              <th style="padding: 16px 18px !important;"><input type="checkbox" name="post[]" value="<?php echo esc_attr( $order->get_id() ); ?>"></th> 

              <td style="padding: 16px 18px !important;" ><?php echo esc_html(ucwords(str_replace('wc-', '', $order->payment_method_title))); ?></td>
              <td style="padding: 16px 18px !important;" data-bs-toggle="digages_popup" data-bs-target="#orderDetailsModal" data-customer="<?php echo esc_attr($customer_name); ?>" class="view-order tumaz_hand_pointer" data-order-id="<?php echo esc_attr($order->get_id()); ?>" ><span>
              <span class="dashicons dashicons-visibility mtwovicn"></span></span></td>
              
              <td style="padding: 16px 18px !important;">   
                <?php
                if(($order->status) == 'test')
                { ?>
                <?php
              // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
            ?> 
            <div class="<?php echo esc_html($order->status); ?>bg"> 
              <div style="margin-top: 2px;"><img src="<?php echo esc_url($testimg) ?>" width="11px" height="11px" /></div>
              <div><?php echo esc_html($order->status); ?></div>
            </div>  
            <?php
             // phpcs:enable 
                }
                elseif(($order->status) == 'abandoned')
                { ?>
                <?php
              // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
            ?> 
            <div class="<?php echo esc_html($order->status); ?>bg"> 
              <div style="margin-top: 2px;"><img src="<?php echo esc_url($abandonedimg) ?>" width="12px" height="12px" /></div>
              <div><?php echo esc_html($order->status); ?></div>
            </div> 
            <?php
             // phpcs:enable 
                }
                elseif(($order->status) == 'cancelled')
                { 
                echo '<div class="'.esc_html($order->status).'bg"><div style="margin-top: 1px;"><i class="bi bi-x-circle-fill '.esc_html($order->status).'"></i></div><div>'.esc_html($order->status).'</div></div>';
                }
                elseif(($order->status) == 'failed')
                { 
                echo '<div class="'.esc_html($order->status).'bg"><div style="margin-top: 1px;"><i class="bi bi-x-circle-fill '.esc_html($order->status).'"></i></div><div>'.esc_html($order->status).'</div></div>';
                }

                elseif(($order->status) == digages_woodp_get_option( 'payment_confirmed', 'wc-processing' ))
                { 
                echo '<div class="'.esc_html($order->status).'bg"><div style="margin-top: 1px;"><i class="bi bi-check-square-fill '.esc_html($order->status).'"></i></div><div>'.esc_html($order->status).'</div></div>';
                }

                elseif(($order->status) == 'processing')
                { 
                echo '<div class="'.esc_html($order->status).'bg"><div style="margin-top: 1px;"><i class="bi bi-check-square-fill '.esc_html($order->status).( '"></i></div><div>' . esc_html__( 'Confirmed', 'direct-payments-for-woocommerce' ) . '</div></div>' );
                }
                elseif(($order->status) == 'completed')
                { 
                echo '<div class="'.esc_html($order->status).'bg"><div style="margin-top: 1px;"><i class="bi bi-check-square-fill '.esc_html($order->status).( '"></i></div><div>' . esc_html__( 'Confirmed', 'direct-payments-for-woocommerce' ) . '</div></div>' );
                } 
                elseif(($order->status) == 'on-hold')
                { 
                echo ( '<div class="pendingbg"><div style="margin-top: 1px;"><i class="bi bi-clock-fill pending"></i></div><div>' . esc_html__( 'On Hold', 'direct-payments-for-woocommerce' ) . '</div></div>' );
                } 
                else
                {
                echo ( '<div class="pendingbg"><div style="margin-top: 1px;"><i class="bi bi-clock-fill pending"></i></div><div>' . esc_html__( 'Pending', 'direct-payments-for-woocommerce' ) . '</div></div>' );
                }
                // phpcs:disable
                ?> 
                </td> 

              <td style="padding: 16px 18px !important;" >
                <?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?>
                
            </td>
              <td style="padding: 16px 18px !important;" ><a href="<?php echo esc_url(admin_url('admin.php?page=wc-orders&action=edit&id=' . $order->id)); ?>"># <?php echo esc_html($order->id); ?> <?php echo esc_html($customer_name); ?></a></td>
              <td style="padding: 16px 18px !important;" >
                <a href="<?php echo esc_url(admin_url('admin.php?page=wc-orders&action=edit&id=' . $order->id)); ?>">
                  <span>
                <?php
              // phpcs:disable PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
            ?> <img src="<?php echo esc_url($editpenblueimg) ?>" />
            <?php
             // phpcs:enable ?> </a></span></td>

                <td style="padding: 16px 18px !important;" >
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
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else : ?>
            <tr><td style="padding: 16px 18px !important;"  colspan="8"><?php esc_html_e( 'No payments found', 'direct-payments-for-woocommerce' ); ?></td></tr>
        <?php endif; ?>
    </tbody> 

 
	<tfoot>
	<tr>
		<td style="padding: 16px 18px !important;" >
		<input type="checkbox" id="select-all" /></td>  
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Payment Method', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Status', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Amount', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Order', 'direct-payments-for-woocommerce' ); ?></th>
          <td style="padding: 16px 18px !important;"  scope="colt"></th>
          <td style="padding: 16px 18px !important;"  scope="colt"><?php esc_html_e( 'Date', 'direct-payments-for-woocommerce' ); ?></th>  
			</tr>
			
	</tfoot>

</table>
</div>
</div>
        </div>