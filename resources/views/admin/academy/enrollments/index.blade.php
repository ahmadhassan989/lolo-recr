<x-dynamic-component :component="$ctx === 'instructor' ? 'instructor-layout' : 'app-layout'">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('admin.enrollments') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('admin.search_student_ph') }}" class="rounded border-slate-300 text-sm">
                <select name="course_id" class="rounded border-slate-300 text-sm">
                    <option value="">{{ __('admin.all_courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected(($filters['course_id'] ?? '') == $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded border-slate-300 text-sm">
                    <option value="">{{ __('admin.all_statuses') }}</option>
                    @foreach (['applied', 'enrolled', 'in_progress', 'completed', 'certified', 'dropped'] as $s)
                        <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ \App\Support\EnumLabel::of($s) }}</option>
                    @endforeach
                </select>
                <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">{{ __('admin.filter') }}</button>
                <a href="{{ route($ctx.'.enrollments.export', request()->query()) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ __('admin.export_csv') }}</a>
            </form>

            <div class="overflow-x-auto rounded-xl bg-white shadow-ark-sm">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('admin.student') }}</th>
                            <th class="px-5 py-3">{{ __('admin.course_l') }}</th>
                            <th class="px-5 py-3">{{ __('admin.progress') }}</th>
                            <th class="px-5 py-3">{{ __('admin.status') }}</th>
                            <th class="px-5 py-3">{{ __('admin.payment') }}</th>
                            <th class="px-5 py-3">{{ __('admin.enrolled_col') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($enrollments as $enrollment)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route($ctx.'.enrollments.show', $enrollment) }}" class="font-semibold text-slate-800 hover:text-ark-navy">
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
                                        <span class="text-xs text-slate-400">{{ __('admin.enum_free') }}</span>
                                    @elseif ($enrollment->isPaid())
                                        <span class="text-xs font-semibold text-emerald-600">{{ __('admin.enum_paid') }} {{ number_format((float) $enrollment->amount_paid, 0) }}</span>
                                    @else
                                        <span class="rounded bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ __('admin.enum_unpaid') }} {{ number_format((float) $enrollment->course->price, 0) }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $enrollment->created_at->translatedFormat('d M') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        @can('academy.manage')
                                            @if ($enrollment->status === 'applied')
                                                <form method="POST" action="{{ route('admin.enrollments.approve', $enrollment) }}">@csrf
                                                    <button class="text-xs font-semibold text-emerald-600 hover:underline">{{ __('admin.approve') }}</button>
                                                </form>
                                            @endif
                                        @endcan
                                        @if ($enrollment->status === 'completed')
                                            <form method="POST" action="{{ route($ctx.'.enrollments.certify', $enrollment) }}">@csrf
                                                <button class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.certify') }}</button>
                                            </form>
                                        @endif
                                        @can('academy.manage')
                                            @if ($enrollment->status !== 'certified' && $enrollment->status !== 'dropped')
                                                <form method="POST" action="{{ route('admin.enrollments.drop', $enrollment) }}" onsubmit="return confirm('{{ __('admin.confirm_drop_enrollment') }}')">@csrf
                                                    <button class="text-xs font-semibold text-rose-600 hover:underline">{{ __('admin.drop') }}</button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="7" :title="__('admin.no_enrollments_yet')" :hint="__('admin.no_enrollments_hint')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $enrollments->links() }}
        </div>
    </div>
</x-dynamic-component>
