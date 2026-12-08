<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('admin.dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="rounded-xl bg-white p-4 shadow-ark-sm">
                <form method="GET" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.from') }}</label>
                        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">{{ __('admin.to') }}</label>
                        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:ring-slate-500">
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('admin.dashboard') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">{{ __('admin.reset') }}</a>
                        <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">{{ __('admin.update') }}</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-white p-6 text-center shadow-ark-sm">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.total_candidates') }}</h3>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['candidates'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 text-center shadow-ark-sm">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.open_projects') }}</h3>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['open_projects'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 text-center shadow-ark-sm">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.applications') }}</h3>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['applications'] }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 text-center shadow-ark-sm">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.hired') }}</h3>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['hired'] }}</p>
                </div>
            </div>

            @php
                $funnelStages = ['applied', 'screening', 'interview', 'offer', 'hired'];
                $stageColors = [
                    'applied' => 'bg-blue-500',
                    'screening' => 'bg-violet-500',
                    'interview' => 'bg-amber-500',
                    'offer' => 'bg-teal-500',
                    'hired' => 'bg-green-500',
                ];
                $funnelTotal = max(1, $funnelStages ? (int) ($funnel['applied'] ?? 0) + (int) ($funnel['screening'] ?? 0) : 1);
                $grandTotal = max(1, (int) $funnel->sum());
            @endphp

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-slate-800">{{ __('admin.pipeline_funnel') }}</h3>
                    <a href="{{ route('applications.board') }}" class="text-sm text-slate-600 hover:text-slate-900">{{ __('admin.open_board') }}</a>
                </div>
                <div class="space-y-3">
                    @foreach ($funnelStages as $stage)
                        @php $count = (int) ($funnel[$stage] ?? 0); $pct = round($count / $grandTotal * 100); @endphp
                        <div class="flex items-center gap-3">
                            <span class="w-20 text-xs font-semibold capitalize text-slate-600">{{ $stage }}</span>
                            <div class="flex-1 h-5 rounded bg-slate-100 overflow-hidden">
                                <div class="h-full {{ $stageColors[$stage] }}" style="width: {{ max($count ? 4 : 0, $pct) }}%"></div>
                            </div>
                            <span class="w-16 text-right text-xs font-semibold text-slate-700">{{ $count }} <span class="text-slate-400 font-normal">({{ $pct }}%)</span></span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="text-sm font-semibold text-slate-800 mb-1">{{ __('admin.needs_action') }}</h3>
                    <p class="text-xs text-slate-500 mb-4">{{ __('admin.applications_idle_7_days') }}</p>
                    <ul class="space-y-3">
                        @forelse ($stale as $app)
                            <li class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('applications.show', $app) }}" class="text-sm font-medium text-slate-800 hover:underline truncate block">
                                        {{ $app->candidate->first_name }} {{ $app->candidate->last_name }}
                                    </a>
                                    <p class="text-xs text-slate-500 truncate">{{ $app->job->title ?? '—' }} · {{ $app->project->title ?? '—' }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <x-status-badge :status="$app->status" />
                                    <p class="text-xs text-slate-400 mt-0.5">{{ $app->updated_at->diffForHumans() }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">{{ __('admin.nothing_stuck_pipeline_is_flowing') }}</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-semibold text-slate-800">{{ __('admin.upcoming_interviews') }}</h3>
                        <a href="{{ route('interviews.calendar') }}" class="text-xs text-slate-600 hover:text-slate-900">{{ __('admin.calendar') }}</a>
                    </div>
                    <ul class="space-y-3">
                        @forelse ($upcoming as $interview)
                            <li class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800 truncate">
                                        {{ $interview->candidate->first_name }} {{ $interview->candidate->last_name }}
                                    </p>
                                    <p class="text-xs text-slate-500 truncate">{{ $interview->interviewer ?? '—' }} · {{ $interview->project->title ?? '—' }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <x-status-badge :status="$interview->type" />
                                    <p class="text-xs text-slate-400 mt-0.5">{{ $interview->interview_date->translatedFormat('M j, H:i') }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">{{ __('admin.no_interviews_in_the_next_7_days') }}</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-semibold text-slate-800">{{ __('admin.pending_offers') }}</h3>
                        <a href="{{ route('job-offers.index') }}" class="text-xs text-slate-600 hover:text-slate-900">{{ __('admin.all_offers') }}</a>
                    </div>
                    <ul class="space-y-3">
                        @forelse ($pendingOffers as $offer)
                            <li class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('job-offers.show', $offer) }}" class="text-sm font-medium text-slate-800 hover:underline truncate block">
                                        {{ $offer->candidate->first_name }} {{ $offer->candidate->last_name }}
                                    </a>
                                    <p class="text-xs text-slate-500 truncate">{{ $offer->position_title }} · {{ $offer->salary ? number_format($offer->salary, 0).' '.$offer->currency : '—' }}</p>
                                </div>
                                <p class="text-xs text-slate-400 shrink-0">{{ $offer->created_at->diffForHumans() }}</p>
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">{{ __('admin.no_offers_awaiting_response') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('admin.applications_last_12_months') }}</h3>
                <div class="flex items-end gap-2 h-36">
                    @foreach ($chart as $bar)
                        <div class="flex-1 flex flex-col items-center gap-1">
                            <span class="text-[10px] font-semibold text-slate-600">{{ $bar['total'] ?: '' }}</span>
                            <div class="w-full rounded-t {{ $bar['total'] ? 'bg-slate-700' : 'bg-slate-100' }}"
                                 style="height: {{ max(4, round($bar['total'] / $chartMax * 100)) }}%"></div>
                            <span class="text-[10px] text-slate-400">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
