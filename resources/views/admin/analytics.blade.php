<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">
            {{ __('admin.recruiting_analytics') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-8 sm:px-6 lg:px-8">
            @include('admin.partials._report_buttons')

            <div class="rounded-xl bg-white p-4 shadow">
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
                        <a href="{{ route('admin.analytics') }}" class="rounded-md border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">{{ __('admin.reset') }}</a>
                        <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">{{ __('admin.update') }}</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-white p-6 text-center shadow">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.total_candidates') }}</h3>
                    <p class="mt-2 text-3xl font-bold text-slate-800">{{ $totalCandidates }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 text-center shadow">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.total_projects') }}</h3>
                    <p class="mt-2 text-3xl font-bold text-slate-800">{{ $totalProjects }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 text-center shadow">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.applications') }}</h3>
                    <p class="mt-2 text-3xl font-bold text-slate-800">{{ $totalApplications }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 text-center shadow">
                    <h3 class="text-sm font-medium text-gray-500">{{ __('admin.hired') }}</h3>
                    <p class="mt-2 text-3xl font-bold text-slate-800">{{ $totalHired }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">
                <div class="rounded-xl bg-white p-6 shadow">
                    <h2 class="text-lg font-semibold text-slate-800 mb-4">{{ __('admin.candidates_by_month') }}</h2>
                    <canvas id="candidatesChart" height="140"></canvas>
                </div>
                <div class="rounded-xl bg-white p-6 shadow">
                    <h2 class="text-lg font-semibold text-slate-800 mb-4">{{ __('admin.interview_outcomes') }}</h2>
                    <canvas id="interviewChart" height="140"></canvas>
                </div>
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">{{ __('admin.pipeline_breakdown') }}</h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @forelse ($pipelineStats as $status => $count)
                        <div class="rounded-lg border border-slate-200 p-4 text-center">
                            <p class="text-xs font-semibold uppercase text-slate-500">{{ \App\Support\EnumLabel::of($status) }}</p>
                            <p class="text-2xl font-bold text-slate-800 mt-2">{{ $count }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('admin.no_pipeline_data_yet') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-slate-800">{{ __('admin.academy_placement_funnel') }}</h2>
                    <a href="{{ route('admin.enrollments.index') }}" class="text-sm font-semibold text-ark-navy hover:underline">{{ __('admin.enrollments') }}</a>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div class="rounded-lg border border-ark-divider bg-ark-bg/50 p-4 text-center">
                        <p class="text-xs font-semibold uppercase text-slate-500">{{ __('admin.students') }}</p>
                        <p class="text-2xl font-bold text-slate-800 mt-2">{{ $academyFunnel['enrolled'] }}</p>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 text-center">
                        <p class="text-xs font-semibold uppercase text-emerald-600">{{ __('admin.certified') }}</p>
                        <p class="text-2xl font-bold text-emerald-700 mt-2">{{ $academyFunnel['certified'] }}</p>
                    </div>
                    <div class="rounded-lg border border-sky-200 bg-sky-50/50 p-4 text-center">
                        <p class="text-xs font-semibold uppercase text-sky-600">{{ __('admin.job_matched') }}</p>
                        <p class="text-2xl font-bold text-sky-700 mt-2">{{ $academyFunnel['matched'] }}</p>
                    </div>
                    <div class="rounded-lg border border-violet-200 bg-violet-50/50 p-4 text-center">
                        <p class="text-xs font-semibold uppercase text-violet-600">{{ __('admin.hired') }}</p>
                        <p class="text-2xl font-bold text-violet-700 mt-2">{{ $academyFunnel['hired'] }}</p>
                    </div>
                </div>
                @if ($academyFunnel['certified'] > 0)
                    <p class="mt-3 text-xs text-slate-400">
                        {{ round($academyFunnel['hired'] / $academyFunnel['certified'] * 100) }}% of certified graduates hired ·
                        {{ round($academyFunnel['certified'] / max(1, $academyFunnel['enrolled']) * 100) }}% certification rate
                    </p>
                @endif
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">{{ __('admin.top_skills') }}</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-2 text-left">{{ __('admin.skill') }}</th>
                                <th class="px-4 py-2 text-left">{{ __('admin.candidates') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($topSkills as $skill)
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">{{ $skill['name'] }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $skill['count'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-4 py-3 text-center text-gray-500">
                                        {{ __('admin.no_skills_detected_yet') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">{{ __('admin.team_performance') }}</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-2 text-left">{{ __('admin.name') }}</th>
                                <th class="px-4 py-2 text-left">{{ __('admin.role') }}</th>
                                <th class="px-4 py-2 text-left">{{ __('admin.projects') }}</th>
                                <th class="px-4 py-2 text-left">{{ __('admin.candidates_added') }}</th>
                                <th class="px-4 py-2 text-left">{{ __('admin.hires') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($teamPerformance as $member)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $member['name'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ \App\Support\EnumLabel::of($member['role']) }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $member['projects'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $member['candidates'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $member['hires'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-3 text-center text-slate-500">{{ __('admin.no_team_data_yet') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        window.dashboardChartsData = {
            candidates: @json($monthlyCandidates),
            interviews: @json($interviewStats),
        };
    </script>
    <script src="{{ asset('js/charts/dashboard-charts.js') }}" defer></script>
</x-app-layout>
