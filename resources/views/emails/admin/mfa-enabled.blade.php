<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Two-factor authentication enabled</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#242424;">
    <h1 style="font-size:22px;">Two-factor authentication enabled</h1>
    <p>Hello {{ $adminName }},</p>
    <p>Two-factor authentication has been enabled on your administrator account using {{ $method === 'email' ? 'email verification' : 'an authenticator app' }}.</p>
    <p>Your one-time emergency recovery codes are listed below. Each code can be used once.</p>
    <ul>
        @foreach($recoveryCodes as $code)
            <li><code>{{ $code }}</code></li>
        @endforeach
    </ul>
    <p>Keep this email secure. Anyone with your password and a valid recovery code may be able to access your account.</p>
    <p>If you did not enable this security feature, contact your site administrator immediately.</p>
    <p>{{ config('app.name', 'The Collective') }} Account Security</p>
</body>
</html>
