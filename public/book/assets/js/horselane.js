'use strict';
document.addEventListener('DOMContentLoaded', () => {
    const summary = document.querySelector('[data-error-summary]');
    if (summary) summary.focus();
    const toast = document.getElementById('example-toast');
    document.querySelectorAll('[data-demo-feedback]').forEach(button => {
        button.addEventListener('click', () => {
            if (!toast || !window.bootstrap) return;
            toast.querySelector('[data-toast-body]').textContent = button.dataset.demoFeedback;
            bootstrap.Toast.getOrCreateInstance(toast, {delay: 5000}).show();
        });
    });
    document.querySelectorAll('.hl-section-nav a').forEach(link => {
        link.addEventListener('click', () => {
            document.querySelectorAll('.hl-section-nav a').forEach(item => item.removeAttribute('aria-current'));
            link.setAttribute('aria-current', 'location');
            const sidebar = document.querySelector('.hl-sidebar');
            if (sidebar && window.innerWidth < 992 && window.bootstrap) bootstrap.Offcanvas.getInstance(sidebar)?.hide();
        });
    });
});
