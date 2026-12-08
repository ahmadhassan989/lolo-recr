<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ asset('css/careers.css') }}?v={{ filemtime(public_path('css/careers.css')) }}">
    <title>@yield('title', 'Careers') · {{ config('app.name') }}</title>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark">{{ strtoupper(substr(config('app.name'), 0, 1)) }}</span>
            <span class="brand-name">{{ config('app.name') }}</span>
        </a>
        <nav class="header-nav">
            <a href="{{ route('home') }}">{{ __('careers.nav_positions') }}</a>
            <a href="{{ route('academy.index') }}">{{ __('careers.nav_academy') }}</a>
            <a href="{{ route('careers.track') }}">{{ __('careers.nav_track') }}</a>
            @php
                $toggleLocale = app()->getLocale() === 'ar' ? 'en' : 'ar';
                $toggleUrl = request()->fullUrlWithQuery(['lang' => $toggleLocale]);
            @endphp
            <a href="{{ $toggleUrl }}" class="lang-toggle">{{ $toggleLocale === 'ar' ? 'العربية' : 'EN' }}</a>
            @auth
                <a href="{{ route('profile.edit') }}">{{ __('careers.nav_profile') }}</a>
                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button type="submit" class="nav-cta">{{ __('careers.nav_logout') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-cta">{{ __('careers.nav_login') }}</a>
            @endauth
        </nav>
    </div>
</header>
<main class="page">
    @yield('content')
</main>
<footer class="site-footer">
    <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
    <span class="footer-note">{{ __('careers.footer_note') }}</span>
    <span class="footer-arkan"><img src="{{ asset('brand/arkan-logo.png') }}" alt="Arkan">{{ __('admin.powered_by_arkan_al_barq') }}</span>
</footer>
</body>
</html>
