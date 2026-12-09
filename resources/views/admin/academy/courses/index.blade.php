<x-dynamic-component :component="$ctx === 'instructor' ? 'instructor-layout' : 'app-layout'">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $ctx === 'instructor' ? __('admin.nav_my_courses') : __('admin.academy_courses') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-5 sm:px-6 lg:px-8">
            @if ($pendingCount > 0 || $reviewing)
                <div class="flex items-center gap-3">
                    @if ($pendingCount > 0)
                        <a href="{{ request()->fullUrlWithQuery(['review' => $reviewing ? null : 1]) }}" class="inline-flex items-center gap-2 rounded-full border {{ $reviewing ? 'border-amber-400 bg-amber-100' : 'border-amber-200 bg-amber-50 hover:bg-amber-100' }} px-3.5 py-1.5 text-xs font-semibold text-amber-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            {{ __('admin.pending_review') }} ({{ $pendingCount }})
                            @if ($reviewing) <span aria-hidden="true">&times;</span> @endif
                        </a>
                    @endif
                </div>
            @endif

            <div class="flex items-center justify-between">
                <form method="GET" class="flex items-center gap-3">
                    <select name="track" class="rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{{ __('admin.all_tracks') }}</option>
                        @foreach (['development', 'marketing', 'sales', 'general'] as $t)
                            <option value="{{ $t }}" @selected(($filters['track'] ?? '') === $t)>{{ \App\Support\EnumLabel::of($t) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{{ __('admin.all_statuses') }}</option>
                        @foreach (['draft', 'published', 'archived'] as $s)
                            <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ \App\Support\EnumLabel::of($s) }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">{{ __('admin.filter') }}</button>
                </form>
                @canany(['academy.manage', 'instructor.portal'])
                    <a href="{{ route($ctx.'.courses.create') }}" class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">{{ __('admin.new_course') }}</a>
                @endcanany
            </div>

            <div class="overflow-x-auto rounded-xl bg-white shadow-ark-sm">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('admin.course_l') }}</th>
                            <th class="px-5 py-3">{{ __('admin.track_l') }}</th>
                            <th class="px-5 py-3">{{ __('admin.lessons') }}</th>
                            <th class="px-5 py-3">{{ __('admin.enrollments_l') }}</th>
                            <th class="px-5 py-3">{{ __('admin.status') }}</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($courses as $course)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route($ctx.'.courses.edit', $course) }}" class="font-semibold text-slate-800 hover:text-ark-navy">{{ $course->title }}</a>
                                    <p class="text-xs text-slate-400">{{ \App\Support\EnumLabel::of($course->level) }} · {{ $course->duration_weeks }}w @if($course->instructor_name) · {{ $course->instructor_name }} @endif</p>
                                </td>
                                <td class="px-5 py-3">{{ \App\Support\EnumLabel::of($course->track) }}</td>
                                <td class="px-5 py-3">{{ $course->lessons_count }}</td>
                                <td class="px-5 py-3">{{ $course->enrollments_count }}</td>
                                <td class="px-5 py-3">
                                    <x-status-badge :status="$course->status" />
                                    @if ($course->needsReview())
                                        <p class="mt-1 text-[11px] font-semibold text-amber-600">{{ __('admin.pending_review') }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('academy.show', $course) }}" target="_blank" class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.public_page') }}</a>
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="6" :title="__('admin.no_courses_yet')" :hint="__('admin.no_courses_hint')" :action="route($ctx.'.courses.create')" :actionLabel="__('admin.new_course')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $courses->links() }}
        </div>
    </div>
</x-dynamic-component>
