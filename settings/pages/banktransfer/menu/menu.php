<?php
$adminmenuimg = plugins_url('../../../../assets/img/adminmenu.svg', __FILE__);  
$editpenimg = plugins_url('../../../../assets/img/editpen.svg', __FILE__);   
$editpenqrimg = plugins_url('../../../../assets/img/editpenqr.svg', __FILE__);   
$editpendeleteimg = plugins_url('../../../../assets/img/editpendelete.svg', __FILE__);   
$editpendisableimg = plugins_url('../../../../assets/img/editpendisable.svg', __FILE__);   
?>

<div style="position: relative;">
   
    <img src="<?php echo $adminmenuimg; ?>" class="dropdown-toggle" onclick="toggleDropdown(<?php echo esc_attr($index); ?>)" /> 

    <div id="dropdown-<?php echo esc_attr($index); ?>" class="action-dropdown digages-woodp-table-menubg">
        
        <div class="digages-woodp-table-menubg-item edit-account-bank digages-onboard-addacnt-popup-trigger" data-index="<?php echo esc_attr($index); ?>" data-target="editbanktransfer" >
            <img src="<?php echo $editpenimg; ?>" /> Edit details
        </div>
        
        <div class="digages-woodp-table-menubg-item edit-account-bank digages-onboard-addacnt-popup-trigger" data-index="<?php echo esc_attr($index); ?>" data-target="editbanktransfer" data-tab="qrcode">
            <img src="<?php echo $editpenqrimg; ?>" />
            <?php if (!empty($account['qr_code_url'] ))
            {
                echo ' Edit QR code ';
            }
            else
            {
                echo ' Add QR code ';
            }
            ?>
        </div>
         
        
        <div class="digages-woodp-table-menubg-item delete-account-bank digages-qr-red" data-index="<?php echo esc_attr($index); ?>">
            <img src="<?php echo $editpendeleteimg; ?>" /> Delete
        </div>
    
    </div>
 
</div>

