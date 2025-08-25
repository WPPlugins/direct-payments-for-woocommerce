document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(e) {
        // Popup trigger
        if (e.target.classList.contains('digages-onboard-addacnt-popup-trigger')) {
            const targetId = e.target.getAttribute('data-target');
            const popupContainer = document.getElementById(targetId);
            const overlay = document.querySelector(`.digages-onboard-addacnt-popup-overlay[data-target="${targetId}"]`);

            // Add active class to popup container
            if (popupContainer) {
                popupContainer.classList.add('active');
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
                   // overlay.classList.remove('active');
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

            // e.target.classList.remove('active');
            // document.body.classList.remove('no-scroll');
            window.location.reload();
        }
    });
});