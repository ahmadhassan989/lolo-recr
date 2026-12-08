<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('admin.interviews') }}</h2>
    </x-slot>

    @php
        $typeStyles = [
            'hr' => 'bg-sky-100 text-sky-800 border-sky-200',
            'technical' => 'bg-violet-100 text-violet-800 border-violet-200',
            'final' => 'bg-amber-100 text-amber-800 border-amber-200',
        ];
        $weeks = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = $cursor->copy();
                $cursor->addDay();
            }
            $weeks[] = $week;
        }
    @endphp

    <div class="py-6">
        <div class="max-w-[1400px] mx-auto space-y-5 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <a href="{{ route('interviews.calendar', ['month' => $month->copy()->subMonth()->format('Y-m')] + $filters) }}" class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">&larr;</a>
                    <h3 class="text-lg font-bold text-slate-800 w-44 text-center">{{ $month->translatedFormat('F Y') }}</h3>
                    <a href="{{ route('interviews.calendar', ['month' => $month->copy()->addMonth()->format('Y-m')] + $filters) }}" class="rounded-md border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">&rarr;</a>
                    @if (($filters['month'] ?? '') !== now()->format('Y-m'))
                        <a href="{{ route('interviews.calendar') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">{{ __('admin.today') }}</a>
                    @endif
                </div>
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <select name="project_id" class="rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:ring-slate-500" onchange="this.form.submit()">
                        <option value="">{{ __('admin.all_projects') }}</option>
                        @foreach ($projectOptions as $projectOption)
                            <option value="{{ $projectOption->id }}" @selected(($filters['project_id'] ?? '') == $projectOption->id)>{{ $projectOption->title }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="grid gap-4 lg:grid-cols-[1fr_280px]">
                <div class="rounded-xl bg-white shadow overflow-hidden">
                    <div class="overflow-x-auto"><div class="min-w-[700px]">
                    <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-bold uppercase tracking-wide text-slate-500">
                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                            <div class="px-2 py-2.5">{{ $day }}</div>
                        @endforeach
                    </div>
                    @foreach ($weeks as $week)
                        <div class="grid grid-cols-7 border-b border-slate-100 last:border-b-0">
                            @foreach ($week as $day)
                                @php
                                    $key = $day->toDateString();
                                    $dayInterviews = $interviews[$key] ?? collect();
                                    $daySessions = ($sessions ?? collect())->get($key, collect());
                                @endphp
                                <div class="min-h-[110px] border-l border-slate-100 first:border-l-0 p-1.5 {{ $day->month !== $month->month ? 'bg-slate-50/60' : '' }} {{ $day->isToday() ? 'bg-sky-50/70' : '' }}">
                                    <span class="mb-1 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $day->isToday() ? 'bg-sky-600 text-white' : ($day->month !== $month->month ? 'text-slate-400' : 'text-slate-600') }}">{{ $day->day }}</span>
                                    <div class="space-y-1">
                                        @foreach ($dayInterviews as $interview)
                                            <a href="{{ route('candidates.show', $interview->candidate) }}" class="block rounded border px-1.5 py-1 text-[11px] leading-tight {{ $typeStyles[$interview->type] ?? 'bg-slate-100 text-slate-700 border-slate-200' }} {{ $interview->result === 'failed' ? 'opacity-50 line-through' : '' }}" title="{{ $interview->candidate->first_name }} {{ $interview->candidate->last_name }} · {{ \App\Support\EnumLabel::of($interview->type) }}{{ $interview->interviewer ? ' · '.$interview->interviewer : '' }}">
                                                <span class="font-bold">{{ $interview->interview_date->format('H:i') }}</span>
                                                {{ $interview->candidate->first_name }} {{ Str::limit($interview->candidate->last_name, 8) }}
                                            </a>
                                        @endforeach
                                        @foreach ($daySessions as $session)
                                            <a href="{{ route('admin.courses.sessions.roster', [$session->course_id, $session]) }}" class="block rounded border border-emerald-200 bg-emerald-100 px-1.5 py-1 text-[11px] leading-tight text-emerald-800" title="{{ $session->course->title }} · {{ $session->title }}">
                                                <span class="font-bold">{{ $session->session_at->format('H:i') }}</span>
                                                🎓 {{ Str::limit($session->title, 16) }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                    </div></div>
                </div>

                <aside class="space-y-3">
                    <div class="rounded-xl bg-white p-5 shadow">
                        <h4 class="text-sm font-bold text-slate-800 mb-3">{{ __('admin.upcoming') }}</h4>
                        <div class="space-y-3">
                            @forelse ($upcoming as $interview)
                                <a href="{{ route('candidates.show', $interview->candidate) }}" class="flex gap-3 rounded-lg border border-slate-100 p-3 hover:border-slate-300 transition">
                                    <div class="text-center shrink-0">
                                        <div class="text-lg font-bold text-slate-800 leading-none">{{ $interview->interview_date->format('j') }}</div>
                                        <div class="text-[10px] font-bold uppercase text-slate-400">{{ $interview->interview_date->translatedFormat('M') }}</div>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $interview->candidate->first_name }} {{ $interview->candidate->last_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $interview->interview_date->format('H:i') }} · {{ \App\Support\EnumLabel::of($interview->type) }}{{ $interview->interviewer ? ' · '.$interview->interviewer : '' }}</p>
                                    </div>
                                </a>
                            @empty
                                <p class="text-sm text-slate-400">{{ __('admin.no_upcoming_interviews') }}</p>
                            @endforelse
                        </div>
                    </div>
                    @if (($upcomingSessions ?? collect())->isNotEmpty())
                        <div class="rounded-xl bg-white p-5 shadow">
                            <h4 class="text-sm font-bold text-slate-800 mb-3">{{ __('admin.academy_sessions') }}</h4>
                            <div class="space-y-3">
                                @foreach ($upcomingSessions as $session)
                                    <a href="{{ route('admin.courses.sessions.roster', [$session->course_id, $session]) }}" class="flex gap-3 rounded-lg border border-emerald-100 bg-emerald-50/50 p-3 hover:border-emerald-300 transition">
                                        <div class="text-center shrink-0">
                                            <div class="text-lg font-bold text-emerald-800 leading-none">{{ $session->session_at->format('j') }}</div>
                                            <div class="text-[10px] font-bold uppercase text-emerald-500">{{ $session->session_at->translatedFormat('M') }}</div>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">{{ $session->title }}</p>
                                            <p class="text-xs text-slate-500">{{ $session->session_at->format('H:i') }} · {{ Str::limit($session->course->title, 24) }}</p>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="rounded-xl bg-white p-5 shadow">
                        <h4 class="text-sm font-bold text-slate-800 mb-3">{{ __('admin.legend') }}</h4>
                        <div class="space-y-2 text-xs text-slate-600">
                            <div class="flex items-center gap-2"><span class="h-3 w-3 rounded {{ $typeStyles['hr'] }}"></span>{{ __('admin.hr_interview') }}</div>
                            <div class="flex items-center gap-2"><span class="h-3 w-3 rounded {{ $typeStyles['technical'] }}"></span>{{ __('admin.technical') }}</div>
                            <div class="flex items-center gap-2"><span class="h-3 w-3 rounded {{ $typeStyles['final'] }}"></span>{{ __('admin.final_round') }}</div>
                            <div class="flex items-center gap-2"><span class="h-3 w-3 rounded border border-emerald-200 bg-emerald-100"></span>{{ __('admin.academy_session') }}</div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
