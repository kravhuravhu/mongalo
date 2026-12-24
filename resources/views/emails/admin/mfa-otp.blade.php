@extends('emails.layouts.email')
@section('title', 'Your Administrator Verification Code')
@section('body')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding: 32px 36px;">
    <tr><td>
        <p style="font-family:Georgia,serif;font-weight:700;font-size:23px;line-height:1.35;color:#0A1F33;margin:0 0 16px;">Your sign-in verification code</p>
        <p style="font-size:15px;color:#565e68;margin:0 0 12px;">Hello {{ $adminName }},</p>
        <p style="font-size:15px;color:#565e68;margin:0 0 20px;">Enter this one-time code to finish signing in to your administrator account:</p>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBFAF7;border:1px solid #E8DFD2;border-radius:12px;">
            <tr><td align="center" style="padding:22px 14px;font-family:Georgia,serif;font-size:32px;letter-spacing:7px;font-weight:700;color:#0A1F33;">{{ $code }}</td></tr>
        </table>
        <p style="font-size:13px;color:#6A6A7A;margin:20px 0 0;">This code expires in five minutes and can be used once. Never share it, including with another administrator.</p>
        <p style="font-size:13px;color:#6A6A7A;margin:12px 0 0;">If you did not initiate this sign-in, change your password and contact the site administrator immediately.</p>
        <p style="font-size:12px;color:#a67c4e;margin:20px 0 0;">Account Security</p>
    </td></tr>
</table>
@endsection
