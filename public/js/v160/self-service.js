document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-self-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) return;
            var question = form.getAttribute('data-confirm');
            if (question && !window.confirm(question)) {
                event.preventDefault();
                return;
            }
            var button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.classList.add('is-loading');
                var label = button.querySelector('.self-button__text');
                if (label) label.textContent = 'Processing...';
            }
        });
    });
});
