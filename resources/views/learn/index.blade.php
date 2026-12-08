<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('careers.learn_my_learning') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto space-y-5 sm:px-6 lg:px-8">
            @forelse ($enrollments as $enrollment)
                @php $course = $enrollment->course; @endphp
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <x-status-badge :status="$enrollment->status" />
                                <span class="text-xs font-semibold uppercase tracking-wide text-ark-primary">{{ __('careers.academy_track_'.$course->track) }}</span>
                            </div>
                            <h3 class="mt-2 text-lg font-semibold text-slate-900">{{ $course->title }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $course->lessons->count() }} {{ __('careers.learn_lessons') }} · {{ $course->duration_weeks }} {{ __('careers.learn_weeks') }}</p>
                        </div>
                        <div class="w-48">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>{{ __('careers.learn_progress') }}</span><span>{{ $enrollment->progress }}%</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-ark-navy" style="width: {{ $enrollment->progress }}%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        @if ($enrollment->isLearning())
                            <a href="{{ route('learn.course', $enrollment) }}" class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">
                                {{ $enrollment->progress > 0 ? __('careers.learn_continue') : __('careers.learn_start') }}
                            </a>
                        @elseif ($enrollment->status === 'certified')
                            <span class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700">{{ __('careers.learn_certified_badge') }} — {{ $enrollment->certificate_no }}</span>
                            <a href="{{ route('learn.course', $enrollment) }}" class="text-sm font-semibold text-ark-navy hover:underline">{{ __('careers.learn_review') }}</a>
                        @elseif ($enrollment->status === 'applied')
                            <span class="text-sm text-slate-500">{{ __('careers.learn_awaiting') }}</span>
                        @elseif ($enrollment->status === 'dropped')
                            <span class="text-sm text-red-500">{{ __('careers.learn_dropped') }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-xl bg-white p-10 text-center shadow-ark-sm">
                    <h3 class="text-lg font-semibold text-slate-800">{{ __('careers.learn_empty_title') }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ __('careers.learn_empty_hint') }}</p>
                    <a href="{{ route('academy.index') }}" class="mt-4 inline-block rounded-md bg-ark-navy px-5 py-2.5 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">{{ __('careers.learn_browse') }}</a>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
