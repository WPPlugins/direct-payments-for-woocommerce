document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(e) {
        // Popup trigger
        if (e.target.classList.contains('digages-onboard-addacnt-popup-trigger')) {
            const targetId = e.target.getAttribute('data-target');
            const tabToOpen = e.target.getAttribute('data-tab'); // Get the tab to open (e.g., 'qrcode')
            const popupContainer = document.getElementById(targetId);
            const overlay = document.querySelector(`.digages-onboard-addacnt-popup-overlay[data-target="${targetId}"]`);

            // Add active class to popup container
            if (popupContainer) {
                popupContainer.classList.add('active');

                // Handle tab switching
                const tabButtons = popupContainer.querySelectorAll('.digages-onboard-addacnt-popup-tab-click');
                const tabContents = popupContainer.querySelectorAll('.digages-onboard-addacnt-popup-content');

                // Remove active class from all tabs and hide all content
                tabButtons.forEach(button => button.classList.remove('digages-onboard-addacnt-popup-tab-active'));
                tabContents.forEach(content => content.style.display = 'none');

                // Activate the specified tab
                if (tabToOpen === 'qrcode') {
                    const qrTab = popupContainer.querySelector('.pop-tab-qrcode');
                    const qrContent = popupContainer.querySelector('.pop-tab-qrcode-show');
                    if (qrTab && qrContent) {
                        qrTab.classList.add('digages-onboard-addacnt-popup-tab-active');
                        qrContent.style.display = 'block';
                    } else {
                        console.error('QR code tab or content not found!');
                    }
                } else {
                    // Default to Account Details tab
                    const accountTab = popupContainer.querySelector('.pop-tab-accntdetails');
                    const accountContent = popupContainer.querySelector('.pop-tab-accntdetails-show');
                    if (accountTab && accountContent) {
                        accountTab.classList.add('digages-onboard-addacnt-popup-tab-active');
                        accountContent.style.display = 'block';
                    } else {
                        console.error('Account Details tab or content not found!');
                    }
                }
            } else {
                console.error(`Popup container with ID ${targetId} not found!`);
            }

            // Add active class to corresponding overlay
            if (overlay) {
                overlay.classList.add('active');
            } else {
                console.error(`Overlay with data-target="${targetId}" not found!`);
            }

            document.body.classList.add('no-scroll');
        }

        // Popup close
        if (e.target.classList.contains('digages-onboard-addacnt-popup-close')) {
            const popupContainer = e.target.closest('.digages-onboard-addacnt-popup-container');
            if (popupContainer) {
                const targetId = popupContainer.id;
                const overlay = document.querySelector(`.digages-onboard-addacnt-popup-overlay[data-target="${targetId}"]`);

                popupContainer.classList.remove('active');
                if (overlay) {
                    window.location.reload();
                } else {
                    console.error(`Overlay with data-target="${targetId}" not found!`);
                }
                document.body.classList.remove('no-scroll');
            }
        }

        // Overlay close
        if (e.target.classList.contains('digages-onboard-addacnt-popup-overlay')) {
            const targetId = e.target.getAttribute('data-target');
            const popupContainer = document.getElementById(targetId);

            if (popupContainer) {
                popupContainer.classList.remove('active');
            } else {
                console.error(`Popup container with ID ${targetId} not found!`);
            }

            window.location.reload();
        }

        // Tab switching
        if (e.target.classList.contains('digages-onboard-addacnt-popup-tab-click')) {
            const popupContainer = e.target.closest('.digages-onboard-addacnt-popup-container');
            if (popupContainer) {
                const tabButtons = popupContainer.querySelectorAll('.digages-onboard-addacnt-popup-tab-click');
                const tabContents = popupContainer.querySelectorAll('.digages-onboard-addacnt-popup-content');

                // Remove active class from all tabs and hide all content
                tabButtons.forEach(button => button.classList.remove('digages-onboard-addacnt-popup-tab-active'));
                tabContents.forEach(content => content.style.display = 'none');

                // Add active class to clicked tab and show corresponding content
                e.target.classList.add('digages-onboard-addacnt-popup-tab-active');
                const tabClass = e.target.classList.contains('pop-tab-accntdetails') ? '.pop-tab-accntdetails-show' : '.pop-tab-qrcode-show';
                const content = popupContainer.querySelector(tabClass);
                if (content) {
                    content.style.display = 'block';
                } else {
                    console.error(`Content for tab ${tabClass} not found!`);
                }
            }
        }
    });
});



// dropdown

// dropdown
function toggleDropdown(id) {
    // Close all other dropdowns
    document.querySelectorAll('.action-dropdown').forEach(dropdown => {
        if (dropdown.id !== 'dropdown-' + id) {
            dropdown.style.display = 'none';
        }
    });
    // Toggle current dropdown
    const dropdown = document.getElementById('dropdown-' + id);
    // Check computed style for accurate initial state
    const computedDisplay = window.getComputedStyle(dropdown).display;
    const isHidden = computedDisplay === 'none';
    dropdown.style.display = isHidden ? 'block' : 'none';
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.action-dropdown') && !event.target.closest('.dropdown-toggle')) {
        document.querySelectorAll('.action-dropdown').forEach(dropdown => {
            dropdown.style.display = 'none';
        });
    }
});


    //file upload

    function triggerFileInputdigagesqrcode_image() {
  document.getElementById('qrcode').click(); 
}

function handleFileChangedigagesqrcode_image(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}

function edittriggerFileInputdigagesqrcode_image() { 
  document.getElementById('edit_qrcode').click();
}

function edithandleFileChangedigagesqrcode_image(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}

// crypto



    function triggerFileInputdigagesqrcode_imagecrypto() {
  document.getElementById('crypto_qrcode').click(); 
}

function handleFileChangedigagesqrcode_imagecrypto(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}

function edittriggerFileInputdigagesqrcode_imagecrypto() { 
  document.getElementById('crypto_edit_qrcode').click();
}

function edithandleFileChangedigagesqrcode_imagecrypto(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}

// mobile
 
    function triggerFileInputdigagesqrcode_imagemobile() {
  document.getElementById('mobile_qrcode').click(); 
}

function handleFileChangedigagesqrcode_imagemobile(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}

function edittriggerFileInputdigagesqrcode_imagemobile() { 
  document.getElementById('mobile_edit_qrcode').click();
}

function edithandleFileChangedigagesqrcode_imagemobile(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}


//p2p
 
    function triggerFileInputdigagesqrcode_imagep2p() {
  document.getElementById('p2p_qrcode').click(); 
}

function handleFileChangedigagesqrcode_imagep2p(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}

function edittriggerFileInputdigagesqrcode_imagep2p() { 
  document.getElementById('p2p_edit_qrcode').click();
}

function edithandleFileChangedigagesqrcode_imagep2p(event) {
  const file = event.target.files[0];
  if (file) {
    //alert(`Selected file: ${file.name}`);
  }
}


