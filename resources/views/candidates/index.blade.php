<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('admin.candidates') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <p class="text-sm text-gray-600">
                    {{ __('admin.use_the_smart_filters_to_quickly_find_the_right_candidates') }}
                </p>
                @can('candidates.manage')
                    <a href="{{ route('candidates.create') }}"
                       class="inline-flex items-center rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow hover:bg-ark-ink focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                        {{ __('admin.new_candidate') }}
                    </a>
                @endcan
            </div>

            <form method="GET" class="rounded-xl bg-white p-4 shadow">
                <div class="grid gap-4 md:grid-cols-4">
                    <div class="md:col-span-2 space-y-1">
                        <label class="block text-xs font-medium text-gray-600 uppercase">{{ __('admin.search') }}</label>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="{{ __('admin.name_email_or_skill') }}"
                            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-medium text-gray-600 uppercase">{{ __('admin.status') }}</label>
                        <select
                            name="status"
                            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
                        >
                            <option value="">{{ __('admin.all_statuses') }}</option>
                            @foreach (['active' => 'Active', 'archived' => 'Archived', 'blacklisted' => 'Blacklisted'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>
                                    {{ \App\Support\EnumLabel::of($value) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-medium text-gray-600 uppercase">{{ __('admin.min_experience') }}</label>
                        <input
                            type="number"
                            name="min_exp"
                            value="{{ request('min_exp') }}"
                            min="0"
                            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
                        >
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-medium text-gray-600 uppercase">{{ __('admin.assigned_project') }}</label>
                        <select name="project_id" class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('admin.any') }}</option>
                            @foreach ($filterProjects as $filterProject)
                                <option value="{{ $filterProject->id }}" @selected(request('project_id') == $filterProject->id)>{{ $filterProject->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-4 flex items-center gap-3">
                    <button type="submit" class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">
                        {{ __('admin.apply_filters') }}
                    </button>
                    @if (request()->filled('search') || request()->filled('status') || request()->filled('min_exp'))
                        <a href="{{ route('candidates.index') }}" class="text-sm text-gray-600 hover:text-gray-800">
                            {{ __('admin.reset') }}
                        </a>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto rounded-xl bg-white shadow">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-6 py-3">{{ __('admin.name') }}</th>
                            <th class="px-6 py-3">{{ __('admin.email') }}</th>
                            <th class="px-6 py-3">{{ __('admin.experience') }}</th>
                            <th class="px-6 py-3">{{ __('admin.status') }}</th>
                            <th class="px-6 py-3">{{ __('admin.rating') }}</th>
                            <th class="px-6 py-3">{{ __('admin.tags') }}</th>
                            <th class="px-6 py-3">{{ __('admin.applications') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($candidates as $candidate)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-medium text-slate-900">
                                    <a href="{{ route('candidates.show', $candidate) }}" class="hover:underline">
                                        {{ $candidate->first_name }} {{ $candidate->last_name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $candidate->email }}</td>
                                <td class="px-6 py-4 text-gray-600">{{ $candidate->experience_years }} yrs</td>
                                <td class="px-6 py-4">
                                    <x-status-badge :status="$candidate->status" />
                                </td>
                                <td class="px-6 py-4 text-gray-600">
                                    @if ($candidate->rating)
                                        <span class="font-semibold text-slate-800">{{ $candidate->rating }}</span><span class="text-xs text-amber-500">★</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600">
                                    @if ($candidate->tags->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($candidate->tags->take(3) as $tag)
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                                    {{ $tag->name }}
                                                </span>
                                            @endforeach
                                            @if ($candidate->tags->count() > 3)
                                                <span class="text-xs text-gray-500">
                                                    +{{ $candidate->tags->count() - 3 }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $candidate->applications_count }}</td>
                                <td class="px-6 py-4 text-right space-x-3">
                                    <a href="{{ route('candidates.show', $candidate) }}" class="text-slate-700 hover:text-slate-900">
                                        {{ __('admin.view') }}
                                    </a>
                                    @can('candidates.manage')
                                        <a href="{{ route('candidates.edit', $candidate) }}" class="text-slate-700 hover:text-slate-900">
                                            {{ __('admin.edit') }}
                                        </a>
                                        <form action="{{ route('candidates.destroy', $candidate) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="text-rose-600 hover:text-rose-800"
                                                    onclick="return confirm('Delete this candidate?')">
                                                {{ __('admin.delete') }}
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="8" title="{{ __('admin.no_candidates_match_the_current_filters') }}"
                                hint="Try different filters, or add a candidate manually."
                                :action="auth()->user()->can('candidates.manage') ? route('candidates.create') : null"
                                actionLabel="Add candidate" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $candidates->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
