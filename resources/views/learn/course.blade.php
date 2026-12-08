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
            <a href="{{ route('learn.index') }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; My Learning</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <x-status-badge :status="$enrollment->status" />
                        <p class="mt-2 text-sm text-slate-500">{{ $course->track }} · {{ $course->duration_weeks }} weeks · {{ $course->lessons->count() }} lessons</p>
                    </div>
                    <div class="w-56">
                        <div class="flex justify-between text-xs text-slate-500"><span>Progress</span><span>{{ $enrollment->progress }}%</span></div>
                        <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-ark-navy" style="width: {{ $enrollment->progress }}%"></div>
                        </div>
                    </div>
                </div>
                @if ($enrollment->status === 'certified')
                    <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                        Certificate {{ $enrollment->certificate_no }} — you're now placement-ready in our hiring pipeline.
                    </div>
                @endif
            </div>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <h3 class="font-semibold text-slate-900">Lessons</h3>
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
                                    <p class="text-xs text-slate-400">{{ $lesson->type }} · {{ $lesson->duration_minutes }} min</p>
                                </div>
                            </div>
                            <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="text-sm font-semibold text-ark-navy hover:underline">{{ $isDone ? 'Review' : 'Open' }}</a>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if ($course->quizzes->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">Assessments</h3>
                    <ul class="mt-3 space-y-3">
                        @foreach ($course->quizzes as $quiz)
                            @php $quizPassed = in_array($quiz->id, $passed); @endphp
                            <li class="flex items-center justify-between gap-4 rounded-lg border border-slate-100 px-4 py-3">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $quiz->title }}</p>
                                    <p class="text-xs text-slate-400">{{ $quiz->questions->count() }} questions · pass at {{ $quiz->pass_score }}%</p>
                                </div>
                                @if ($quizPassed)
                                    <span class="rounded-md bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-700">Passed</span>
                                @elseif ($enrollment->isLearning())
                                    <a href="{{ route('learn.quiz', [$enrollment, $quiz]) }}" class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">Take quiz</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($enrollment->status === 'completed')
                <div class="rounded-xl border border-ark-primary bg-white p-6 shadow-ark-sm text-sm text-slate-700">
                    All lessons completed{{ $missing['quizzes'] ? " — pass the remaining assessments to earn your certificate." : '.' }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
