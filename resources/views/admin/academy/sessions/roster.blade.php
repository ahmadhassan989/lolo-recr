<x-dynamic-component :component="$ctx === 'instructor' ? 'instructor-layout' : 'app-layout'">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('admin.attendance_l') }} — {{ $session->title }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <a href="{{ route($ctx.'.courses.edit', $course) }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; {{ $course->title }}</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <p class="text-sm text-slate-500">
                    {{ $session->session_at->translatedFormat('l، d M Y · H:i') }} · {{ $session->duration_minutes }} {{ __('admin.min_l') }}
                    @if($session->location) · {{ $session->location }} @endif
                    @if($session->instructor) · {{ $session->instructor }} @endif
                </p>

                <form method="POST" action="{{ route($ctx.'.courses.sessions.attendance', [$course, $session]) }}" class="mt-5">
                    @csrf
                    <ul class="divide-y divide-slate-100">
                        @forelse ($enrollments as $enrollment)
                            @php $rec = $attendance->get($enrollment->id); @endphp
                            <li class="flex items-center justify-between py-3">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $enrollment->candidate->first_name }} {{ $enrollment->candidate->last_name }}</p>
                                    <p class="text-xs text-slate-400">{{ $enrollment->candidate->email }} · <x-status-badge :status="$enrollment->status" /></p>
                                </div>
                                <label class="flex items-center gap-2 text-sm font-semibold text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="attended[]" value="{{ $enrollment->id }}" @checked($rec?->attended) class="rounded text-ark-navy focus:ring-ark-navy">
                                    {{ __('admin.attended_l') }}
                                </label>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-slate-400">{{ __('admin.no_active_students') }}</li>
                        @endforelse
                    </ul>

                    @if ($enrollments->isNotEmpty())
                        <x-primary-button class="mt-4">{{ __('admin.save_attendance') }}</x-primary-button>
                    @endif
                </form>
            </div>
        </div>
    </div>
</x-dynamic-component>
