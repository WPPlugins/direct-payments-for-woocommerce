<?php 
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 
?>
<!-- Edit Account Modal -->
 
<div id="editAccountModal" class="digages_popup">
    <div class="digagesmaincontainer">  
      
        <div class="digages_popup-content digagesmaincenter"> 
 
        <div class="modhe"> 

        <div class="container text-center">
  <div class="rowt">
    <div class="colt-6 text-start mtttp"><span class="xcsse" id="staticBackdropLabel" style="padding-left:20px;"><?php esc_html_e( 'Update Bank Account Details', 'direct-payments-for-woocommerce' ); ?></span></div>
    <div class="colt-5 text-end mtttp"><span class="astre">*</span> <?php esc_html_e( 'are required', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="colt-1t xcsqq"><span class="digages_close" style="padding-right:7px;"><i class="bi bi-x"></i></div>
  </div>
</div>

      </div>
      
       
      <form id="edit_bank_account_form">

      
<div class="digages-container digages-body-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

    <div class="container text-start">
  <div class="rowt rowt-colts-1 rowt-colts-sm-2 rowt-colts-md-2">

    <div class="colt rrwtp">
     <label for="edit_bank_name"><?php esc_html_e( 'Bank Name', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
     <input type="text" id="edit_bank_name" name="bank_name" class="form-control regular-text">
    </div>

    <div class="colt rrwtp">
    <label for="edit_account_name"><?php esc_html_e( 'Account Name', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
    <input type="text" id="edit_account_name" name="account_name" class="form-control regular-text">
    </div>

    <div class="colt rrwtp">
    <label for="edit_account_number"><?php esc_html_e( 'Account Number', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
    <input type="text" id="edit_account_number" name="account_number" class="form-control regular-text">
    </div>
    
    <div class="colt rrwtp">
    <label for="edit_sort_code"><?php esc_html_e( 'Sort Code', 'direct-payments-for-woocommerce' ); ?></label>
    <input type="text" id="edit_sort_code" name="sort_code" class="form-control regular-text">
    </div>

    <div class="colt rrwtp">    
    <label for="edit_iban">IBAN</label>
    <input type="text" id="edit_iban" name="iban" class="form-control regular-text">
    </div>

    <div class="colt rrwtp">
    <label for="edit_bic_swift"><?php esc_html_e( 'BIC/Swift', 'direct-payments-for-woocommerce' ); ?></label>
    <input type="text" id="edit_bic_swift" name="bic_swift" class="form-control regular-text">
    </div>

  </div>
</div>


<!-- Routing Number -->
<div class="container text-start">
<div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">

<div class="colt">
<label for="edit_routing_number"><?php esc_html_e( 'Routing Number', 'direct-payments-for-woocommerce' ); ?></label>
<input type="text" id="edit_routing_number" name="edit_routing_number" class="form-control regular-text">
</div>

</div>
</div>
<!-- Routing Number -->


</div>
</div>

</form>

<div class="tumafontbtm"></div>
<div class="digages-container digages-btm-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

      <div class="modal-footer">
        <button type="button" class="trddbtn22" id="edit_bank_account_button"><?php esc_html_e( 'Save changes', 'direct-payments-for-woocommerce' ); ?></button>
<div class="tumazz_closse d-sm-none" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>"><?php esc_html_e( 'Close', 'direct-payments-for-woocommerce' ); ?></div>
      </div>


    </div>
</div>

</div>
</div>
</div>