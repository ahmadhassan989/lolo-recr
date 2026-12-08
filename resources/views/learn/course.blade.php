<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $enrollment->course->title }}</h2>
    </x-slot>

    @php
        $course = $enrollment->course;
        $done = $enrollment->completedLessonIds();
        $passed = $enrollment->passedQuizIds();
        $missing = $enrollment->missingRequirements();
    @endphp

    <div class="py-6">
        <div class="max-w-5xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <a href="{{ route('learn.index') }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; {{ __('careers.learn_my_learning') }}</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <x-status-badge :status="$enrollment->status" />
                        <p class="mt-2 text-sm text-slate-500">{{ __('careers.academy_track_'.$course->track) }} · {{ $course->duration_weeks }} {{ __('careers.learn_weeks') }} · {{ $course->lessons->count() }} {{ __('careers.learn_lessons') }}</p>
                    </div>
                    <div class="w-56">
                        <div class="flex justify-between text-xs text-slate-500"><span>{{ __('careers.learn_progress') }}</span><span>{{ $enrollment->progress }}%</span></div>
                        <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-ark-navy" style="width: {{ $enrollment->progress }}%"></div>
                        </div>
                    </div>
                </div>
                @if ($enrollment->status === 'certified')
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                        <span class="text-sm font-semibold text-emerald-800">
                            {{ __('careers.learn_cert_line', ['cert' => $enrollment->certificate_no]) }}
                        </span>
                        <a href="{{ route('learn.certificate', $enrollment) }}" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">{{ __('careers.learn_download_cert') }}</a>
                    </div>
                @endif
            </div>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <h3 class="font-semibold text-slate-900">{{ __('careers.learn_lessons_title') }}</h3>
                <ol class="mt-3 divide-y divide-slate-100">
                    @foreach ($course->lessons as $lesson)
                        @php $isDone = in_array($lesson->id, $done); @endphp
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold {{ $isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $isDone ? '✓' : $loop->iteration }}
                                </span>
                                <div>
                                    <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="font-medium text-slate-800 hover:text-ark-navy">{{ $lesson->title }}</a>
                                    <p class="text-xs text-slate-400">{{ __('careers.learn_type_'.$lesson->type) }} · {{ $lesson->duration_minutes }} {{ __('careers.learn_min') }}</p>
                                </div>
                            </div>
                            <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="text-sm font-semibold text-ark-navy hover:underline">{{ $isDone ? __('careers.learn_review') : __('careers.learn_open') }}</a>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if ($course->quizzes->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">{{ __('careers.learn_assessments') }}</h3>
                    <ul class="mt-3 space-y-3">
                        @foreach ($course->quizzes as $quiz)
                            @php $quizPassed = in_array($quiz->id, $passed); @endphp
                            <li class="flex items-center justify-between gap-4 rounded-lg border border-slate-100 px-4 py-3">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $quiz->title }}</p>
                                    <p class="text-xs text-slate-400">{{ $quiz->questions->count() }} {{ __('careers.learn_questions') }} · {{ __('careers.learn_pass_at', ['score' => $quiz->pass_score]) }}</p>
                                </div>
                                @if ($quizPassed)
                                    <span class="rounded-md bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-700">{{ __('careers.learn_passed') }}</span>
                                @elseif ($enrollment->isLearning())
                                    <a href="{{ route('learn.quiz', [$enrollment, $quiz]) }}" class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">{{ __('careers.learn_take_quiz') }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($course->sessions->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">{{ __('careers.learn_live_sessions') }}</h3>
                    <ul class="mt-3 space-y-3">
                        @foreach ($course->sessions as $session)
                            @php $att = $enrollment->sessionAttendance->firstWhere('course_session_id', $session->id); @endphp
                            <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-100 px-4 py-3">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $session->title }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $session->session_at->translatedFormat('l, M j · H:i') }} · {{ $session->duration_minutes }} {{ __('careers.learn_min') }}
                                        @if($session->location) · {{ $session->location }} @endif
                                        @if($session->instructor) · {{ $session->instructor }} @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    @if ($att?->attended)
                                        <span class="rounded-md bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ __('careers.learn_attended') }} ✓</span>
                                    @elseif ($session->isPast())
                                        <span class="rounded-md bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500">{{ __('careers.learn_missed') }}</span>
                                    @else
                                        <span class="rounded-md bg-ark-soft px-3 py-1 text-xs font-semibold text-ark-navy">{{ __('careers.learn_upcoming') }}</span>
                                    @endif
                                    @if (! $session->isPast())
                                        <a href="{{ route('learn.session.ics', [$enrollment, $session]) }}" class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50" title="{{ __('careers.learn_add_calendar') }}">+ {{ __('careers.learn_calendar') }}</a>
                                    @endif
                                    @if ($session->meeting_url && ! $session->isPast())
                                        <a href="{{ $session->meeting_url }}" target="_blank" class="rounded-md bg-ark-navy px-3 py-1.5 text-xs font-semibold text-white hover:bg-ark-ink">{{ __('careers.learn_join') }}</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($enrollment->status === 'completed')
                <div class="rounded-xl border border-ark-primary bg-white p-6 shadow-ark-sm text-sm text-slate-700">
                    {{ $missing['quizzes'] ? __('careers.learn_completed_quizzes') : __('careers.learn_completed') }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
