jQuery(document).ready(function($) {

     // Popup handling
    function openPopup(popupId) {
        $('.digages-crypto-custom-popup').hide();
        $('.digages-crypto-custom-popup-overlay').addClass('active').show();
        $('#' + popupId).show();
        $('body').addClass('popup-active');
    }
    
    function closePopups() {
        $('.digages-crypto-custom-popup').hide();
        $('.digages-crypto-custom-popup-overlay').removeClass('active').hide();
        $('body').removeClass('popup-active');
    }
    
    

    $('.open-add-popup-pay-import').click(function() {
        openPopup('add-popup-pay-import');
    });
 
 
    $('.close-popup').click(closePopups);
    
    $('.close-popupp').click(function() {
         window.location.reload();
    });
                   
    
    



});
