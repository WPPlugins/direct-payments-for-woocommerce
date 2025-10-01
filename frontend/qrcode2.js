// Event delegation for arrow clicks
document.addEventListener('click', function(e) {
    const scrollDown = e.target.closest('.digages_woodp_qrcscroll_down');
    if (scrollDown) {
        const box = scrollDown.closest('.digages_woodp_qrcimgBox');
        if (box) {
            console.log('scrollHeight:', box.scrollHeight, 'clientHeight:', box.clientHeight);
            box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
        }
    }
});

// Function to check and update arrow visibility
function updateArrowVisibility() {
    document.querySelectorAll('.digages_woodp_qrcimgBox').forEach(function(box) {
        const arrow = box.querySelector('.digages_woodp_qrcscroll_down');
        if (arrow) {
            if (box.scrollHeight > box.clientHeight) {
                arrow.style.display = 'block';
            } else {
                arrow.style.display = 'none';
            }
        }
    });
}

// Check image load and update arrow visibility
document.querySelectorAll('.digages_woodp_qrcmyImg').forEach(function(img) {
    if (img.complete) {
        const box = img.closest('.digages_woodp_qrcimgBox');
        if (box && img.naturalWidth === img.naturalHeight) {
            img.classList.add('digages_woodp_qrcsquare');
        }
        updateArrowVisibility();
    } else {
        img.addEventListener('load', function() {
            const box = img.closest('.digages_woodp_qrcimgBox');
            if (box && img.naturalWidth === img.naturalHeight) {
                img.classList.add('digages_woodp_qrcsquare');
            }
            updateArrowVisibility();
        });
    }
});

// Run on DOM load and periodically
document.addEventListener('DOMContentLoaded', updateArrowVisibility);
setInterval(updateArrowVisibility, 100);