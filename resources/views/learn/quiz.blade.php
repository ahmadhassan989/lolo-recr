<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $quiz->title }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <a href="{{ route('learn.course', $enrollment) }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; {{ $enrollment->course->title }}</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-slate-500">{{ $quiz->questions->count() }} {{ __('careers.learn_questions') }} · {{ __('careers.learn_pass_at', ['score' => $quiz->pass_score]) }}</p>
                    @if ($lastAttempt)
                        <p class="text-sm {{ $lastAttempt->passed ? 'text-emerald-600' : 'text-slate-500' }}">{{ __('careers.learn_last_attempt') }}: {{ $lastAttempt->score }}%</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('learn.quiz.submit', [$enrollment, $quiz]) }}" class="mt-5 space-y-6">
                    @csrf
                    @foreach ($quiz->questions as $question)
                        <fieldset>
                            <legend class="font-medium text-slate-800">{{ $loop->iteration }}. {{ $question->question }}</legend>
                            <div class="mt-3 space-y-2">
                                @foreach ($question->options as $i => $option)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-2.5 text-sm hover:border-ark-primary hover:bg-ark-soft/40 has-[:checked]:border-ark-navy has-[:checked]:bg-ark-soft">
                                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $i }}" class="text-ark-navy focus:ring-ark-navy" required>
                                        <span>{{ $option }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <button class="rounded-md bg-ark-navy px-6 py-2.5 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">{{ __('careers.learn_submit_answers') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
