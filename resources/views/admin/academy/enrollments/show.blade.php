<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $enrollment->candidate->first_name }} {{ $enrollment->candidate->last_name }} — {{ $enrollment->course->title }}
        </h2>
    </x-slot>

    @php
        $done = $enrollment->completedLessonIds();
        $passed = $enrollment->passedQuizIds();
    @endphp

    <div class="py-6">
        <div class="max-w-4xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <a href="{{ route('admin.enrollments.index') }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; All enrollments</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <x-status-badge :status="$enrollment->status" />
                        <p class="mt-2 text-sm text-slate-500">
                            {{ $enrollment->candidate->email }} · applied {{ $enrollment->created_at->format('M j, Y') }}
                            @if ($enrollment->certified_at) · certified {{ $enrollment->certified_at->format('M j, Y') }} ({{ $enrollment->certificate_no }}) @endif
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            Student account: {{ $enrollment->candidate->user_id ? 'active' : 'not created' }}
                            @if ($enrollment->cohort) · cohort: <strong class="text-slate-600">{{ $enrollment->cohort->name }}</strong> @endif
                            · <a href="{{ route('candidates.show', $enrollment->candidate_id) }}" class="text-ark-navy hover:underline">candidate profile</a>
                        </p>
                    </div>
                    <div class="w-48">
                        <div class="flex justify-between text-xs text-slate-500"><span>Progress</span><span>{{ $enrollment->progress }}%</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full bg-ark-navy" style="width: {{ $enrollment->progress }}%"></div>
                        </div>
                    </div>
                </div>

                @can('academy.manage')
                    <div class="mt-4 flex gap-3 border-t border-slate-100 pt-4">
                        @if ($enrollment->status === 'applied')
                            <form method="POST" action="{{ route('admin.enrollments.approve', $enrollment) }}">@csrf
                                <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">Approve & activate account</button>
                            </form>
                        @endif
                        @if ($enrollment->status !== 'certified' && $enrollment->status !== 'dropped' && $enrollment->status !== 'applied')
                            <form method="POST" action="{{ route('admin.enrollments.certify', $enrollment) }}">@csrf
                                <button class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700" @disabled(! $enrollment->readyToCertify())>
                                    Certify (if complete)
                                </button>
                            </form>
                        @endif
                        @if ($enrollment->status !== 'certified' && $enrollment->status !== 'dropped')
                            <form method="POST" action="{{ route('admin.enrollments.drop', $enrollment) }}" onsubmit="return confirm('Drop this enrollment?')">@csrf
                                <button class="rounded-md border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600">Drop</button>
                            </form>
                        @endif
                    </div>
                @endcan
            </div>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <h3 class="font-semibold text-slate-900">Lessons</h3>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($enrollment->course->lessons as $lesson)
                        <li class="flex items-center justify-between py-2.5">
                            <span class="{{ in_array($lesson->id, $done) ? 'text-slate-800' : 'text-slate-400' }}">{{ $lesson->title }}</span>
                            <span class="text-xs {{ in_array($lesson->id, $done) ? 'text-emerald-600 font-semibold' : 'text-slate-300' }}">
                                {{ in_array($lesson->id, $done) ? 'Done' : '—' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($enrollment->course->sessions->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">Session attendance</h3>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach ($enrollment->course->sessions as $session)
                            @php $att = $enrollment->sessionAttendance->firstWhere('course_session_id', $session->id); @endphp
                            <li class="flex items-center justify-between py-2.5">
                                <span class="text-slate-700">{{ $session->title }} <span class="text-xs text-slate-400">{{ $session->session_at->format('M j, H:i') }}</span></span>
                                <span class="text-xs font-semibold {{ $att?->attended ? 'text-emerald-600' : ($session->isPast() ? 'text-rose-500' : 'text-slate-400') }}">
                                    {{ $att?->attended ? 'Attended' : ($session->isPast() ? 'Missed' : 'Upcoming') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($enrollment->course->quizzes->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">Quizzes</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($enrollment->course->quizzes as $quiz)
                            <li class="flex items-center justify-between rounded-lg border border-slate-100 px-4 py-2.5">
                                <span>{{ $quiz->title }} <span class="text-xs text-slate-400">(pass {{ $quiz->pass_score }}%)</span></span>
                                <span class="text-xs font-semibold {{ in_array($quiz->id, $passed) ? 'text-emerald-600' : 'text-slate-400' }}">
                                    @php $best = $enrollment->quizAttempts->where('quiz_id', $quiz->id)->max('score'); @endphp
                                    {{ in_array($quiz->id, $passed) ? 'Passed' : ($best ? "Best: {$best}%" : 'Not attempted') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
