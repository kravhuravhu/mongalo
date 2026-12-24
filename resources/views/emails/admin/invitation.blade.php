@extends('emails.layouts.email')
@section('title', 'Admin Account Invitation')
@section('body')
    <h2>Welcome to the administration team</h2>
    <p>Hello {{ $adminName }},</p>
    <p>A super administrator has created an account for you. Use the secure link below to set your password.</p>
    <p><a href="{{ $url }}">Set your admin password</a></p>
    <p>This link expires after 60 minutes and works only once. After setting your password, you will be asked to enroll in two-factor authentication.</p>
    <p>If you did not expect this invitation, contact the site administrator.</p>
@endsection
