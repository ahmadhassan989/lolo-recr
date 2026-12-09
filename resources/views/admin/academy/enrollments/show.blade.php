<x-dynamic-component :component="$ctx === 'instructor' ? 'instructor-layout' : 'app-layout'">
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
            <a href="{{ route($ctx.'.enrollments.index') }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; {{ __('admin.enrollments') }}</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <x-status-badge :status="$enrollment->status" />
                        <p class="mt-2 text-sm text-slate-500">
                            {{ $enrollment->candidate->email }} · {{ __('admin.enum_applied') }} {{ $enrollment->created_at->translatedFormat('d M Y') }}
                            @if ($enrollment->certified_at) · {{ __('admin.enum_certified') }} {{ $enrollment->certified_at->translatedFormat('d M Y') }} ({{ $enrollment->certificate_no }}) @endif
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ __('admin.student_account') }}: {{ $enrollment->candidate->user_id ? __('admin.account_active') : __('admin.account_not_created') }}
                            @if ($enrollment->cohort) · {{ __('admin.cohort_l') }}: <strong class="text-slate-600">{{ $enrollment->cohort->name }}</strong> @endif
                            @can('candidates.view')
                                · <a href="{{ route('candidates.show', $enrollment->candidate_id) }}" class="text-ark-navy hover:underline">{{ __('admin.candidate_profile') }}</a>
                            @endcan
                        </p>
                    </div>
                    <div class="w-48">
                        <div class="flex justify-between text-xs text-slate-500"><span>{{ __('admin.progress') }}</span><span>{{ $enrollment->progress }}%</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full bg-ark-navy" style="width: {{ $enrollment->progress }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Payment status --}}
                @if ((float) ($enrollment->course->price ?? 0) > 0)
                    @if ($enrollment->isPaid())
                        <div class="mt-4 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                            <span class="text-sm font-semibold text-emerald-800">
                                {{ __('admin.enum_paid') }} {{ number_format((float) $enrollment->amount_paid, 2) }} {{ __('admin.enum_via') }} {{ \App\Support\EnumLabel::of($enrollment->payment_method) }} — {{ $enrollment->paid_at->translatedFormat('d M Y H:i') }}
                            </span>
                            @if ($enrollment->payment_note)
                                <span class="text-xs text-emerald-600">{{ $enrollment->payment_note }}</span>
                            @endif
                        </div>
                    @else
                        @can('academy.manage')
                            <form method="POST" action="{{ route('admin.enrollments.payment', $enrollment) }}" class="mt-4 flex flex-wrap items-end gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-amber-700">{{ __('admin.amount_course', ['amount' => number_format((float) $enrollment->course->price, 0)]) }}</label>
                                    <input type="number" step="0.01" min="0" name="amount_paid" value="{{ old('amount_paid', (float) $enrollment->course->price) }}" required class="mt-1 w-32 rounded border-amber-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-amber-700">{{ __('admin.method') }}</label>
                                    <select name="payment_method" class="mt-1 rounded border-amber-300 text-sm">
                                        @foreach (['transfer', 'cliq', 'cash', 'card', 'other'] as $v)
                                            <option value="{{ $v }}">{{ \App\Support\EnumLabel::of($v) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input name="payment_note" placeholder="{{ __('admin.note_optional') }}" class="flex-1 rounded border-amber-300 text-sm">
                                <button class="rounded-md bg-amber-600 px-4 py-2 text-sm font-semibold text-white">{{ __('admin.mark_paid') }}</button>
                            </form>
                        @else
                            <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700">{{ __('admin.payment_pending') }} — {{ number_format((float) $enrollment->course->price, 0) }}</p>
                        @endcan
                    @endif
                @endif

                <div class="mt-4 flex gap-3 border-t border-slate-100 pt-4">
                    @can('academy.manage')
                        @if ($enrollment->status === 'applied')
                            <form method="POST" action="{{ route('admin.enrollments.approve', $enrollment) }}">@csrf
                                <button class="rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow-ark-sm">{{ __('admin.approve_activate') }}</button>
                            </form>
                        @endif
                    @endcan
                    @if ($enrollment->status !== 'certified' && $enrollment->status !== 'dropped' && $enrollment->status !== 'applied')
                        <form method="POST" action="{{ route($ctx.'.enrollments.certify', $enrollment) }}">@csrf
                            <button class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700" @disabled(! $enrollment->readyToCertify())>
                                {{ __('admin.certify_if_complete') }}
                            </button>
                        </form>
                    @endif
                    @can('academy.manage')
                        @if ($enrollment->status !== 'certified' && $enrollment->status !== 'dropped')
                            <form method="POST" action="{{ route('admin.enrollments.drop', $enrollment) }}" onsubmit="return confirm('{{ __('admin.confirm_drop_enrollment') }}')">@csrf
                                <button class="rounded-md border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600">{{ __('admin.drop') }}</button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <h3 class="font-semibold text-slate-900">{{ __('admin.lessons') }}</h3>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($enrollment->course->lessons as $lesson)
                        <li class="flex items-center justify-between py-2.5">
                            <span class="{{ in_array($lesson->id, $done) ? 'text-slate-800' : 'text-slate-400' }}">{{ $lesson->title }}</span>
                            <span class="text-xs {{ in_array($lesson->id, $done) ? 'text-emerald-600 font-semibold' : 'text-slate-300' }}">
                                {{ in_array($lesson->id, $done) ? __('admin.done') : '—' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($enrollment->course->sessions->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">{{ __('admin.session_attendance') }}</h3>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach ($enrollment->course->sessions as $session)
                            @php $att = $enrollment->sessionAttendance->firstWhere('course_session_id', $session->id); @endphp
                            <li class="flex items-center justify-between py-2.5">
                                <span class="text-slate-700">{{ $session->title }} <span class="text-xs text-slate-400">{{ $session->session_at->translatedFormat('d M, H:i') }}</span></span>
                                <span class="text-xs font-semibold {{ $att?->attended ? 'text-emerald-600' : ($session->isPast() ? 'text-rose-500' : 'text-slate-400') }}">
                                    {{ $att?->attended ? __('admin.attended_l') : ($session->isPast() ? __('admin.missed_s') : __('admin.upcoming_s')) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($enrollment->course->quizzes->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">{{ __('admin.quizzes_l') }}</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($enrollment->course->quizzes as $quiz)
                            @php
                                $attempts = $enrollment->quizAttempts->where('quiz_id', $quiz->id)->sortByDesc('attempted_at')->values();
                                $best = $attempts->max('score');
                                $latest = $attempts->first();
                            @endphp
                            <li class="rounded-lg border border-slate-100 px-4 py-2.5">
                                <div class="flex items-center justify-between">
                                    <span>{{ $quiz->title }} <span class="text-xs text-slate-400">({{ __('admin.pass_label') }} {{ $quiz->pass_score }}%)</span></span>
                                    <span class="text-xs font-semibold {{ in_array($quiz->id, $passed) ? 'text-emerald-600' : 'text-slate-400' }}">
                                        {{ in_array($quiz->id, $passed) ? __('admin.passed_s') : ($best ? "Best: {$best}%" : __('admin.not_attempted')) }}
                                    </span>
                                </div>
                                @if ($attempts->isNotEmpty())
                                    <div class="mt-2 space-y-1 text-xs text-slate-500">
                                        @foreach ($attempts->take(3) as $attempt)
                                            <div class="flex items-center gap-3">
                                                <span>{{ $attempt->attempted_at?->translatedFormat('d M H:i') ?? '—' }}</span>
                                                <span class="font-semibold {{ $attempt->passed ? 'text-emerald-600' : 'text-rose-500' }}">{{ $attempt->score }}%</span>
                                                @if ($attempt->answers)
                                                    <details class="flex-1">
                                                        <summary class="cursor-pointer text-ark-navy hover:underline">{{ __('admin.attempt_detail') }}</summary>
                                                        <ul class="mt-1 space-y-1 border-s-2 border-slate-200 ps-3">
                                                            @foreach ($quiz->questions as $q)
                                                                @php
                                                                    $chosen = $attempt->answers[$q->id] ?? null;
                                                                    $ok = $chosen !== null && (int) $chosen === (int) $q->correct_option;
                                                                    $opts = $q->options;
                                                                @endphp
                                                                <li>
                                                                    <span class="{{ $ok ? 'text-emerald-700' : 'text-rose-600 font-semibold' }}">{{ $ok ? '✓' : '✗' }}</span>
                                                                    <span class="text-slate-600">{{ $q->question }}</span>
                                                                    <span class="text-slate-400">
                                                                        — {{ __('admin.chosen') }}: {{ $chosen !== null ? ($opts[$chosen] ?? $chosen) : '—' }}
                                                                        @if (! $ok) · {{ __('admin.correct_is') }}: {{ $opts[$q->correct_option] ?? $q->correct_option }} @endif
                                                                    </span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </details>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-dynamic-component>
