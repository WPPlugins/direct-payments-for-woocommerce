// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    //console.log('All select elements with class "digages-onboard-addacnt-popup-input" are ready for interaction.');
    const selectElements = document.querySelectorAll('.digages-onboard-addacnt-popup-input');
    
    if (selectElements.length === 0) {
        console.error('No select elements with class "digages-onboard-addacnt-popup-input" found');
        return;
    }
    
    // Loop through all select elements with the class (in case there are multiple)
    selectElements.forEach(function(selectElement) {
    
        selectElement.addEventListener('change', function(event) {
            const allOption = this.querySelector('option[value="all"]');
            const otherOptions = this.querySelectorAll('option:not([value="all"])');
            
            // Check if "All countries" was just selected
            if (event.target.value === 'all' && allOption.selected) {
                // Select all other options
                otherOptions.forEach(option => {
                    option.selected = true;
                });
            }
            // Check if "All countries" was just deselected
            else if (event.target.value === 'all' && !allOption.selected) {
                // Deselect all other options
                otherOptions.forEach(option => {
                    option.selected = false;
                });
            }
            // If any individual option is deselected, deselect "All countries"
            else if (event.target.value !== 'all' && !event.target.selected) {
                allOption.selected = false;
            }
            // If all individual options are selected, select "All countries"
            else {
                const allIndividualSelected = Array.from(otherOptions).every(option => option.selected);
                if (allIndividualSelected && otherOptions.length > 0) {
                    allOption.selected = true;
                }
            }
        });
        
        // Initialize: if "All countries" is pre-selected, select all options
        const allOption = selectElement.querySelector('option[value="all"]');
        if (allOption && allOption.selected) {
            const otherOptions = selectElement.querySelectorAll('option:not([value="all"])');
            otherOptions.forEach(option => {
                option.selected = true;
            });
        }
    });
});

// Alternative approach using jQuery (if you're using jQuery in your project)
/*
$(document).ready(function() {
    $('.digages-onboard-addacnt-popup-input').on('change', function() {
        const $select = $(this);
        const $allOption = $select.find('option[value="all"]');
        const $otherOptions = $select.find('option:not([value="all"])');
        
        // If "All countries" is selected
        if ($allOption.is(':selected')) {
            $otherOptions.prop('selected', true);
        } else {
            // If "All countries" is not selected, check if we should auto-select it
            const allIndividualSelected = $otherOptions.length > 0 && 
                $otherOptions.filter(':selected').length === $otherOptions.length;
            
            if (allIndividualSelected) {
                $allOption.prop('selected', true);
            }
        }
    });
    
    // Initialize on page load for all select elements with the class
    $('.digages-onboard-addacnt-popup-input').each(function() {
        if ($(this).find('option[value="all"]').is(':selected')) {
            $(this).find('option:not([value="all"])').prop('selected', true);
        }
    });
});
*/