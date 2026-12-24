document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-security-form]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) return;
            const button = event.submitter || form.querySelector('button[type="submit"]');
            if (button?.dataset.confirm && !window.confirm(button.dataset.confirm)) {
                event.preventDefault();
                return;
            }
            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }
        });
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button[aria-busy="true"]').forEach(button => {
            button.disabled = false;
            button.setAttribute('aria-busy', 'false');
        });
    });
});
