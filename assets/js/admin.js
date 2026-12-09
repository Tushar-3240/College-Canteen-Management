/**
 * Admin panel — small helpers shared by all admin pages.
 */
(function () {
    // Forms with data-confirm="Question?" ask before submitting (delete, cancel…).
    document.addEventListener('submit', e => {
        const form = e.target.closest('form[data-confirm]');
        if (form && !confirm(form.dataset.confirm)) e.preventDefault();
    });

    // Availability switches submit their form straight away.
    document.querySelectorAll('[data-autosubmit]').forEach(input => {
        input.addEventListener('change', () => input.form.submit());
    });
})();
