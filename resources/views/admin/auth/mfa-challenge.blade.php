<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MFA Verification | {{ config('app.name', 'Blood Water Spirit') }}</title>
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
</head>
<body class="auth-login">
<div class="login-container" style="display:block;">
    <div class="login-logo"><span class="login-logo-admin">Admin</span></div>
    <p class="login-subtitle">Two-factor authentication</p>
    @if($errors->any())<div class="login-error" role="alert">{{ $errors->first() }}</div>@endif

    <h2 style="font-size:1.1rem;">Authenticator or recovery code</h2>
    <form method="POST" action="{{ route('admin.mfa.verify') }}" class="login-form">
        @csrf
        <div class="form-group">
            <label for="code">Authenticator or recovery code</label>
            <input id="code" name="code" autocomplete="one-time-code" maxlength="32" required autofocus>
        </div>
        <button type="submit" class="login-btn">Verify and Sign In</button>
    </form>

    <hr style="margin:1.5rem 0;">
    <h2 style="font-size:1.1rem;">Verify using email instead</h2>
    <p>Send a six-digit code to your administrator email address. It expires after five minutes.</p>
    <form method="POST" action="{{ route('admin.mfa.email.send') }}" class="login-form">
        @csrf
        <button type="submit" class="login-btn">Send Email Verification Code</button>
    </form>
    @if(session('email_otp_sent'))<p role="status">A code has been sent to your administrator email address.</p>@endif
    <form method="POST" action="{{ route('admin.mfa.email.verify') }}" class="login-form">
        @csrf
        <div class="form-group">
            <label for="email_code">Email verification code</label>
            <input id="email_code" name="email_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
        </div>
        <button type="submit" class="login-btn">Verify Email and Sign In</button>
    </form>
</div>
</body>
</html>
