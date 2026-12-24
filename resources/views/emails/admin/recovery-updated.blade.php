@extends('emails.layouts.email')
@section('title', 'New Admin Recovery Codes')
@section('body')
    <h2>New recovery codes generated</h2>
    <p>Hello {{ $adminName }},</p>
    <p>Your previous admin recovery codes have been revoked. Keep the new codes in a secure password manager.</p>
    <ul>
        @foreach($recoveryCodes as $code)<li><code>{{ $code }}</code></li>@endforeach
    </ul>
    <p>Each code works once. If you did not make this change, contact the site administrator immediately.</p>
@endsection
