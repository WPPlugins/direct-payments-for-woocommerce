// Function to check and update label classes
function digagesselectupdateLabelClasses() {
    // Find all label elements with the target class
    const labels = document.querySelectorAll('label.digages-ui-state-highlight');
    
    // Update each matching label
    labels.forEach(label => {
        label.classList.remove('digages-ui-state-highlight');
        label.classList.add('digages-ui-state-highlight-single');
    });
    
    // Log if any changes were made (optional - remove if not needed)
    if (labels.length > 0) {
        //console.log(`Updated ${labels.length} label(s) with new class`);
    }
}

// Set up interval to check every millisecond
const classMonitorInterval = setInterval(digagesselectupdateLabelClasses, 1);

// Optional: Function to stop the monitoring
function digagesselectstopMonitoring() {
    clearInterval(classMonitorInterval);
    //console.log('Class monitoring stopped');
}

// Optional: More efficient version using MutationObserver (recommended)
function digagesselectsetupMutationObserver() {
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            // Check if nodes were added
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        // Check the added node itself
                        if (node.tagName === 'LABEL' && node.classList.contains('digages-ui-state-highlight')) {
                            node.classList.remove('digages-ui-state-highlight');
                            node.classList.add('digages-ui-state-highlight-single');
                        }
                        // Check descendants of the added node
                        const labels = node.querySelectorAll('label.digages-ui-state-highlight');
                        labels.forEach(label => {
                            label.classList.remove('digages-ui-state-highlight');
                            label.classList.add('digages-ui-state-highlight-single');
                        });
                    }
                });
            }
            // Check if attributes were modified
            else if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                const target = mutation.target;
                if (target.tagName === 'LABEL' && target.classList.contains('digages-ui-state-highlight')) {
                    target.classList.remove('digages-ui-state-highlight');
                    target.classList.add('digages-ui-state-highlight-single');
                }
            }
        });
    });

    // Start observing
    observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class']
    });

    return observer;
}

// Usage examples:

// Method 1: Simple interval (every millisecond as requested)
//console.log('Starting class monitoring every millisecond...');

// Method 2: More efficient MutationObserver approach (uncomment to use instead)
// //console.log('Starting MutationObserver for class monitoring...');
// const observer = digagesselectsetupMutationObserver();

// To stop the interval monitoring, call:
// digagesselectstopMonitoring();

// To stop the MutationObserver, call:
// observer.disconnect();