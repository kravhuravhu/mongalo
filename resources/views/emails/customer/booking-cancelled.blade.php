@extends('emails.layouts.email')

@section('title', 'Event Booking Cancelled')

@section('header')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#0A1F33;padding:32px 36px 28px;border-bottom:4px solid #B8926A;"><tr><td style="font-family:Georgia,serif;font-size:21px;font-weight:700;color:#ffffff;">{{ env('PROJECT_NAME', 'The Collective') }} <span style="color:#B8926A;">| Booking Update</span></td></tr></table>
@endsection

@section('body')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding:32px 36px;"><tr><td>
    <h2 style="font-family:Georgia,serif;font-size:23px;color:#0A1F33;margin:0 0 16px;">Your event booking was cancelled</h2>
    <p style="font-size:15px;color:#555b66;line-height:1.75;">Hello {{ $registration->name }},</p>
    <p style="font-size:15px;color:#555b66;line-height:1.75;">Your free-event registration has been cancelled and your place released.</p>
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBF7F0;padding:16px;border:1px solid #E8DECE;border-radius:10px;"><tr><td style="color:#0A1F33;font-size:14px;line-height:1.9;">
        <strong>Event:</strong> {{ $event->title }}<br>
        <strong>Reference:</strong> {{ $registration->registration_id }}<br>
        <strong>Status:</strong> Cancelled
    </td></tr></table>
    <p style="font-size:13px;color:#6A6A7A;line-height:1.7;margin-top:20px;">If you did not request this change, <a href="{{ route('contact') }}" style="color:#B8926A;">contact our team</a>.</p>
</td></tr></table>
@endsection

@section('footer')
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding:20px 36px;background:#FBFAF7;border-top:1px solid #E8DECE;"><tr><td style="font-size:12px;color:#6A6A7A;text-align:center;">&copy; {{ date('Y') }} {{ env('PROJECT_NAME', 'The Collective') }} | Booking Updates</td></tr></table>
@endsection
