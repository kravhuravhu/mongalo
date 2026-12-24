document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-mfa-root]');
    if (!root) return;

    const tabs = Array.from(root.querySelectorAll('[data-mfa-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-mfa-panel]'));

    function selectTab(name, focus = false) {
        const selected = tabs.find(tab => tab.dataset.mfaTab === name) || tabs[0];
        if (!selected) return;
        tabs.forEach(tab => {
            const active = tab === selected;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        panels.forEach(panel => { panel.hidden = panel.dataset.mfaPanel !== selected.dataset.mfaTab; });
        if (focus) selected.focus();
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(tab.dataset.mfaTab));
        tab.addEventListener('keydown', event => {
            const keys = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 };
            if (!(event.key in keys)) return;
            event.preventDefault();
            const next = (keys[event.key] + tabs.length) % tabs.length;
            selectTab(tabs[next].dataset.mfaTab, true);
        });
    });
    selectTab(root.dataset.initialTab);

    function busy(button, state) {
        if (!button) return;
        if (state) {
            button.dataset.originalText = button.querySelector('.mfa-btn-label')?.textContent || button.textContent;
        }
        button.disabled = state;
        button.setAttribute('aria-busy', String(state));
        const label = button.querySelector('.mfa-btn-label');
        if (label) label.textContent = state ? (button.dataset.loadingLabel || 'Loading') + '...' : button.dataset.originalText;
    }

    root.querySelectorAll('form[data-mfa-submit]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) return;
            busy(form.querySelector('button[type="submit"]'), true);
        });
    });
    window.addEventListener('pageshow', () => {
        root.querySelectorAll('button[aria-busy="true"]').forEach(button => busy(button, false));
    });

    const sendForm = root.querySelector('form[data-mfa-email-send]');
    if (!sendForm) return;
    const sendButton = sendForm.querySelector('button[type="submit"]');
    const status = root.querySelector('[data-mfa-email-status]');
    let nextSendAt = 0;

    function inform(message, success) {
        if (!status) return;
        status.hidden = false;
        status.textContent = message;
        status.classList.toggle('mfa-alert--success', success);
        status.classList.toggle('mfa-alert--error', !success);
    }

    sendForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (sendButton.disabled) return;
        const seconds = Math.ceil((nextSendAt - Date.now()) / 1000);
        if (seconds > 0) {
            inform('Please wait ' + seconds + ' seconds before requesting another code.', false);
            return;
        }
        busy(sendButton, true);
        try {
            const response = await fetch(sendForm.action, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(sendForm)
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                if (response.status === 401 && data.redirect) {
                    window.location.assign(data.redirect);
                    return;
                }
                if (response.status === 429 && data.retry_after) nextSendAt = Date.now() + data.retry_after * 1000;
                inform(data.message || 'The verification code could not be sent. Please try again.', false);
                return;
            }
            nextSendAt = Date.now() + 60000;
            inform(data.message || 'Your verification code was sent to your administrator email address.', true);
            root.querySelector('#email_code')?.focus();
        } catch (_error) {
            inform('Unable to contact the server. Check your connection and try again.', false);
        } finally {
            busy(sendButton, false);
        }
    });
});
