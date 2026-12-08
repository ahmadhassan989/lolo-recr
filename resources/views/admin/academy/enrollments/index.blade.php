<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Enrollments</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Student name or email" class="rounded border-slate-300 text-sm">
                <select name="course_id" class="rounded border-slate-300 text-sm">
                    <option value="">All courses</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected(($filters['course_id'] ?? '') == $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded border-slate-300 text-sm">
                    <option value="">All statuses</option>
                    @foreach (['applied', 'enrolled', 'in_progress', 'completed', 'certified', 'dropped'] as $s)
                        <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
                    @endforeach
                </select>
                <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">Filter</button>
            </form>

            <div class="overflow-hidden rounded-xl bg-white shadow-ark-sm">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Student</th>
                            <th class="px-5 py-3">Course</th>
                            <th class="px-5 py-3">Progress</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Payment</th>
                            <th class="px-5 py-3">Enrolled</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($enrollments as $enrollment)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.enrollments.show', $enrollment) }}" class="font-semibold text-slate-800 hover:text-ark-navy">
                                        {{ $enrollment->candidate->first_name }} {{ $enrollment->candidate->last_name }}
                                    </a>
                                    <p class="text-xs text-slate-400">{{ $enrollment->candidate->email }}</p>
                                </td>
                                <td class="px-5 py-3">{{ $enrollment->course->title }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full bg-ark-navy" style="width: {{ $enrollment->progress }}%"></div>
                                        </div>
                                        <span class="text-xs text-slate-500">{{ $enrollment->progress }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3"><x-status-badge :status="$enrollment->status" /></td>
                                <td class="px-5 py-3">
                                    @if ((float) ($enrollment->course->price ?? 0) <= 0)
                                        <span class="text-xs text-slate-400">Free</span>
                                    @elseif ($enrollment->isPaid())
                                        <span class="text-xs font-semibold text-emerald-600">Paid {{ number_format((float) $enrollment->amount_paid, 0) }}</span>
                                    @else
                                        <span class="rounded bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Unpaid {{ number_format((float) $enrollment->course->price, 0) }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $enrollment->created_at->format('M j') }}</td>
                                <td class="px-5 py-3 text-right">
                                    @can('academy.manage')
                                        <div class="flex items-center justify-end gap-3">
                                            @if ($enrollment->status === 'applied')
                                                <form method="POST" action="{{ route('admin.enrollments.approve', $enrollment) }}">@csrf
                                                    <button class="text-xs font-semibold text-emerald-600 hover:underline">Approve</button>
                                                </form>
                                            @endif
                                            @if ($enrollment->status === 'completed')
                                                <form method="POST" action="{{ route('admin.enrollments.certify', $enrollment) }}">@csrf
                                                    <button class="text-xs font-semibold text-ark-navy hover:underline">Certify</button>
                                                </form>
                                            @endif
                                            @if ($enrollment->status !== 'certified' && $enrollment->status !== 'dropped')
                                                <form method="POST" action="{{ route('admin.enrollments.drop', $enrollment) }}" onsubmit="return confirm('Drop this enrollment?')">@csrf
                                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Drop</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="7" title="No enrollments yet" hint="Students appear here after enrolling via the public academy page." />
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $enrollments->links() }}
        </div>
    </div>
</x-app-layout>
