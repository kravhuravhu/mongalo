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
    <p class="login-subtitle">Multi-factor authentication</p>
    @if($errors->any())<div class="login-error">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.mfa.verify') }}" class="login-form">
        @csrf
        <div class="form-group">
            <label for="code">Authenticator or recovery code</label>
            <input id="code" name="code" autocomplete="one-time-code" maxlength="32" required autofocus>
        </div>
        <button type="submit" class="login-btn">Verify and Sign In</button>
    </form>
</div>
</body>
</html>