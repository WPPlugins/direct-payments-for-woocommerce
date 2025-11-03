// Immediate execution function to block Paystack script ASAP
(function() {
    'use strict';
    
    // Override createElement to intercept script creation
    const originalCreateElement = document.createElement;
    document.createElement = function(tagName) {
        const element = originalCreateElement.call(this, tagName);
        
        if (tagName.toLowerCase() === 'script') {
            const originalSetAttribute = element.setAttribute;
            element.setAttribute = function(name, value) {
                if (name === 'src' && value && value.includes('woo-paystack/assets/js/paystack-admin.min.js')) {
                    //console.log('Blocked Paystack script creation via createElement:', value);
                    return; // Don't set the src attribute
                }
                return originalSetAttribute.call(this, name, value);
            };
            
            // Monitor direct src property assignment (only if not already defined)
            try {
                const descriptor = Object.getOwnPropertyDescriptor(element, 'src');
                if (!descriptor) {
                    Object.defineProperty(element, 'src', {
                        set: function(value) {
                            if (value && value.includes('woo-paystack/assets/js/paystack-admin.min.js')) {
                                //console.log('Blocked Paystack script src assignment:', value);
                                return; // Don't set the src
                            }
                            this.setAttribute('src', value);
                        },
                        get: function() {
                            return this.getAttribute('src');
                        },
                        configurable: true
                    });
                }
            } catch (e) {
                // If we can't define the property, just continue
                //console.log('Could not override src property (already defined)');
            }
        }
        
        return element;
    };
    
    // Function to remove existing Paystack scripts
    function removePaystackScript() {
        const scripts = document.querySelectorAll('script');
        
        scripts.forEach(script => {
            if (script.src && script.src.includes('woo-paystack/assets/js/paystack-admin.min.js')) {
                //console.log('Removing existing Paystack script:', script.src);
                
                // Disable the script completely
                script.type = 'text/disabled';
                script.src = '';
                
                // Remove from DOM
                if (script.parentNode) {
                    script.parentNode.removeChild(script);
                }
            }
        });
    }
    
    // Enhanced mutation observer to catch any script additions
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        // Check if the added node is a script
                        if (node.tagName === 'SCRIPT' && node.src && node.src.includes('woo-paystack/assets/js/paystack-admin.min.js')) {
                            //console.log('Intercepted Paystack script addition:', node.src);
                            node.type = 'text/disabled';
                            node.src = '';
                            if (node.parentNode) {
                                node.parentNode.removeChild(node);
                            }
                        }
                        
                        // Check for scripts within added elements
                        const innerScripts = node.querySelectorAll ? node.querySelectorAll('script') : [];
                        innerScripts.forEach(script => {
                            if (script.src && script.src.includes('woo-paystack/assets/js/paystack-admin.min.js')) {
                                //console.log('Intercepted nested Paystack script:', script.src);
                                script.type = 'text/disabled';
                                script.src = '';
                                if (script.parentNode) {
                                    script.parentNode.removeChild(script);
                                }
                            }
                        });
                    }
                });
            }
            
            // Also check attribute changes
            if (mutation.type === 'attributes' && 
                mutation.target.tagName === 'SCRIPT' && 
                mutation.attributeName === 'src') {
                const script = mutation.target;
                if (script.src && script.src.includes('woo-paystack/assets/js/paystack-admin.min.js')) {
                    //console.log('Blocked Paystack script src change:', script.src);
                    script.type = 'text/disabled';
                    script.src = '';
                }
            }
        });
    });
    
    // Start observing immediately
    if (document.documentElement) {
        observer.observe(document.documentElement, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['src']
        });
    }
    
    // Run removal function immediately and periodically
    removePaystackScript();
    const intervalId = setInterval(removePaystackScript, 50); // Check more frequently
    
    // Also run on DOM ready and window load
    function runOnReady() {
        removePaystackScript();
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', runOnReady);
    } else {
        runOnReady();
    }
    
    window.addEventListener('load', runOnReady);
    
    //console.log('Enhanced Paystack script blocker active - blocking all methods of script loading');
    
})();








