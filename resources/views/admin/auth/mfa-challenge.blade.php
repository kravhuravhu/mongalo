<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('admin.auth.partials.favicons')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verify Sign-In | {{ config('app.name', 'The Collective') }}</title>
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v160/mfa.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v170/auth-experience.css') }}">
    <script src="{{ secure_asset('js/admin/v160/mfa-ui.js') }}" defer></script>
</head>
<body class="auth-login mfa-body">
<main class="mfa-card" data-mfa-root data-initial-tab="{{ session('email_otp_sent') || $errors->has('email_otp') || $errors->has('email_code') ? 'email' : ($errors->has('code') && old('method') === 'recovery' ? 'recovery' : ($hasAuthenticator ? 'authenticator' : 'email')) }}">
    <a class="mfa-brand" href="{{ route('admin.login') }}">{{ config('app.name', 'The Collective') }} <span>Admin</span></a>
    <div class="mfa-card__heading">
        <p class="mfa-eyebrow">Secure sign-in</p>
        <h1>Verify it's you</h1>
        <p>Select how you would like to verify this sign-in.</p>
    </div>
    @if($errors->any())<div class="mfa-alert mfa-alert--error" role="alert">{{ $errors->first() }}</div>@endif
    @if(!$hasAuthenticator)<div class="mfa-alert mfa-alert--info" role="status">Authenticator verification is not configured on this account. Use email or a recovery code.</div>@endif

    <div class="mfa-tabs" role="tablist" aria-label="Sign-in verification methods">
        @if($hasAuthenticator)<button type="button" class="mfa-tab" role="tab" id="tab-authenticator" aria-controls="panel-authenticator" data-mfa-tab="authenticator">Authenticator app</button>@endif
        <button type="button" class="mfa-tab" role="tab" id="tab-email" aria-controls="panel-email" data-mfa-tab="email">Email code</button>
        <button type="button" class="mfa-tab" role="tab" id="tab-recovery" aria-controls="panel-recovery" data-mfa-tab="recovery">Recovery code</button>
    </div>

    @if($hasAuthenticator)
    <section class="mfa-panel" id="panel-authenticator" role="tabpanel" aria-labelledby="tab-authenticator" data-mfa-panel="authenticator">
        <div class="mfa-step-heading"><span class="mfa-step-number">01</span><div><h2>Authenticator code</h2><p>Enter the current six-digit code from your authenticator app.</p></div></div>
        <form method="POST" action="{{ route('admin.mfa.verify') }}" class="mfa-form" data-mfa-submit>
            @csrf
            <input type="hidden" name="method" value="authenticator">
            <label for="code">Six-digit code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
            <button type="submit" class="mfa-btn" data-loading-label="Verifying code"><span class="mfa-spinner" aria-hidden="true"></span><span class="mfa-btn-label">Verify and sign in</span></button>
        </form>
    </section>
    @endif

    <section class="mfa-panel" id="panel-email" role="tabpanel" aria-labelledby="tab-email" data-mfa-panel="email" hidden>
        <div class="mfa-step-heading"><span class="mfa-step-number">02</span><div><h2>Email verification</h2><p>Request a code sent to your administrator email address. Each code expires after five minutes.</p></div></div>
        @include('admin.auth.partials.mfa-email', ['enrolling' => false])
    </section>

    <section class="mfa-panel" id="panel-recovery" role="tabpanel" aria-labelledby="tab-recovery" data-mfa-panel="recovery" hidden>
        <div class="mfa-step-heading"><span class="mfa-step-number">03</span><div><h2>Use a recovery code</h2><p>Enter one of your unused recovery codes. Each code works only once.</p></div></div>
        <form method="POST" action="{{ route('admin.mfa.verify') }}" class="mfa-form" data-mfa-submit>
            @csrf
            <input type="hidden" name="method" value="recovery">
            <label for="recovery_code">Recovery code</label>
            <input id="recovery_code" name="code" autocomplete="off" maxlength="32" placeholder="XXXXX-XXXXX" required>
            <button type="submit" class="mfa-btn" data-loading-label="Checking recovery code"><span class="mfa-spinner" aria-hidden="true"></span><span class="mfa-btn-label">Verify recovery code</span></button>
        </form>
    </section>
    <p class="mfa-footnote">Verification codes are private. Our team will never ask you to disclose them.</p>
</main>
</body>
</html>
