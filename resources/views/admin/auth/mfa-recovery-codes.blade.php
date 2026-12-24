<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MFA Recovery Codes | {{ config('app.name', 'Blood Water Spirit') }}</title>
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
</head>
<body class="auth-login">
<div class="login-container" style="display:block;">
    <div class="login-logo"><span class="login-logo-admin">Admin</span></div>
    <p class="login-subtitle">Save your recovery codes</p>
    @if($recoveryEmailSent)
        <p role="status">Your recovery codes have also been sent to your administrator email address.</p>
    @else
        <p role="alert">The recovery email could not be sent. Save these codes now before leaving this page.</p>
    @endif
    <p>Each code can be used once. Keep them private and store them in a secure place. They will not be shown again.</p>
    <ul>
        @foreach($recoveryCodes as $code)
            <li><code>{{ $code }}</code></li>
        @endforeach
    </ul>
    <p><a class="login-btn" style="display:block;text-align:center;text-decoration:none;" href="{{ route('admin.dashboard') }}">Continue to Dashboard</a></p>
</div>
</body>
</html>
