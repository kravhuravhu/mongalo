<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#07090e">
    <title>@yield('title', 'Error · ' . env('PROJECT_NAME', 'IN.iN'))</title>

    {{-- The in icon files are present in public/images/icons/in. --}}
    <link rel="icon" type="image/svg+xml" href="{{ secure_asset('images/icons/in/icon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ secure_asset('images/icons/in/favicon-32.png') }}">
    <link rel="shortcut icon" href="{{ secure_asset('images/icons/in/favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ secure_asset('images/icons/in/apple-touch-icon.png') }}">
    
    {{-- ─── FONTS + ICON FONT ─── --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
    <link rel="stylesheet" href="{{ secure_asset('css/v160/error.css') }}">
</head>
<body class="err">
    <div class="err__shell">
        <a href="{{ url('/') }}" class="err__brand" aria-label="Arthur Mongalo, home">
            <span class="err__brand-mark">AM</span>
            <span class="err__brand-name">Arthur Mongalo</span>
        </a>
        <main class="error-page">
            <div class="error-page__card">
                @yield('content')
            </div>
        </main>
        <p class="err__foot">&copy; {{ date('Y') }} Arthur Mongalo Ministry</p>
    </div>

</body>
</html>