/* Checkout uses the canonical searchable multi-select. The server enforces entitlements. */
jQuery(function($){
 const select=document.querySelector('.digages-active-payment-methods-select');if(!select)return;
 if($(select).data('select2'))$(select).selectWoo('destroy');
 select.classList.remove('select2-hidden-accessible');
 select.setAttribute('data-payment-methods','');
 if(document.body.dataset.woodpFree==='1')select.setAttribute('data-free-payment-methods','');
 window.dpwpRefreshSelects?.();
});
