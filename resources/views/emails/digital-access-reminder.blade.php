@extends('emails.layouts.email')

@section('title', 'Your Existing Digital Book Access')

@section('body')
    <h2 style="color:#0A1F33;font-size:22px;margin:0 0 16px;">Your digital book is still available</h2>
    <p>You already have an active paid download for <strong>{{ $bookTitle }}</strong>.
        No new purchase or charge was made for this book.</p>
    <p><a href="{{ $downloadUrl }}" style="display:inline-block;padding:12px 24px;background:#B8926A;color:#0A1F33;text-decoration:none;border-radius:6px;font-weight:700;">Download your book</a></p>
    <p style="font-size:13px;">Your existing download access expires on
        <strong>{{ $expiresAt->format('j F Y, H:i') }}</strong>.</p>
    <p style="font-size:13px;">If you did not request this reminder, you may ignore it.
        The link was sent only to the address on your original order. Do not share it.</p>
@endsection
