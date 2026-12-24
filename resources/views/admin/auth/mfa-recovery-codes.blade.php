<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('admin.auth.partials.favicons')
    <title>Save Recovery Codes | {{ config('app.name', 'The Collective') }}</title>
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v160/mfa.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v170/auth-experience.css') }}">
</head>
<body class="auth-login mfa-body">
<main class="mfa-card mfa-card--wide">
    <span class="mfa-brand">{{ config('app.name', 'The Collective') }} <span>Admin</span></span>
    <div class="mfa-card__heading"><p class="mfa-eyebrow">Security enabled</p><h1>Save your recovery codes</h1><p>These eight codes each work once if you lose access to your verification method.</p></div>
    @if($recoveryEmailSent)
        <div class="mfa-alert mfa-alert--success" role="status">A copy was sent to your administrator email address.</div>
    @else
        <div class="mfa-alert mfa-alert--error" role="alert">The recovery email could not be delivered. Save these codes securely before leaving.</div>
    @endif
    <ul class="mfa-codes">
        @foreach($recoveryCodes as $code)<li><code>{{ $code }}</code></li>@endforeach
    </ul>
    <p class="mfa-help">Store these codes in a password manager. They will not be displayed again.</p>
    <a class="mfa-btn mfa-btn--link" href="{{ route('admin.dashboard') }}">Continue to dashboard</a>
</main>
</body>
</html>
