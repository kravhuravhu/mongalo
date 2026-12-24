// A single accessible confirmation dialog replaces four repeated row forms.
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('accountManageDialog');
    const form = document.getElementById('accountActionForm');
    if (!modal || !form) return;

    const heading = document.getElementById('accountModalTitle');
    const description = document.getElementById('accountModalDescription');
    const notice = document.getElementById('accountActionNotice');
    const roleField = document.getElementById('accountRoleField');
    const roleSelect = document.getElementById('accountRoleSelect');
    const method = document.getElementById('accountActionMethod');
    const statusValue = document.getElementById('accountStatusValue');
    const password = document.getElementById('accountConfirmPassword');
    const submit = document.getElementById('accountActionSubmit');
    const actionButtons = [...modal.querySelectorAll('[data-account-action]')];
    let target = null;
    let action = 'role';
    let returnFocus = null;

    const actions = {
        role: {
            url: 'roleUrl', title: 'Change role', submit: 'Save role',
            explanation: 'A new role changes which administration features this person can access. Their existing session will use the new permissions on the next request.'
        },
        status: {
            url: 'statusUrl', title: 'Change account access', submit: 'Update account access',
            explanation: 'Disabling this account prevents sign-in and blocks its current sessions on the next request. You can enable it again later.'
        },
        invite: {
            url: 'inviteUrl', title: 'Email a secure password link', submit: 'Send password link',
            explanation: 'A one-time link will be emailed to the administrator. The previous invitation or password link becomes invalid. No password is shown or emailed.'
        },
        mfa: {
            url: 'mfaUrl', title: 'Reset two-factor authentication', submit: 'Reset MFA',
            explanation: 'The current authenticator and recovery codes will be revoked. This administrator must enroll again on the next sign-in. A security notification must be sent first.'
        }
    };

    const selectedAction = (type) => {
        if (!target || !actions[type]) return;
        action = type;
        const settings = actions[type];
        heading.textContent = settings.title;
        form.action = target.dataset[settings.url];
        method.disabled = type === 'invite' || type === 'mfa';
        statusValue.disabled = type !== 'status';
        statusValue.value = target.dataset.active === '1' ? '0' : '1';
        roleField.hidden = type !== 'role';
        roleSelect.disabled = type !== 'role';
        roleSelect.value = target.dataset.role;
        const disable = type === 'status' && target.dataset.active === '1';
        const statusNote = type === 'status'
            ? (disable ? 'You are about to disable this account.' : 'You are about to enable this account.')
            : '';
        notice.textContent = statusNote + (statusNote ? ' ' : '') + settings.explanation;
        submit.textContent = type === 'status' ? (disable ? 'Disable account' : 'Enable account') : settings.submit;
        submit.classList.toggle('security-btn--danger', type === 'mfa' || disable);
        actionButtons.forEach(button => button.setAttribute('aria-pressed', button.dataset.accountAction === type ? 'true' : 'false'));
        password.value = '';
    };

    const close = () => {
        modal.hidden = true;
        document.body.classList.remove('accounts-modal-open');
        password.value = '';
        if (returnFocus?.isConnected) returnFocus.focus();
        target = null;
    };

    document.querySelectorAll('[data-manage-admin]').forEach(button => {
        button.addEventListener('click', () => {
            target = button;
            returnFocus = button;
            description.textContent = 'Managing ' + target.dataset.name + ' (' + target.dataset.email + '). Choose an action, review its impact, and verify with your password.';
            modal.hidden = false;
            document.body.classList.add('accounts-modal-open');
            selectedAction('role');
            modal.querySelector('[data-account-action="role"]').focus();
        });
    });

    actionButtons.forEach(button => button.addEventListener('click', () => selectedAction(button.dataset.accountAction)));
    modal.querySelectorAll('[data-account-close]').forEach(button => button.addEventListener('click', close));
    modal.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); close(); return; }
        if (event.key !== 'Tab') return;
        const focusable = [...modal.querySelectorAll('button:not([disabled]), select:not([disabled]), input:not([disabled])')]
            .filter(node => node.getClientRects().length > 0);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    form.addEventListener('submit', event => {
        if (!target || !form.checkValidity()) { event.preventDefault(); return; }
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => { submit.disabled = false; submit.removeAttribute('aria-busy'); });
});
