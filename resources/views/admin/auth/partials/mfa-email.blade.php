<div class="mfa-email">
    <form method="POST" action="{{ route('admin.mfa.email.send') }}" class="mfa-form" data-mfa-email-send>
        @csrf
        <button type="submit" class="mfa-btn mfa-btn--secondary" data-loading-label="Sending your code"><span class="mfa-spinner" aria-hidden="true"></span><span class="mfa-btn-label">Send verification code</span></button>
    </form>
    <div class="mfa-alert mfa-alert--success" role="status" aria-live="polite" data-mfa-email-status @unless(session('email_otp_sent')) hidden @endunless>
        @if(session('email_otp_sent'))Your verification code has been sent to your administrator email address.@endif
    </div>
    <form method="POST" action="{{ route('admin.mfa.email.verify') }}" class="mfa-form" data-mfa-submit>
        @csrf
        <label for="email_code">Email verification code</label>
        <input id="email_code" name="email_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
        <button type="submit" class="mfa-btn" data-loading-label="Verifying email code"><span class="mfa-spinner" aria-hidden="true"></span><span class="mfa-btn-label">{{ $enrolling ? 'Enable email verification' : 'Verify and sign in' }}</span></button>
    </form>
    <p class="mfa-help">If you did not receive a code, check your spam folder. You can request another after 60 seconds.</p>
</div>
