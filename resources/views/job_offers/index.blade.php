<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">
            {{ __('admin.job_offers') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-xl bg-white p-4 shadow space-y-4">
                <form method="GET" class="grid gap-4 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.search_candidate') }}</label>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500" placeholder="{{ __('admin.name_or_email') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.status') }}</label>
                        <select name="status" class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('admin.all') }}</option>
                            @foreach (['pending','accepted','declined','expired'] as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \App\Support\EnumLabel::of($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.project') }}</label>
                        <select name="project_id" class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500">
                            <option value="">{{ __('admin.all') }}</option>
                            @foreach ($projectOptions as $project)
                                <option value="{{ $project->id }}" @selected(($filters['project_id'] ?? '') == $project->id)>{{ $project->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4 flex justify-end gap-3">
                        <a href="{{ route('job-offers.index') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">{{ __('admin.reset') }}</a>
                        <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">{{ __('admin.apply') }}</button>
                    </div>
                </form>

                <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-6 py-3 text-left">{{ __('admin.candidate') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('admin.project') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('admin.position') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('admin.salary') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('admin.status') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('admin.created_by') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($offers as $offer)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-slate-800">
                                    {{ $offer->candidate->first_name }} {{ $offer->candidate->last_name }}
                                </td>
                                <td class="px-6 py-4 text-gray-600">
                                    {{ $offer->project->title ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $offer->position_title }}</td>
                                <td class="px-6 py-4 text-gray-600">
                                    {{ $offer->salary ? number_format($offer->salary, 2) : '—' }} {{ $offer->currency }}
                                </td>
                                <td class="px-6 py-4">
                                    <x-status-badge :status="$offer->status" class="capitalize" />
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $offer->creator->name ?? '—' }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('job-offers.show', $offer) }}" class="text-slate-700 hover:text-slate-900">{{ __('admin.view') }}</a>
                                </td>
                            </tr>
                        @empty
                            <x-empty-row colspan="7" title="{{ __('admin.no_offers_yet') }}"
                                hint="Create an offer when a candidate reaches the offer stage."
                                :action="auth()->user()->can('offers.manage') ? route('job-offers.create') : null"
                                actionLabel="New offer" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $offers->links() }}
        </div>
    </div>
</x-app-layout>
