<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Account verification code</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#242424;">
    <h1 style="font-size:22px;">Your account verification code</h1>
    <p>Hello {{ $adminName }},</p>
    <p>Use this one-time code to finish signing in to your administrator account:</p>
    <p style="font-size:28px;letter-spacing:5px;font-weight:bold;">{{ $code }}</p>
    <p>This code expires in five minutes and can only be used once.</p>
    <p>If you did not request this code, do not share it. Consider changing your password.</p>
    <p>{{ config('app.name', 'The Collective') }} Account Security</p>
</body>
</html>
