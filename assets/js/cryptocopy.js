// Crypto value monitor with event delegation
class CryptoMonitor {
    constructor() {
        this.lastAmount = null;
        this.lastCurrency = null;
        this.interval = null;
        
        // Start monitoring
        this.startMonitoring();
        
        // Setup event delegation for dynamic content
        this.setupEventDelegation();
    }
    
    // Get current crypto amount
    getCryptoAmount() {
        const amountElement = document.querySelector('.digages-woodp-crypto-amount');
        return amountElement ? amountElement.textContent.trim() : null;
    }
    
    // Get current crypto currency
    getCryptoCurrency() {
        const currencyElement = document.querySelector('.digages-woodp-crypto-currencyr');
        return currencyElement ? currencyElement.textContent.trim() : null;
    }
    
    // Update all generated amount elements
    updateAmountElements(amount) {
        const amountElements = document.querySelectorAll('.digages-woodp-crypto-amount-gen');
        amountElements.forEach(element => {
            if (element.textContent !== amount) {
                element.textContent = amount;
            }
        });
    }
    
    // Update all generated currency elements
    updateCurrencyElements(currency) {
        const currencyElements = document.querySelectorAll('.digages-woodp-crypto-currency-gen');
        currencyElements.forEach(element => {
            if (element.textContent !== currency) {
                element.textContent = currency;
            }
        });
    }
    
    // Check for changes and update
    checkAndUpdate() {
        const currentAmount = this.getCryptoAmount();
        const currentCurrency = this.getCryptoCurrency();
        
        // Update amount if changed
        if (currentAmount !== null && currentAmount !== this.lastAmount) {
            this.updateAmountElements(currentAmount);
            this.lastAmount = currentAmount;
        }
        
        // Update currency if changed
        if (currentCurrency !== null && currentCurrency !== this.lastCurrency) {
            this.updateCurrencyElements(currentCurrency);
            this.lastCurrency = currentCurrency;
        }
    }
    
    // Setup event delegation to handle dynamically added elements
    setupEventDelegation() {
        // Use MutationObserver to detect when new elements are added
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        // Check if the added node or its children contain our target classes
                        const amountGenElements = node.querySelectorAll ? 
                            node.querySelectorAll('.digages-woodp-crypto-amount-gen') : [];
                        const currencyGenElements = node.querySelectorAll ? 
                            node.querySelectorAll('.digages-woodp-crypto-currency-gen') : [];
                        
                        // Also check if the node itself has the target classes
                        if (node.classList && node.classList.contains('digages-woodp-crypto-amount-gen')) {
                            amountGenElements.push(node);
                        }
                        if (node.classList && node.classList.contains('digages-woodp-crypto-currency-gen')) {
                            currencyGenElements.push(node);
                        }
                        
                        // Update newly added elements immediately
                        if (amountGenElements.length > 0 && this.lastAmount !== null) {
                            amountGenElements.forEach(element => {
                                element.textContent = this.lastAmount;
                            });
                        }
                        
                        if (currencyGenElements.length > 0 && this.lastCurrency !== null) {
                            currencyGenElements.forEach(element => {
                                element.textContent = this.lastCurrency;
                            });
                        }
                    }
                });
            });
        });
        
        // Start observing
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    // Start the monitoring interval
    startMonitoring() {
        // Initial check
        this.checkAndUpdate();
        
        // Check every millisecond
        this.interval = setInterval(() => {
            this.checkAndUpdate();
        }, 1);
    }
    
    // Stop monitoring (if needed)
    stopMonitoring() {
        if (this.interval) {
            clearInterval(this.interval);
            this.interval = null;
        }
    }
}

// Initialize the monitor when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.cryptoMonitor = new CryptoMonitor();
    });
} else {
    window.cryptoMonitor = new CryptoMonitor();
}

// Alternative simpler approach if you don't need the class structure:
/*
(function() {
    let lastAmount = null;
    let lastCurrency = null;
    
    function updateValues() {
        // Get current values
        const amountElement = document.querySelector('.digages-woodp-crypto-amount');
        const currencyElement = document.querySelector('.digages-woodp-crypto-currencyr');
        
        const currentAmount = amountElement ? amountElement.textContent.trim() : null;
        const currentCurrency = currencyElement ? currencyElement.textContent.trim() : null;
        
        // Update amount elements if value changed
        if (currentAmount !== null && currentAmount !== lastAmount) {
            document.querySelectorAll('.digages-woodp-crypto-amount-gen').forEach(element => {
                element.textContent = currentAmount;
            });
            lastAmount = currentAmount;
        }
        
        // Update currency elements if value changed
        if (currentCurrency !== null && currentCurrency !== lastCurrency) {
            document.querySelectorAll('.digages-woodp-crypto-currency-gen').forEach(element => {
                element.textContent = currentCurrency;
            });
            lastCurrency = currentCurrency;
        }
    }
    
    // Run every millisecond
    setInterval(updateValues, 1);
})();
*/

/**
 * Digages Currency Select Monitor - Assign selected value to class elements
 */ 