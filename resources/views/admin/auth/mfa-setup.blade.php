<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Up MFA | {{ config('app.name', 'Blood Water Spirit') }}</title>
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
</head>
<body class="auth-login">
<div class="login-container" style="display:block;">
    <div class="login-logo"><span class="login-logo-admin">Admin</span></div>
    <p class="login-subtitle">Set up multi-factor authentication</p>
    @if($errors->any())<div class="login-error">{{ $errors->first() }}</div>@endif
    <p>Open your authenticator app and add an account using this setup key:</p>
    <p><code style="word-break:break-all;">{{ $secret }}</code></p>
    <p>If your authenticator supports setup links, use:</p>
    <p><a href="{{ $otpauthUri }}">Open in authenticator app</a></p>
    <form method="POST" action="{{ route('admin.mfa.setup.confirm') }}" class="login-form">
        @csrf
        <div class="form-group">
            <label for="code">6-digit authenticator code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
        </div>
        <button type="submit" class="login-btn">Enable MFA</button>
    </form>
</div>
</body>
</html>