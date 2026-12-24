@extends('emails.layouts.email')
@section('title', 'Two-Factor Authentication Enabled')
@section('body')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding:32px 36px;">
    <tr><td>
        <h2 style="font-family:Georgia,serif;font-size:22px;line-height:1.4;color:#0A1F33;margin:0 0 18px;">Two-factor authentication enabled</h2>
        <p style="font-size:15px;color:#565e68;margin:0 0 14px;">Hello {{ $adminName }},</p>
        <p style="font-size:15px;color:#565e68;margin:0 0 18px;">Two-factor authentication is enabled on your administrator account using {{ $method === 'email' ? 'email verification' : 'an authenticator app' }}.</p>
        <p style="font-size:15px;font-weight:700;color:#0A1F33;margin:0 0 12px;">Your recovery codes</p>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBFAF7;border:1px solid #E8DFD2;border-radius:10px;">
            @foreach($recoveryCodes as $code)
                <tr><td style="padding:8px 18px;font-family:monospace;font-size:16px;letter-spacing:1px;color:#0A1F33;">{{ $code }}</td></tr>
            @endforeach
        </table>
        <p style="font-size:13px;color:#6A6A7A;margin:18px 0 0;">Each recovery code works once. Save these codes in a secure password manager. Anyone with your password and a valid code may be able to access your account.</p>
        <p style="font-size:13px;color:#6A6A7A;margin:12px 0 0;">If you did not enable this, contact the site administrator immediately.</p>
        <p style="font-size:12px;color:#a67c4e;margin:20px 0 0;">Account Security</p>
    </td></tr>
</table>
@endsection
