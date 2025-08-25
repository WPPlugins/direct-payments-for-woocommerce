// More aggressive function to check and update class names
function manageSelectClasses() {
    //console.log('🔍 Scanning for elements...');
    
    // Multiple ways to find elements - cast wide net
    const queries = [
        '[class*="digages_general_form_select"]',
        '.digages_general_form_selects',
        '.digages_general_form_select',
        '[class~="digages_general_form_selects"]',
        '[class~="digages_general_form_select"]'
    ];
    
    const allElements = new Set();
    
    // Aggressive element finding
    queries.forEach(query => {
        const elements = document.querySelectorAll(query);
        elements.forEach(el => allElements.add(el));
    });
    
    // Also search in all elements with any digages class
    const allDigagesElements = document.querySelectorAll('[class*="digages"]');
    allDigagesElements.forEach(el => {
        if (el.className.includes('digages_general_form_select')) {
            allElements.add(el);
        }
    });
    
    //console.log(`📊 Found ${allElements.size} potential elements`);
    
    if (allElements.size === 0) {
        //console.log('⚠️ No elements found with digages_general_form_select classes');
        return;
    }
    
    allElements.forEach((selectElement, index) => {
        //console.log(`🎯 Processing element ${index + 1}:`);
        //console.log(`   Current classes: "${selectElement.className}"`);
        
        // Multiple ways to find parent overlay - be more aggressive
        let parentOverlay = selectElement.closest('.digages-onboard-addacnt-popup-container');
        
        // If closest doesn't work, try traversing up manually
        if (!parentOverlay) {
            let parent = selectElement.parentElement;
            while (parent && parent !== document.body) {
                if (parent.classList.contains('digages-onboard-addacnt-popup-container')) {
                    parentOverlay = parent;
                    break;
                }
                parent = parent.parentElement;
            }
        }
        
        // Also check if element itself has the overlay class
        if (!parentOverlay && selectElement.classList.contains('digages-onboard-addacnt-popup-container')) {
            parentOverlay = selectElement;
        }
        
        if (parentOverlay) {
            const isActive = parentOverlay.classList.contains('active');
            //console.log(`   📦 Parent overlay found with classes: "${parentOverlay.className}"`);
            //console.log(`   🔄 Active status: ${isActive}`);
            
            const currentClasses = selectElement.className;
            const hasSelects = currentClasses.includes('digages_general_form_selects');
            const hasSelect = currentClasses.includes('digages_general_form_select') && !hasSelects;
            
            if (isActive && hasSelects) {
                // Remove plural, add singular
                selectElement.classList.remove('digages_general_form_selects');
                selectElement.classList.add('digages_general_form_select');
                //console.log('✅ CHANGED: digages_general_form_selects → digages_general_form_select (active parent)');
            } else if (!isActive && hasSelect) {
                // Remove singular, add plural
               // selectElement.classList.remove('digages_general_form_select');
               // selectElement.classList.add('digages_general_form_selects');
                //console.log('✅ CHANGED: digages_general_form_select → digages_general_form_selects (inactive parent)');
            } else {
                //console.log('⏸️ No change needed');
            }
            
            //console.log(`   Final classes: "${selectElement.className}"`);
        } else {
            //console.log('   ❌ No parent overlay found - skipping');
        }
        //console.log('---');
    });
}

// Run the function more aggressively - every 50ms
const classManagerInterval = setInterval(manageSelectClasses, 50);

// Optional: Function to stop the interval if needed
function stopClassManager() {
    clearInterval(classManagerInterval);
    //console.log('Class manager stopped');
}

// Optional: Start the manager immediately
manageSelectClasses();

//console.log('🚀 AGGRESSIVE Class manager started - checking every 50ms with detailed logging');