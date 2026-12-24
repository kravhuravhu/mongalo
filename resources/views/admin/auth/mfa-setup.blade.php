<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('admin.auth.partials.favicons')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Set Up Two-Factor Authentication | {{ config('app.name', 'The Collective') }}</title>
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v160/mfa.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v170/auth-experience.css') }}">
    <script src="{{ secure_asset('js/admin/v160/mfa-ui.js') }}" defer></script>
</head>
<body class="auth-login mfa-body">
<main class="mfa-card" data-mfa-root data-initial-tab="{{ session('email_otp_sent') || $errors->has('email_otp') || $errors->has('email_code') ? 'email' : 'authenticator' }}">
    <a class="mfa-brand" href="{{ route('admin.login') }}">{{ config('app.name', 'The Collective') }} <span>Admin</span></a>
    <div class="mfa-card__heading">
        <p class="mfa-eyebrow">Account security</p>
        <h1>Protect your account</h1>
        <p>Choose your verification method. An authenticator app is recommended.</p>
    </div>
    @if(session('status'))<div class="mfa-alert mfa-alert--info" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mfa-alert mfa-alert--error" role="alert">{{ $errors->first() }}</div>@endif

    <div class="mfa-tabs" role="tablist" aria-label="Two-factor setup methods">
        <button type="button" class="mfa-tab" role="tab" id="tab-authenticator" aria-controls="panel-authenticator" aria-selected="true" data-mfa-tab="authenticator">Authenticator app</button>
        <button type="button" class="mfa-tab" role="tab" id="tab-email" aria-controls="panel-email" aria-selected="false" data-mfa-tab="email">Email code</button>
    </div>

    <section class="mfa-panel" id="panel-authenticator" role="tabpanel" aria-labelledby="tab-authenticator" data-mfa-panel="authenticator">
        <div class="mfa-step-heading"><span class="mfa-step-number">01</span><div><h2>Scan to connect</h2><p>Scan the QR code with your authenticator app, then enter the six-digit code.</p></div></div>
        @if($qrCode)
            <div class="mfa-qr"><img src="{{ $qrCode }}" alt="QR code to configure your authenticator" width="240" height="240"></div>
        @else
            <div class="mfa-alert mfa-alert--info">QR display is unavailable. Use the manual setup key.</div>
        @endif
        <details class="mfa-details"><summary>Enter the setup key manually</summary><code class="mfa-secret">{{ $secret }}</code><p><a href="{{ $otpauthUri }}">Open in authenticator app</a></p></details>
        <form method="POST" action="{{ route('admin.mfa.setup.confirm') }}" class="mfa-form" data-mfa-submit>
            @csrf
            <label for="code">Authenticator code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
            <button type="submit" class="mfa-btn" data-loading-label="Verifying code"><span class="mfa-spinner" aria-hidden="true"></span><span class="mfa-btn-label">Enable authenticator</span></button>
        </form>
    </section>

    <section class="mfa-panel" id="panel-email" role="tabpanel" aria-labelledby="tab-email" data-mfa-panel="email" hidden>
        <div class="mfa-step-heading"><span class="mfa-step-number">02</span><div><h2>Verify by email</h2><p>Receive a single-use code at your administrator email address. It expires after five minutes.</p></div></div>
        @include('admin.auth.partials.mfa-email', ['enrolling' => true])
    </section>
    <p class="mfa-footnote">Never share verification codes or recovery codes with anyone.</p>
</main>
</body>
</html>
