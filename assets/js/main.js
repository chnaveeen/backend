// Common Frontend JavaScript for Nightshift

document.addEventListener('DOMContentLoaded', () => {
    // Mobile Navigation Toggle
    const menuToggle = document.getElementById('menuToggle');
    const mobilePanel = document.getElementById('mobilePanel');
    const iconOpen = document.getElementById('menuIconOpen');
    const iconClose = document.getElementById('menuIconClose');

    if (menuToggle && mobilePanel) {
        menuToggle.addEventListener('click', () => {
            const open = mobilePanel.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', open);
            if (iconOpen && iconClose) {
                iconOpen.style.display = open ? 'none' : 'block';
                iconClose.style.display = open ? 'block' : 'none';
            }
        });
    }

    // Password Visibility Toggles
    document.querySelectorAll('.toggle-visibility').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const input = document.getElementById(targetId);
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
            }
        });
    });
});

// Helper function to display form banners
function showBanner(bannerEl, message, isSuccess = false) {
    if (!bannerEl) return;
    bannerEl.innerText = message;
    bannerEl.className = 'form-banner-custom ' + (isSuccess ? 'success' : 'error');
    bannerEl.style.display = 'block';
}

// Helper to hide form banners
function hideBanner(bannerEl) {
    if (!bannerEl) return;
    bannerEl.style.display = 'none';
    bannerEl.innerText = '';
}
