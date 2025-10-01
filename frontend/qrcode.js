// Event delegation for arrow clicks
document.addEventListener('click', function(e) {
    if (e.target.matches('.digages_woodp_qrcscroll_down')) {
        const box = e.target.closest('.digages_woodp_qrcimgBox');
        if (box) {
            box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
        }
    }
});

// Event delegation for image load events
document.addEventListener('load', function(e) {
    if (e.target.matches('.digages_woodp_qrcmyImg')) {
        const img = e.target;
        const box = img.closest('.digages_woodp_qrcimgBox');
        
        if (box && img.naturalWidth === img.naturalHeight) {
            img.classList.add('digages_woodp_qrcsquare');
        }
        
        // Update arrow visibility after image loads
        updateArrowVisibility();
    }
}, true); // Use capture phase for load events

// Function to check and update arrow visibility
function updateArrowVisibility() {
    document.querySelectorAll('.digages_woodp_qrcimgBox').forEach(function(box) {
        const arrow = box.querySelector('.digages_woodp_qrcscroll_down');
        
        if (arrow) {
            // Show arrow if content is taller than box (regardless of square class)
            if (box.scrollHeight > box.clientHeight) {
                arrow.style.display = 'block';
            } else {
                arrow.style.display = 'none';
            }
        }
    });
}

// Run every 100ms
setInterval(updateArrowVisibility, 100);