@extends('admin.layouts.admin')
@section('title', 'Administrator Accounts')
@section('page-title', 'Administrator Accounts')
@section('breadcrumb', 'System / Administrators')
@section('content')
<div class="security-page">
    <header class="security-heading"><div><p class="security-eyebrow">Super admin only</p><h2>Team access</h2><p>Invite administrators, assign roles, and manage account access. Sensitive actions require your password.</p></div><span class="security-pill">{{ $admins->count() }} accounts</span></header>
    @if($errors->any())<div class="security-message security-message--error" role="alert">{{ $errors->first() }}</div>@endif
    <section class="security-card security-card--full">
        <h3>Invite a new administrator</h3>
        <p>An invitation will be emailed. The administrator sets their own password and enrolls in two-factor authentication.</p>
        <form method="POST" action="{{ route('admin.admins.store') }}" class="security-form security-create-form" data-security-form>
            @csrf
            <div><label for="new_admin_name">Full name</label><input id="new_admin_name" name="name" value="{{ old('name') }}" required maxlength="255"></div>
            <div><label for="new_admin_email">Email address</label><input type="email" id="new_admin_email" name="email" value="{{ old('email') }}" required maxlength="255"></div>
            <div><label for="new_admin_role">Role</label><select id="new_admin_role" name="role" required><option value="admin" @selected(old('role') !== 'super_admin')>Admin</option><option value="super_admin" @selected(old('role') === 'super_admin')>Super admin</option></select></div>
            <div><label for="invite_password">Your current password</label><input type="password" id="invite_password" name="current_password" required autocomplete="current-password"></div>
            <button type="submit" class="security-btn">Create and send invitation <span class="security-mini-spinner" aria-hidden="true"></span></button>
        </form>
    </section>
    <section class="security-card security-card--full">
        <h3>Current administrators</h3>
        <p>Disabled accounts cannot sign in. Existing sessions are rejected on the next request.</p>
        <div class="security-table-wrap"><table class="security-table">
            <thead><tr><th>Administrator</th><th>Access</th><th>Verification</th><th>Manage account</th></tr></thead>
            <tbody>
            @forelse($admins as $admin)
                <tr>
                    <td><strong>{{ $admin->name }}</strong><small>{{ $admin->email }}</small>@if($admin->is($actor))<span class="security-tag">You</span>@endif</td>
                    <td><span class="security-pill {{ $admin->is_active ? 'security-pill--success' : 'security-pill--inactive' }}">{{ $admin->is_active ? 'Active' : 'Disabled' }}</span><small>{{ $admin->role === 'super_admin' ? 'Super admin' : 'Admin' }}</small></td>
                    <td><span class="security-pill {{ $admin->two_factor_confirmed_at ? 'security-pill--success' : 'security-pill--inactive' }}">{{ $admin->two_factor_confirmed_at ? 'Enabled' : 'Setup needed' }}</span></td>
                    <td>
                        @unless($admin->is($actor))
                            <div class="security-action-group">
                                <form method="POST" action="{{ route('admin.admins.role', $admin) }}" data-security-form class="security-action-form">@csrf @method('PATCH')
                                    <label for="role_{{ $admin->id }}">Role</label><select id="role_{{ $admin->id }}" name="role"><option value="admin" @selected($admin->role === 'admin')>Admin</option><option value="super_admin" @selected($admin->role === 'super_admin')>Super admin</option></select>
                                    <input type="password" name="current_password" aria-label="Your password for role change" autocomplete="current-password" placeholder="Your password" required>
                                    <button type="submit" class="security-btn security-btn--small" data-confirm="Change this administrator's role?">Save role <span class="security-mini-spinner" aria-hidden="true"></span></button>
                                </form>
                                <form method="POST" action="{{ route('admin.admins.status', $admin) }}" data-security-form class="security-action-form">@csrf @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $admin->is_active ? 0 : 1 }}">
                                    <input type="password" name="current_password" aria-label="Your password for access change" autocomplete="current-password" placeholder="Your password" required>
                                    <button type="submit" class="security-btn security-btn--small security-btn--outline" data-confirm="{{ $admin->is_active ? 'Disable this admin account?' : 'Activate this admin account?' }}">{{ $admin->is_active ? 'Disable account' : 'Activate account' }} <span class="security-mini-spinner" aria-hidden="true"></span></button>
                                </form>
                                <form method="POST" action="{{ route('admin.admins.invite', $admin) }}" data-security-form class="security-action-form">@csrf
                                    <input type="password" name="current_password" aria-label="Your password to send invitation" autocomplete="current-password" placeholder="Your password" required>
                                    <button type="submit" class="security-btn security-btn--small security-btn--outline">Send password link <span class="security-mini-spinner" aria-hidden="true"></span></button>
                                </form>
                                <form method="POST" action="{{ route('admin.admins.mfa-reset', $admin) }}" data-security-form class="security-action-form">@csrf
                                    <input type="password" name="current_password" aria-label="Your password to reset MFA" autocomplete="current-password" placeholder="Your password" required>
                                    <button type="submit" class="security-btn security-btn--small security-btn--danger" data-confirm="Reset verification for this administrator? Their active session will expire.">Reset MFA <span class="security-mini-spinner" aria-hidden="true"></span></button>
                                </form>
                            </div>
                        @else <span class="security-note">Use Account Security for your own verification settings.</span> @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No administrators found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ secure_asset('css/admin/v160/security-admin.css') }}">@endpush
@push('scripts')<script src="{{ secure_asset('js/admin/v160/security-admin.js') }}" defer></script>@endpush
