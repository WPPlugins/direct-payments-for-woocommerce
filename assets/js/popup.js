document.addEventListener("DOMContentLoaded", function () {
    //console.log("loaded");

        // Get the modal 
        // Handle opening popups
        document.querySelectorAll('[data-bs-toggle="digages_popup"]').forEach(button => {
            button.addEventListener('click', function () {
                const target = document.querySelector(this.getAttribute('data-bs-target'));
                if (target) {
                    target.style.display = 'block';
                    target.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('digages-popup-open');
                }
            });
        });

        // Handle closing popups
        document.querySelectorAll('.digages_popup .digages_close').forEach(closeButton => {
            closeButton.addEventListener('click', function () {
                const popup = this.closest('.digages_popup');
                popup.style.display = 'none';
                popup.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('digages-popup-open');
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            const popup = document.querySelector('.digages_popup[aria-hidden="false"]');
            if (popup) {
                popup.style.display = 'none';
                popup.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('digages-popup-open');
            }
        });

});

