@extends('admin.layouts.admin')
@section('title', 'Account Security')
@section('page-title', 'Account Security')
@section('breadcrumb', 'Settings / Account Security')
@section('content')
<div class="security-page">
    <header class="security-heading"><div><p class="security-eyebrow">Admin profile</p><h2>Sign-in and recovery</h2><p>Manage your verification methods and emergency recovery options.</p></div><span class="security-pill security-pill--success">Two-factor enabled</span></header>
    @if($errors->any())<div class="security-message security-message--error" role="alert">{{ $errors->first() }}</div>@endif
    <div class="security-grid">
        <section class="security-card">
            <div class="security-card__icon"><i class="fas fa-shield-alt" aria-hidden="true"></i></div>
            <h3>Verification methods</h3>
            <p>Authenticator apps and email verification are available when you sign in. Email codes expire after five minutes.</p>
            <dl class="security-facts"><div><dt>Authenticator app</dt><dd>{{ $authenticatorConfigured ? 'Configured' : 'Not configured' }}</dd></div><div><dt>Email OTP</dt><dd>Available</dd></div><div><dt>Role</dt><dd>{{ $admin->role === 'super_admin' ? 'Super admin' : 'Admin' }}</dd></div></dl>
            <form method="POST" action="{{ route('admin.security.reset-authenticator') }}" data-security-form class="security-form">
                @csrf
                <label for="authenticator_password">Current password</label>
                <input type="password" name="current_password" id="authenticator_password" required autocomplete="current-password">
                <p class="security-note">Restarting enrollment revokes the existing authenticator and all recovery codes. Your admin session will end.</p>
                <button class="security-btn" type="submit" data-confirm="Restart MFA enrollment and revoke the existing recovery codes?">Restart MFA enrollment <span class="security-mini-spinner" aria-hidden="true"></span></button>
            </form>
        </section>
        <section class="security-card">
            <div class="security-card__icon"><i class="fas fa-key" aria-hidden="true"></i></div>
            <h3>Recovery codes</h3>
            <p>Generate a fresh set of eight single-use recovery codes. Your existing recovery codes will be revoked immediately.</p>
            <form method="POST" action="{{ route('admin.security.recovery.regenerate') }}" data-security-form class="security-form">
                @csrf
                <label for="recovery_password">Current password</label>
                <input type="password" name="current_password" id="recovery_password" required autocomplete="current-password">
                <p class="security-note">Codes appear once on screen. We also try to email them to your registered admin address.</p>
                <button class="security-btn" type="submit" data-confirm="Replace all existing recovery codes?">Generate new recovery codes <span class="security-mini-spinner" aria-hidden="true"></span></button>
            </form>
        </section>
    </div>
    @if($admin->role === 'super_admin')
        <p class="security-help-link"><a href="{{ route('admin.admins.index') }}">Manage administrator accounts and access <i class="fas fa-arrow-right" aria-hidden="true"></i></a></p>
    @endif
</div>
@endsection
@push('styles')<link rel="stylesheet" href="{{ secure_asset('css/admin/v160/security-admin.css') }}">@endpush
@push('scripts')<script src="{{ secure_asset('js/admin/v160/security-admin.js') }}" defer></script>@endpush
