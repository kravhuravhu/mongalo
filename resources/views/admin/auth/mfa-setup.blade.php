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
    <p class="login-subtitle">Set up two-factor authentication</p>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<div class="login-error" role="alert">{{ $errors->first() }}</div>@endif

    <h2 style="font-size:1.1rem;">Option 1: Authenticator app (recommended)</h2>
    <p>Scan the QR code using your authenticator app, then enter its six-digit code.</p>
    @if($qrCode)
        <p style="text-align:center;"><img src="{{ $qrCode }}" alt="Authenticator setup QR code" width="240" height="240" style="max-width:100%;height:auto;"></p>
    @else
        <p>QR display is unavailable on this server. Use the manual setup key below.</p>
    @endif
    <p>Manual setup key:</p>
    <p><code style="word-break:break-all;">{{ $secret }}</code></p>
    <p><a href="{{ $otpauthUri }}">Open in authenticator app</a></p>
    <form method="POST" action="{{ route('admin.mfa.setup.confirm') }}" class="login-form">
        @csrf
        <div class="form-group">
            <label for="code">Six-digit authenticator code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
        </div>
        <button type="submit" class="login-btn">Enable Authenticator MFA</button>
    </form>

    <hr style="margin:1.5rem 0;">
    <h2 style="font-size:1.1rem;">Option 2: Email verification</h2>
    <p>Use your administrator email address to receive a single-use code instead. Codes expire after five minutes.</p>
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
        <button type="submit" class="login-btn">Enable Email MFA</button>
    </form>
</div>
</body>
</html>
