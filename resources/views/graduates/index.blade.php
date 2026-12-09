<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('admin.graduates') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <p class="text-sm text-slate-500">{{ __('admin.graduates_hint') }}</p>
                <form method="GET" class="flex flex-wrap items-center gap-3">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.name_email_or_skill') }}" class="rounded border-slate-300 text-sm">
                    <select name="track" class="rounded border-slate-300 text-sm">
                        <option value="">{{ __('admin.track_l') }}</option>
                        @foreach ($tracks as $track)
                            <option value="{{ $track }}" @selected(request('track') === $track)>{{ \App\Support\EnumLabel::of($track) }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">{{ __('admin.filter') }}</button>
                </form>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($graduates as $graduate)
                    @php
                        $initials = mb_strtoupper(mb_substr($graduate->first_name, 0, 1).mb_substr($graduate->last_name, 0, 1));
                        $gradTags = $graduate->tags->filter(fn ($t) => str_starts_with($t->name, 'Graduate:'))->pluck('name');
                        $skills = collect(explode(',', (string) $graduate->skills))->map(fn ($s) => trim($s))->filter()->take(5);
                    @endphp
                    <div class="relative flex flex-col rounded-xl bg-white p-5 shadow-ark-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <div class="flex items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600/10 text-sm font-bold text-emerald-700">{{ $initials }}</span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('candidates.show', $graduate) }}" class="font-semibold text-slate-900 hover:text-ark-navy after:absolute after:inset-0">
                                    {{ $graduate->first_name }} {{ $graduate->last_name }}
                                </a>
                                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    @foreach ($gradTags as $tag)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-600">{{ str_replace('Graduate: ', '', $tag) }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 0 0-.491 6.347A48.627 48.627 0 0 1 12 20.904a48.627 48.627 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.57 50.57 0 0 0-2.658-.813A59.905 59.905 0 0 1 12 3.493a59.902 59.902 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" /></svg>
                                {{ __('admin.placement_ready') }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                            <span>{{ __('admin.experience') }}: <strong class="text-slate-700">{{ $graduate->experience_years }} {{ __('admin.yrs') }}</strong></span>
                            @if ($graduate->expected_salary)
                                <span>{{ __('admin.expected_salary') }}: <strong class="text-slate-700">{{ number_format((float) $graduate->expected_salary, 0) }}</strong></span>
                            @endif
                            @if ($graduate->availability_date)
                                <span>{{ __('admin.available_from') }} <strong class="text-slate-700">{{ $graduate->availability_date->translatedFormat('d M Y') }}</strong></span>
                            @endif
                        </div>

                        @if ($skills->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-1">
                                @foreach ($skills as $skill)
                                    <span class="rounded bg-slate-50 px-2 py-0.5 text-xs text-slate-600">{{ $skill }}</span>
                                @endforeach
                            </div>
                        @endif

                        <ul class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-xs">
                            @foreach ($graduate->enrollments as $enrollment)
                                <li class="flex items-center justify-between gap-2">
                                    <span class="truncate text-slate-700">{{ $enrollment->course->title }}</span>
                                    <span class="shrink-0 font-mono text-[10px] text-slate-400">{{ $enrollment->certificate_no }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="relative z-10 mt-auto flex items-center justify-between pt-4">
                            @if ($graduate->rating)
                                <span class="text-xs font-semibold text-slate-600">{{ $graduate->rating }}<span class="text-amber-500"> ★</span></span>
                            @else
                                <span></span>
                            @endif
                            <div class="flex items-center gap-3">
                                @can('offers.manage')
                                    <a href="{{ route('job-offers.create', ['candidate_id' => $graduate->id]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">{{ __('admin.new_job_offer') }}</a>
                                @endcan
                                <a href="{{ route('candidates.show', $graduate) }}" class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.view_profile') }} →</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-xl bg-white p-12 text-center shadow-ark-sm">
                        <p class="font-semibold text-slate-700">{{ __('admin.no_graduates_yet') }}</p>
                        <p class="mt-1 text-sm text-slate-400">{{ __('admin.no_graduates_hint') }}</p>
                    </div>
                @endforelse
            </div>

            {{ $graduates->links() }}
        </div>
    </div>
</x-app-layout>
