<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">
            {{ __('admin.job_posts') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-600">
                    {{ __('admin.manage_open_roles_and_track_draft_postings_across_teams') }}
                </p>
                @can('jobs.manage')
                    <a href="{{ route('jobs.create') }}"
                       class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow hover:bg-ark-ink">
                        {{ __('admin.new_job_post') }}
                    </a>
                @endcan
            </div>

            <div class="rounded-xl bg-white p-4 shadow">
                <form method="GET" class="grid gap-4 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.search') }}</label>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500" placeholder="{{ __('admin.title_or_department') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.status') }}</label>
                        <select name="status" class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('admin.all') }}</option>
                            @foreach (['open' => 'Open', 'draft' => 'Draft', 'closed' => 'Closed'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ \App\Support\EnumLabel::of($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.employment_type') }}</label>
                        <select name="employment_type" class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('admin.all') }}</option>
                            @foreach (['full_time','part_time','contract','internship'] as $type)
                                <option value="{{ $type }}" @selected(($filters['employment_type'] ?? '') === $type)>{{ \App\Support\EnumLabel::of($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4 flex justify-end gap-3">
                        <a href="{{ route('jobs.index') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">{{ __('admin.reset') }}</a>
                        <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">{{ __('admin.apply') }}</button>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto rounded-xl bg-white shadow">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-6 py-3">{{ __('admin.title') }}</th>
                            <th class="px-6 py-3">{{ __('admin.department') }}</th>
                            <th class="px-6 py-3">{{ __('admin.project') }}</th>
                            <th class="px-6 py-3">{{ __('admin.employment') }}</th>
                            <th class="px-6 py-3">{{ __('admin.deadline') }}</th>
                            <th class="px-6 py-3">{{ __('admin.status') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($jobs as $job)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-medium text-slate-900">
                                    <a href="{{ route('jobs.show', $job) }}" class="hover:underline">
                                        {{ $job->title }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $job->department ?? '—' }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $job->project->title ?? '—' }}</td>
                                <td class="px-6 py-4 text-gray-600">
                                    {{ \App\Support\EnumLabel::of($job->employment_type) }}
                                </td>
                                <td class="px-6 py-4 text-gray-600">
                                    {{ optional($job->deadline)->translatedFormat('M d, Y') ?? '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    <x-status-badge :status="$job->status" class="capitalize" />
                                </td>
                                <td class="px-6 py-4 text-right space-x-3">
                                    <a href="{{ route('jobs.show', $job) }}" class="text-slate-700 hover:text-slate-900">{{ __('admin.view') }}</a>
                                    @can('jobs.manage')
                                        <a href="{{ route('jobs.edit', $job) }}" class="text-slate-700 hover:text-slate-900">{{ __('admin.edit') }}</a>
                                        <form action="{{ route('jobs.destroy', $job) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="text-rose-600 hover:text-rose-800"
                                                    onclick="return confirm('Delete this job post?')">
                                                {{ __('admin.delete') }}
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="7" title="{{ __('admin.no_job_posts_yet') }}"
                                hint="Post your first job — it goes live on the public careers page."
                                :action="auth()->user()->can('jobs.manage') ? route('jobs.create') : null"
                                actionLabel="Post a job" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $jobs->links() }}
        </div>
    </div>
</x-app-layout>
