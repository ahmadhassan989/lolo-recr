<x-instructor-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('admin.instructor_dashboard') }}</h2>
            <a href="{{ route('instructor.courses.create') }}" class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">{{ __('admin.new_course') }}</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-ark-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.stat_my_courses') }}</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['courses'] }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $stats['published'] }} {{ __('admin.stat_published') }} · {{ $stats['drafts'] }} {{ __('admin.stat_drafts') }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-ark-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.stat_enrollments') }}</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['enrollments'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-ark-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.stat_active_students') }}</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['active_students'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-ark-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('admin.stat_upcoming_sessions') }}</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $upcomingSessions->count() }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl bg-white shadow-ark-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="font-semibold text-slate-800">{{ __('admin.upcoming_sessions') }}</h3>
                    </div>
                    <div class="divide-y divide-slate-50">
                        @forelse ($upcomingSessions as $session)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $session->loc('title') }}</p>
                                    <p class="text-xs text-slate-500">{{ $session->course->title }} · {{ $session->session_at->translatedFormat('d M Y، h:i a') }}</p>
                                </div>
                                <a href="{{ route('instructor.courses.sessions.roster', [$session->course, $session]) }}" class="shrink-0 rounded-md border border-ark-navy px-3 py-1.5 text-xs font-semibold text-ark-navy hover:bg-ark-navy hover:text-white">{{ __('admin.roster') }}</a>
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-slate-400">{{ __('admin.no_upcoming_sessions') }}</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-xl bg-white shadow-ark-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h3 class="font-semibold text-slate-800">{{ __('admin.recent_enrollments') }}</h3>
                        <a href="{{ route('instructor.enrollments.index') }}" class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.view_all') }}</a>
                    </div>
                    <div class="divide-y divide-slate-50">
                        @forelse ($recentEnrollments as $enrollment)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <div class="min-w-0">
                                    <a href="{{ route('instructor.enrollments.show', $enrollment) }}" class="truncate text-sm font-semibold text-slate-800 hover:text-ark-navy">{{ $enrollment->candidate->first_name }} {{ $enrollment->candidate->last_name }}</a>
                                    <p class="truncate text-xs text-slate-500">{{ $enrollment->course->title }}</p>
                                </div>
                                <x-status-badge :status="$enrollment->status" />
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-slate-400">{{ __('admin.no_enrollments_yet') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-instructor-layout>
