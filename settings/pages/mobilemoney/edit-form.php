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
    <div class="colt-6 text-start mtttp"><span class="xcsse" id="staticBackdropLabel" style="padding-left:20px;"><?php esc_html_e( 'Edit Mobile Money Account', 'direct-payments-for-woocommerce' ); ?></span></div>
    <div class="colt-5 text-end mtttp"><span class="astre">*</span> <?php esc_html_e( 'are required', 'direct-payments-for-woocommerce' ); ?></div>
    <div class="colt-1t xcsqq"><span class="digages_close" style="padding-right:7px;"><i class="bi bi-x"></i></div>
  </div>
</div>

      </div>
      
       
      <form id="edit_mobile_account_form">
      <div class="digages-container digages-body-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

    <div class="container text-start">
  <div class="rowt rowt-colts-1 rowt-colts-sm-2 rowt-colts-md-2">

  <div class="colt rrwtp">
     <label for="edit_mobile_name"><?php esc_html_e( 'Mobile Money Provider', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
     <input type="text" id="edit_mobile_name" name="mobile_name" class="form-control regular-text">
     <span class="byyt"><?php esc_html_e( 'Your service provider e.g. M-Pesa, MTN', 'direct-payments-for-woocommerce' ); ?></span>
    </div>

    <div class="colt rrwtp">
    <label for="edit_account_namem"><?php esc_html_e( 'Account Name', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
    <input type="text" id="edit_account_namem" name="account_namem" class="form-control regular-text">
    <span class="byyt"><?php esc_html_e( 'The name associated with the account', 'direct-payments-for-woocommerce' ); ?></span>
     </div>

    </div></div>

    <div class="container text-start">
  <div class="rowt rowt-colts-1 rowt-colts-sm-1 rowt-colts-md-1">

    <div class="colt rrwtp">
    <label for="edit_phone_numberm"><?php esc_html_e( 'Phone Number', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
    <input type="text" id="edit_phone_numberm" name="phone_numberm" class="form-control regular-text">
    </div> 

  </div>
</div>

</div>
</div>
</form>


      <div class="tumafontbtm"></div>
      <div class="digages-container digages-btm-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

      <div class="modal-footer">
        <button type="button" class="trddbtn22" id="edit_mobile_account_button"><?php esc_html_e( 'Save changes', 'direct-payments-for-woocommerce' ); ?></button>
<div class="tumazz_closse d-sm-none" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>"><?php esc_html_e( 'Close', 'direct-payments-for-woocommerce' ); ?></div>
      </div>

</div>
    </div>
  </div>
</div>
</div>