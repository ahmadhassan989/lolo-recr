<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} — {{ __('admin.instructor_portal') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            <nav class="sticky top-0 z-30 border-b border-white/10 bg-ark-navy text-white shadow-md">
                <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-6">
                        <a href="{{ route('instructor.dashboard') }}" class="flex shrink-0 items-center gap-2 font-bold">
                            <img src="{{ asset('brand/arkan-logo.png') }}" alt="" class="h-7 w-7 object-contain">
                            <span class="hidden sm:inline">{{ __('admin.instructor_portal') }}</span>
                        </a>
                        <div class="flex items-center gap-1 text-sm">
                            <a href="{{ route('instructor.dashboard') }}" class="rounded-md px-3 py-1.5 {{ request()->routeIs('instructor.dashboard') ? 'bg-white/15 font-semibold' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">{{ __('admin.nav_dashboard') }}</a>
                            <a href="{{ route('instructor.courses.index') }}" class="rounded-md px-3 py-1.5 {{ request()->routeIs('instructor.courses.*') ? 'bg-white/15 font-semibold' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">{{ __('admin.nav_my_courses') }}</a>
                            <a href="{{ route('instructor.enrollments.index') }}" class="rounded-md px-3 py-1.5 {{ request()->routeIs('instructor.enrollments.*') ? 'bg-white/15 font-semibold' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">{{ __('admin.nav_students') }}</a>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-3 text-sm">
                        <span class="flex gap-1">
                            <a href="{{ request()->fullUrlWithQuery(['lang' => 'ar']) }}" class="rounded px-1.5 py-0.5 text-xs font-semibold {{ app()->getLocale() === 'ar' ? 'bg-white/20' : 'text-white/60 hover:text-white' }}">ع</a>
                            <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" class="rounded px-1.5 py-0.5 text-xs font-semibold {{ app()->getLocale() === 'en' ? 'bg-white/20' : 'text-white/60 hover:text-white' }}">EN</a>
                        </span>
                        <a href="{{ route('profile.edit') }}" class="hidden text-white/80 hover:text-white sm:inline">{{ Auth::user()->name }}</a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="rounded-md border border-white/25 px-2.5 py-1 text-xs font-semibold text-white/85 hover:bg-white/10 hover:text-white">{{ __('Log Out') }}</button>
                        </form>
                    </div>
                </div>
            </nav>

            @isset($header)
                <header class="bg-white shadow">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            @if (session('success') || session('error'))
                <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                    @if (session('success'))
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
                    @endif
                </div>
            @endif

            <main>
                {{ $slot }}
            </main>
        </div>

        @stack('scripts')
    </body>
</html>
