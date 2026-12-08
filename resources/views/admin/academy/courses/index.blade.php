<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Academy Courses</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between">
                <form method="GET" class="flex items-center gap-3">
                    <select name="track" class="rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All tracks</option>
                        @foreach (['development', 'marketing', 'sales', 'general'] as $t)
                            <option value="{{ $t }}" @selected(($filters['track'] ?? '') === $t)>{{ \App\Support\EnumLabel::of($t) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All statuses</option>
                        @foreach (['draft', 'published', 'archived'] as $s)
                            <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ \App\Support\EnumLabel::of($s) }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">Filter</button>
                </form>
                @can('academy.manage')
                    <a href="{{ route('admin.courses.create') }}" class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">New Course</a>
                @endcan
            </div>

            <div class="overflow-x-auto rounded-xl bg-white shadow-ark-sm">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Course</th>
                            <th class="px-5 py-3">Track</th>
                            <th class="px-5 py-3">Lessons</th>
                            <th class="px-5 py-3">Enrollments</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($courses as $course)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.courses.edit', $course) }}" class="font-semibold text-slate-800 hover:text-ark-navy">{{ $course->title }}</a>
                                    <p class="text-xs text-slate-400">{{ $course->level }} · {{ $course->duration_weeks }}w @if($course->instructor_name) · {{ $course->instructor_name }} @endif</p>
                                </td>
                                <td class="px-5 py-3">{{ \App\Support\EnumLabel::of($course->track) }}</td>
                                <td class="px-5 py-3">{{ $course->lessons_count }}</td>
                                <td class="px-5 py-3">{{ $course->enrollments_count }}</td>
                                <td class="px-5 py-3"><x-status-badge :status="$course->status" /></td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('academy.show', $course) }}" target="_blank" class="text-xs font-semibold text-ark-navy hover:underline">Public page</a>
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="6" title="No courses yet" hint="Create the first academy course to start enrolling students." :action="route('admin.courses.create')" actionLabel="New Course" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $courses->links() }}
        </div>
    </div>
</x-app-layout>
