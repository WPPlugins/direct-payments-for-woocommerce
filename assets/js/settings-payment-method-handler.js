// Create this file as js/payment-method-handler.js in your plugin directory
jQuery(document).ready(function($) {
    // When any payment method checkbox is clicked
    $('.payment-method-checkbox').on('change', function() {
        if ($(this).is(':checked')) {
            // Uncheck all other payment method checkboxes
            $('.payment-method-checkbox').not(this).prop('checked', false);
            
            // Trigger the save button to become active (if using WooCommerce settings)
            $('.woocommerce-save-button').prop('disabled', false);
        }
    });

    // Initialize on page load - ensure only one checkbox is checked
    function initializeCheckboxes() {
        let checkedCount = $('.payment-method-checkbox:checked').length;
        if (checkedCount > 1) {
            // Keep only the first checked checkbox
            $('.payment-method-checkbox:checked').not(':first').prop('checked', false);
        }
    }

    initializeCheckboxes();
});


//accent color 




//
// Aggressive monitor to add 'accent-color-readonly' to spans with 'colorpickpreview'
(function() {
  let processing = false;
  
  // Function to add the class
  function addAccentClass() {
    if (processing) return;
    processing = true;
    
    // Find all spans with 'colorpickpreview' class
    const spans = document.querySelectorAll('span.colorpickpreview');
    
    spans.forEach(el => {
      // Add 'accent-color-readonly' if not already present
      if (!el.classList.contains('accent-color-readonly')) {
        el.classList.add('accent-color-readonly');
  //      console.log('✓ Added accent-color-readonly to:', el);
      }
    });
    
    processing = false;
  }
  
  // Strategy 1: Fast interval (50ms)
  setInterval(addAccentClass, 50);
  
  // Strategy 2: requestAnimationFrame loop
  function rafLoop() {
    addAccentClass();
    requestAnimationFrame(rafLoop);
  }
  requestAnimationFrame(rafLoop);
  
  // Strategy 3: MutationObserver for immediate detection
  const observer = new MutationObserver(() => {
    addAccentClass();
  });
  
  observer.observe(document.documentElement, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['class']
  });
  
  // Strategy 4: Event delegation
  ['click', 'focus', 'input', 'change', 'mouseover'].forEach(eventType => {
    document.addEventListener(eventType, addAccentClass, true);
  });
  
  // Initial runs
  addAccentClass();
  setTimeout(addAccentClass, 10);
  setTimeout(addAccentClass, 50);
  setTimeout(addAccentClass, 100);
  
})();

