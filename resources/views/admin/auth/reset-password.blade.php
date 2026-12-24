<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Reset Password | {{ env('PROJECT_NAME', 'Blood Water Spirit') }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;0,900;1,400;1,700&family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" />

    <!-- Admin CSS v1.5.0 -->
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/app.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v150/auth.css') }}">
    <link rel="stylesheet" href="{{ secure_asset('css/admin/v170/auth-experience.css') }}">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ secure_asset('images/icons/in/icon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ secure_asset('images/icons/in/favicon-32.png') }}">
    <link rel="shortcut icon" href="{{ secure_asset('images/icons/in/favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ secure_asset('images/icons/in/apple-touch-icon.png') }}">
</head>

<body class="auth-login auth-reset-password">

<div class="admin-overlay" id="adminLoader">
    <div class="admin-overlay__spinner">
        <div class="admin-overlay__ring admin-overlay__ring--1"></div>
        <div class="admin-overlay__ring admin-overlay__ring--2"></div>
        <div class="admin-overlay__ring admin-overlay__ring--3"></div>
        <span class="admin-overlay__text">Loading...</span>
    </div>
</div>

<div class="login-container" id="resetContainer" style="display: none;">

    {{-- LOGO --}}
    <div class="login-logo">
        <img
            src="{{ secure_asset('images/icons/in/icon.svg') }}"
            alt="iN Admin"
            class="login-logo-img"
        >
        <span class="login-logo-admin">Admin</span>
    </div>

    <p class="login-subtitle">
        Create a new password for your admin account
    </p>

    {{-- SUCCESS MESSAGE --}}
    @if(session('status'))
        <div class="reset-success">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- VALIDATION ERRORS --}}
    @if($errors->any())
        <div class="login-error">
            <i class="fas fa-exclamation-circle"></i>
            <div>
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- RESET PASSWORD FORM --}}
    <form
        method="POST"
        action="{{ route('admin.reset-password.update') }}"
        class="login-form form-loading"
        id="resetPasswordForm"
    >
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ old('email', $email) }}">

        {{-- EMAIL --}}
        <div class="form-group">
            <label for="email_display">Admin Email Address</label>

            <input
                type="email"
                id="email_display"
                value="{{ old('email', $email) }}"
                readonly
            >
        </div>

        {{-- NEW PASSWORD --}}
        <div class="form-group reset-password-group">

            <label for="password">New Password</label>

            <div class="reset-password-input">
                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Enter your new password"
                    minlength="12"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="reset-password-toggle"
                    data-target="password"
                    aria-label="Show password"
                >
                    <i class="fas fa-eye"></i>
                </button>
            </div>

            @error('password')
                <span class="form-error">{{ $message }}</span>
            @enderror

            <div class="reset-strength">
                <div class="reset-strength__track">
                    <div id="passwordStrengthBar"></div>
                </div>

                <span id="passwordStrengthText">
                    Password strength
                </span>
            </div>

            <small class="reset-password-hint">
                Use at least 12 characters. Longer passphrases are encouraged;
                a mix of character types can also improve strength.
            </small>

        </div>

        {{-- CONFIRM PASSWORD --}}
        <div class="form-group reset-password-group">

            <label for="password_confirmation">
                Confirm New Password
            </label>

            <div class="reset-password-input">
                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    placeholder="Enter your password again"
                    minlength="12"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="reset-password-toggle"
                    data-target="password_confirmation"
                    aria-label="Show password"
                >
                    <i class="fas fa-eye"></i>
                </button>
            </div>

            <span class="form-error" id="confirmationError"></span>

            <div id="passwordMatchMessage"></div>

        </div>

        {{-- SUBMIT --}}
        <button
            type="submit"
            class="login-btn"
            id="resetPasswordBtn"
        >
            <i class="fas fa-shield-alt"></i>
            Reset Password
        </button>

    </form>

    {{-- FOOTER --}}
    <div class="login-footer">
        {{ env('PROJECT_NAME', 'Blood Water Spirit') }}
        · <span>Admin Panel</span>
    </div>

    <div class="reset-security-note">
        <i class="fas fa-lock"></i>
        Your password is securely protected.
    </div>

    <div class="reset-back-link">
        <a href="{{ route('admin.login') }}" class="forgot-password-link">
            <i class="fas fa-arrow-left"></i>
            Back to Admin Login
        </a>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const loader = document.getElementById('adminLoader');
    const container = document.getElementById('resetContainer');

    const password = document.getElementById('password');
    const confirmation = document.getElementById('password_confirmation');

    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');

    const matchMessage = document.getElementById('passwordMatchMessage');
    const confirmationError = document.getElementById('confirmationError');

    const form = document.getElementById('resetPasswordForm');
    const submitButton = document.getElementById('resetPasswordBtn');

    // ─── SHOW PAGE ───
    if (container) {
        container.style.display = 'block';
    }

    // ─── LOADING OVERLAY ───
    if (loader) {
        loader.classList.add('admin-overlay--visible');

        window.addEventListener('load', function () {
            setTimeout(function () {
                loader.classList.remove('admin-overlay--visible');
            }, 200);
        });

        setTimeout(function () {
            loader.classList.remove('admin-overlay--visible');
        }, 3000);
    }

    // ─── SHOW / HIDE PASSWORD ───
    document.querySelectorAll('.reset-password-toggle').forEach(function (button) {

        button.addEventListener('click', function () {

            const input = document.getElementById(this.dataset.target);
            const visible = input.type === 'password';

            input.type = visible ? 'text' : 'password';

            this.innerHTML = visible
                ? '<i class="fas fa-eye-slash"></i>'
                : '<i class="fas fa-eye"></i>';

            this.setAttribute(
                'aria-label',
                visible ? 'Hide password' : 'Show password'
            );
        });

    });

    // ─── PASSWORD STRENGTH ───
    function checkStrength(value) {

        let score = 0;

        if (value.length >= 12) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/[0-9]/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;

        const levels = [
            { text: 'Password strength', width: '0%', color: 'transparent' },
            { text: 'Weak password', width: '25%', color: '#dc3545' },
            { text: 'Fair password', width: '50%', color: '#e0a800' },
            { text: 'Good password', width: '75%', color: '#2c6e7f' },
            { text: 'Strong password', width: '100%', color: '#28a745' }
        ];

        const level = value.length === 0
            ? levels[0]
            : levels[score];

        strengthBar.style.width = level.width;
        strengthBar.style.background = level.color;

        strengthText.textContent = level.text;
        strengthText.style.color = level.color;
    }

    // ─── PASSWORD CONFIRMATION ───
    function checkPasswordMatch() {

        const first = password.value;
        const second = confirmation.value;

        confirmationError.textContent = '';

        if (!second) {
            matchMessage.innerHTML = '';
            return false;
        }

        if (first === second) {

            matchMessage.innerHTML =
                '<i class="fas fa-check-circle"></i> Passwords match';

            matchMessage.className = 'reset-password-match success';

            return true;

        }

        matchMessage.innerHTML =
            '<i class="fas fa-times-circle"></i> Passwords do not match';

        matchMessage.className = 'reset-password-match error';

        return false;
    }

    password.addEventListener('input', function () {
        checkStrength(this.value);
        checkPasswordMatch();
    });

    confirmation.addEventListener('input', checkPasswordMatch);

    // ─── FORM SUBMISSION ───
    form.addEventListener('submit', function (event) {

        confirmationError.textContent = '';

        if (password.value.length < 12) {
            event.preventDefault();

            confirmationError.textContent =
                'Your password must contain at least 12 characters.';

            password.focus();
            return;
        }

        if (password.value !== confirmation.value) {
            event.preventDefault();

            confirmationError.textContent =
                'Your passwords do not match.';

            confirmation.focus();
            return;
        }

        submitButton.disabled = true;

        submitButton.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Updating Password...';

        if (loader) {
            loader.classList.add('admin-overlay--visible');
        }

    });

});
</script>

</body>
</html>
