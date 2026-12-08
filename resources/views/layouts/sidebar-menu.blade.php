@php
    $user = Auth::user();
    $navItems = $navItems ?? [];
    $adminItems = $adminItems ?? [];
    $homeRoute = $homeRoute ?? 'projects.index';
    $isMobile = $isMobile ?? false;
@endphp

<div class="flex h-full flex-col bg-white">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
        <a href="{{ route($homeRoute) }}" class="flex items-center gap-2.5 text-ark-navy">
            <img src="{{ asset('brand/arkan-logo.png') }}" alt="Arkan" class="h-9 w-9 object-contain">
            <span class="text-lg font-semibold tracking-tight">{{ config('app.name', 'Arkan Academy') }}</span>
        </a>
        @if ($isMobile)
            <button @click="sidebarOpen = false" class="rounded-md p-1.5 text-slate-500 hover:text-slate-800">
                <svg class="h-5 w-5" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        @endif
    </div>

    <nav class="flex-1 overflow-y-auto px-4 py-6">
        <div class="space-y-1">
            @foreach ($navItems as $item)
                @php
                    $allowed = true;
                    if (isset($item['can'])) {
                        $allowed = $user->can($item['can']);
                    }
                    if (isset($item['role'])) {
                        $allowed = $allowed && $user->hasRole($item['role']);
                    }
                @endphp
                @if ($allowed)
                    @php
                        $active = request()->routeIs($item['match']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-ark-navy text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ __($item['label']) }}
                    </a>
                @endif
            @endforeach
        </div>

        @if ($user->hasRole('super_admin') && ! empty($adminItems))
            <div class="mt-6 text-xs font-semibold uppercase tracking-wide text-ark-primary">
                {{ __('admin.admin') }}
            </div>
            <div class="mt-2 space-y-1">
                @foreach ($adminItems as $item)
                    @php
                        $active = request()->routeIs($item['match']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-ark-navy text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ __($item['label']) }}
                    </a>
                @endforeach
            </div>
        @endif
    </nav>

    <div class="border-t border-slate-200 px-5 py-4">
        <div class="text-sm font-semibold text-slate-800">{{ $user->name }}</div>
        <div class="text-xs text-slate-500">{{ $user->email }}</div>
        <div class="mt-3 flex items-center gap-3 text-sm">
            <a href="{{ route('profile.edit') }}" class="text-slate-600 hover:text-slate-900">{{ __('Profile') }}</a>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="text-slate-600 hover:text-slate-900">{{ __('Log Out') }}</button>
            </form>
        </div>
        <div class="mt-3 flex items-center gap-1.5 text-[10px] font-medium uppercase tracking-widest text-ark-primary">
            <img src="{{ asset('brand/arkan-logo.png') }}" alt="" class="h-3.5 w-3.5 object-contain opacity-70">
            <span>{{ __('admin.by_arkan_al_barq') }}</span>
            <span class="flex gap-1">
                <a href="{{ request()->fullUrlWithQuery(['lang' => 'ar']) }}" class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ app()->getLocale() === 'ar' ? 'bg-ark-navy text-white' : 'text-slate-400 hover:text-slate-600' }}">ع</a>
                <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ app()->getLocale() === 'en' ? 'bg-ark-navy text-white' : 'text-slate-400 hover:text-slate-600' }}">EN</a>
            </span>
        </div>
    </div>
</div>
