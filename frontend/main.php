<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

add_action('woocommerce_review_order_before_submit', 'digages_add_bank_transfer_modal_to_checkout');
function digages_add_bank_transfer_modal_to_checkout() {
    
    ?> 
    
    <!-- Modal -->
    <div class="tumaz-direct-container">
    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lsastum" style="background-color: transparent;border-color:transparent;border-radius: 0px !important;"> 
          <div class="modal-body depopmet">  
          <div class="rowt rowt-colts-1 rowt-colts-sm-auto">
            <div class="colt"><?php digages_display_enabled_payment_methods();?> </div>
            <div class="colt cccbs d-none d-sm-block">
                
            <i class="bi bi-x digage_stylecursor" id="tumaz_closeModalIcon" role="button" aria-label="Close"></i>
            </div>
          </div> 

          </div>
          
        </div>
      </div>
    </div>    
</div>


    <?php

// Enqueue the jQuery script
function digages_enqueue_alerat() { 
  wp_enqueue_script(
      'digages-pop-copy-scriptall', // Handle
      plugin_dir_url(__FILE__) . 'closealeart.js', // Path to your script
      array('jquery'), // Dependencies
      1.0, // Version number
      true // Load in footer
  );

}
add_action('wp_footer', 'digages_enqueue_alerat');
}

?>