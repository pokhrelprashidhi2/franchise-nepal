
document.addEventListener('DOMContentLoaded', function () {

    // Mobile navigation
    const menuToggle = document.getElementById('menuToggle');
    const mainNavigation = document.getElementById('mainNavigation');

    if (menuToggle && mainNavigation) {
        menuToggle.addEventListener('click', function () {
            const isOpen = mainNavigation.classList.toggle('active');

            menuToggle.textContent = isOpen ? '✕' : '☰';
            menuToggle.setAttribute('aria-expanded', isOpen);
        });

        mainNavigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                mainNavigation.classList.remove('active');
                menuToggle.textContent = '☰';
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Confirm before deleting
    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            const message = element.dataset.confirm || 'Are you sure?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Automatically hide flash messages
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';

            setTimeout(function () {
                alert.remove();
            }, 400);
        }, 5000);
    });

    // Prevent multiple form submissions
    document.querySelectorAll('form[data-prevent-double-submit]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const button = form.querySelector('button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.textContent = 'Please wait...';
            }
        });
    });

    console.log('Franchise Nepal is ready.');
});
