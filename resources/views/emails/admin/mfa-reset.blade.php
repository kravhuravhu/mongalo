@extends('emails.layouts.email')
@section('title', 'Two-Factor Authentication Reset')
@section('body')
    <h2>Your account verification was reset</h2>
    <p>Hello {{ $adminName }},</p>
    <p>A super administrator reset the verification methods on your admin account. Your previous authenticator and recovery codes no longer work.</p>
    <p>On your next sign-in, you will be prompted to enroll in two-factor authentication again.</p>
    <p>If you did not request this, contact the site administrator immediately and change your password.</p>
@endsection
