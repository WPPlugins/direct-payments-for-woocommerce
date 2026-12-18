<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
?>

<div class="digages-container digages-body-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

<div class="container text-start">
  <div class="rowt rowt-colts-1 rowt-colts-sm-2 rowt-colts-md-2">

  <div class="colt rrwtp">
     <label for="p2p_name"><?php esc_html_e( 'P2P Platform', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
     <input type="text" id="p2p_name" name="p2p_name" class="form-control regular-text">
     <span class="byyt"><?php esc_html_e( 'P2P platform e.g. Venmo, Zelle, PayPal e.t.c', 'direct-payments-for-woocommerce' ); ?></span>
    </div>

    <div class="colt rrwtp">
    <label for="account_namep"><?php esc_html_e( 'Account Name', 'direct-payments-for-woocommerce' ); ?> <span class="astre">*</span></label>
    <input type="text" id="account_namep" name="account_namep" class="form-control regular-text">
    <span class="byyt"><?php esc_html_e( 'The name associated with the P2P account', 'direct-payments-for-woocommerce' ); ?></span>
    </div>

    <div class="colt rrwtp">
    <label for="account_id">ID <span class="astre">*</span></label>
    <input type="text" id="account_id" name="account_id" class="form-control regular-text">
    <span class="byyt"><?php esc_html_e( 'Email, username, or phone number', 'direct-payments-for-woocommerce' ); ?></span>
    </div>
    
    <div class="colt">
    <label for="account_type"><?php esc_html_e( 'ID Type', 'direct-payments-for-woocommerce' ); ?></label><br/><br/>
    <select id="account_type" name="account_type" class="form-select tumaz_settelc regular-text"> 
       <option><?php esc_html_e( 'Select', 'direct-payments-for-woocommerce' ); ?></option>
      <option value="Username"><?php esc_html_e( 'Username', 'direct-payments-for-woocommerce' ); ?></option>
      <option value="Email address"><?php esc_html_e( 'Email address', 'direct-payments-for-woocommerce' ); ?></option>
      <option value="Phone number"><?php esc_html_e( 'Phone number', 'direct-payments-for-woocommerce' ); ?></option>
      <option value="Tag"><?php esc_html_e( 'Tag', 'direct-payments-for-woocommerce' ); ?></option>
      </select>
    </div>
 

  </div>
</div>
<div>
</div>
 

      <div class="tumafontbtm"></div>
<div class="digages-container digages-btm-pad"> 
    <div class="digages-text-start digages-desktop-span-12 digages-tab-span-12 digages-mobile-span-12">

      <div class="modal-footer">
<button type="button" class="trddbtn22" id="save_p2p_account_button"><?php esc_html_e( 'Save changes', 'direct-payments-for-woocommerce' ); ?></button>
<div class="tumazz_closse d-sm-none" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'direct-payments-for-woocommerce' ); ?>"><?php esc_html_e( 'Close', 'direct-payments-for-woocommerce' ); ?></div>
      </div>

</div>
</div>
