@extends('emails.layouts.email')

@section('title', 'Your Secure ' . ($kind === 'order' ? 'Order' : 'Booking') . ' Link')

@section('header')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#0A1F33;padding:32px 36px 28px;border-bottom:4px solid #B8926A;">
    <tr><td style="font-family:Georgia,serif;font-size:21px;font-weight:700;color:#ffffff;">{{ env('PROJECT_NAME', 'The Collective') }} <span style="color:#B8926A;">| Secure Access</span></td></tr>
</table>
@endsection

@section('body')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding:32px 36px;">
    <tr><td>
        <h2 style="font-family:Georgia,serif;font-size:23px;color:#0A1F33;margin:0 0 16px;">Your private {{ $kind === 'order' ? 'order status' : 'booking management' }} link</h2>
        <p style="color:#555b66;font-size:15px;line-height:1.75;">Hello {{ $name }},</p>
        <p style="color:#555b66;font-size:15px;line-height:1.75;">We received a request to {{ $kind === 'order' ? 'view your order progress' : 'manage your event registration' }} for reference <strong>{{ $reference }}</strong>.</p>
        <table width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" style="padding:20px 0 26px;">
            <a href="{{ $accessUrl }}" style="display:inline-block;background:#B8926A;color:#ffffff;padding:14px 28px;border-radius:30px;font-weight:700;text-decoration:none;font-family:Arial,sans-serif;">{{ $kind === 'order' ? 'View My Order' : 'Manage My Booking' }}</a>
        </td></tr></table>
        <p style="font-size:13px;line-height:1.65;color:#6A6A7A;">This link expires in 30 minutes. Do not forward it. If you did not request it, you can ignore this email.</p>
        <p style="font-size:13px;line-height:1.65;color:#6A6A7A;">For help, <a href="{{ route('contact') }}" style="color:#B8926A;">contact support</a>.</p>
    </td></tr>
</table>
@endsection

@section('footer')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding:20px 36px;background:#FBFAF7;border-top:1px solid #E8DECE;"><tr><td style="font-size:12px;color:#6A6A7A;text-align:center;">&copy; {{ date('Y') }} {{ env('PROJECT_NAME', 'The Collective') }} | Account Service</td></tr></table>
@endsection
