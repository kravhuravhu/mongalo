@extends('admin.layouts.admin')
@section('title', 'Administrator Accounts')
@section('page-title', 'Administrator Accounts')
@section('breadcrumb', 'Settings / Administrators')
@section('content')
<div class="security-page accounts-page">
    <header class="security-heading">
        <div>
            <p class="security-eyebrow">Super admin only</p>
            <h2>Manage your team</h2>
            <p>Invite colleagues and control who can access each area. Every sensitive change requires your password and a clear confirmation.</p>
        </div>
        <span class="security-pill">{{ $admins->count() }} accounts</span>
    </header>
    @if($errors->any())
        <div class="security-message security-message--error" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="security-card security-card--full" aria-labelledby="adminInviteHeading">
        <div class="accounts-section-heading">
            <div>
                <h3 id="adminInviteHeading">Invite an administrator</h3>
                <p>They receive a secure link to set their own password and enroll in MFA. No passwords are sent by email.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.admins.store') }}" class="security-form security-create-form" data-security-form>
            @csrf
            <div><label for="new_admin_name">Full name</label><input id="new_admin_name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name"></div>
            <div><label for="new_admin_email">Email address</label><input type="email" id="new_admin_email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off"></div>
            <div><label for="new_admin_role">Initial role</label><select id="new_admin_role" name="role" required>@foreach(\App\Models\Admin::ROLE_LABELS as $value => $label)<option value="{{ $value }}" @selected(old('role', 'admin') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="invite_password">Your current password</label><input type="password" id="invite_password" name="current_password" required autocomplete="current-password"></div>
            <button type="submit" class="security-btn">Create and email invitation <span class="security-mini-spinner" aria-hidden="true"></span></button>
        </form>
    </section>

    <section class="security-card security-card--full" aria-labelledby="currentAdminHeading">
        <div class="accounts-section-heading">
            <div>
                <h3 id="currentAdminHeading">Current administrators</h3>
                <p>Use <strong>Manage account</strong> to change a role, disable access, send a secure password link, or reset MFA.</p>
            </div>
            <span class="security-pill security-pill--success">Protected actions</span>
        </div>
        <div class="security-table-wrap" role="region" aria-label="Current administrators" tabindex="0">
            <table class="security-table accounts-table">
                <thead><tr><th>Administrator</th><th>Role and access</th><th>Two-factor</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($admins as $admin)
                        <tr>
                            <td><strong>{{ $admin->name }}</strong><small>{{ $admin->email }}</small>@if($admin->is($actor))<span class="security-tag">Your account</span>@endif</td>
                            <td><strong>{{ \App\Models\Admin::ROLE_LABELS[$admin->role] ?? 'Unknown role' }}</strong><small><span class="security-pill {{ $admin->is_active ? 'security-pill--success' : 'security-pill--inactive' }}">{{ $admin->is_active ? 'Active' : 'Disabled' }}</span></small></td>
                            <td><span class="security-pill {{ $admin->two_factor_confirmed_at ? 'security-pill--success' : 'security-pill--inactive' }}">{{ $admin->two_factor_confirmed_at ? 'Enabled' : 'Setup needed' }}</span></td>
                            <td>
                                @if($admin->is($actor))
                                    <a class="security-btn security-btn--outline security-btn--small" href="{{ route('admin.security.index') }}">My security settings</a>
                                @else
                                    <button type="button" class="security-btn security-btn--outline security-btn--small" data-manage-admin
                                        data-name="{{ $admin->name }}" data-email="{{ $admin->email }}"
                                        data-role="{{ $admin->role }}" data-active="{{ $admin->is_active ? 1 : 0 }}"
                                        data-mfa="{{ $admin->two_factor_confirmed_at ? 1 : 0 }}"
                                        data-role-url="{{ route('admin.admins.role', $admin) }}"
                                        data-status-url="{{ route('admin.admins.status', $admin) }}"
                                        data-invite-url="{{ route('admin.admins.invite', $admin) }}"
                                        data-mfa-url="{{ route('admin.admins.mfa-reset', $admin) }}"
                                        aria-haspopup="dialog" aria-controls="accountManageDialog">
                                        Manage account <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No administrators found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="accounts-modal" id="accountManageDialog" hidden>
    <div class="accounts-modal__overlay" data-account-close></div>
    <section class="accounts-modal__panel" role="dialog" aria-modal="true" aria-labelledby="accountModalTitle" aria-describedby="accountModalDescription" tabindex="-1">
        <header class="accounts-modal__header">
            <div><p class="security-eyebrow">Administrator management</p><h2 id="accountModalTitle">Manage account</h2></div>
            <button type="button" class="accounts-modal__close" data-account-close aria-label="Close dialog"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <p id="accountModalDescription" class="accounts-modal__intro"></p>
        <div class="accounts-modal__actions" role="group" aria-label="Choose an account action">
            <button type="button" data-account-action="role" aria-pressed="true">Change role</button>
            <button type="button" data-account-action="status" aria-pressed="false">Disable / enable</button>
            <button type="button" data-account-action="invite" aria-pressed="false">Password link</button>
            <button type="button" data-account-action="mfa" aria-pressed="false">Reset MFA</button>
        </div>
        <form id="accountActionForm" method="POST" action="" data-security-form>
            @csrf
            <input id="accountActionMethod" type="hidden" name="_method" value="PATCH">
            <input id="accountStatusValue" type="hidden" name="is_active" disabled>
            <div class="accounts-modal__field" id="accountRoleField">
                <label for="accountRoleSelect">New role</label>
                <select id="accountRoleSelect" name="role" required>
                    @foreach(\App\Models\Admin::ROLE_LABELS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="accounts-modal__notice" id="accountActionNotice" role="status" aria-live="polite"></div>
            <div class="accounts-modal__field">
                <label for="accountConfirmPassword">Your current password</label>
                <input type="password" id="accountConfirmPassword" name="current_password" required autocomplete="current-password" placeholder="Confirm this change with your password">
                <small>Enter your own super-admin password, not the other administrator's password.</small>
            </div>
            <div class="accounts-modal__footer">
                <button type="button" class="security-btn security-btn--outline" data-account-close>Cancel</button>
                <button type="submit" class="security-btn" id="accountActionSubmit">Save role <span class="security-mini-spinner" aria-hidden="true"></span></button>
            </div>
        </form>
    </section>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ secure_asset('css/admin/v160/security-admin.css') }}">
<link rel="stylesheet" href="{{ secure_asset('css/admin/v170/account-management.css') }}">
@endpush
@push('scripts')<script src="{{ secure_asset('js/admin/v170/account-management.js') }}" defer></script>@endpush
