<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $lesson->title }}</h2>
    </x-slot>

    @php
        $lessons = $course->lessons;
        $idx = $lessons->search(fn ($l) => $l->id === $lesson->id);
        $prev = $idx > 0 ? $lessons[$idx - 1] : null;
        $next = $idx < $lessons->count() - 1 ? $lessons[$idx + 1] : null;
        $isDone = in_array($lesson->id, $enrollment->completedLessonIds());
    @endphp

    <div class="py-6">
        <div class="max-w-4xl mx-auto space-y-5 sm:px-6 lg:px-8">
            <a href="{{ route('learn.course', $enrollment) }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; {{ $course->title }}</a>

            <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                <div class="flex items-center gap-3 text-xs text-slate-500">
                    <span class="rounded bg-ark-soft px-2 py-0.5 font-semibold uppercase tracking-wide text-ark-navy">{{ __('careers.learn_type_'.$lesson->type) }}</span>
                    <span>{{ $lesson->duration_minutes }} {{ __('careers.learn_min') }}</span>
                    <span>{{ __('careers.learn_lesson_of', ['num' => $idx + 1, 'total' => $lessons->count()]) }}</span>
                </div>

                @if ($lesson->type === 'video' && $lesson->embedUrl())
                    <div class="mt-4 aspect-video overflow-hidden rounded-lg bg-black">
                        <iframe src="{{ $lesson->embedUrl() }}" class="h-full w-full" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                @endif

                @if ($lesson->content)
                    <div class="prose prose-slate mt-4 max-w-none text-slate-700">{!! nl2br(e($lesson->content)) !!}</div>
                @endif

                @if ($lesson->attachment_path)
                    <a href="{{ asset('storage/'.$lesson->attachment_path) }}" target="_blank" class="mt-4 inline-block text-sm font-semibold text-ark-navy hover:underline">{{ __('careers.learn_download_material') }} &darr;</a>
                @endif

                <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <div class="min-w-0">
                        @if ($prev)
                            <a href="{{ route('learn.lesson', [$enrollment, $prev]) }}" class="text-sm font-semibold text-slate-500 hover:text-ark-navy">&larr; {{ Str::limit($prev->title, 40) }}</a>
                        @endif
                    </div>
                    @if ($enrollment->isLearning())
                        <form method="POST" action="{{ route('learn.lesson.complete', [$enrollment, $lesson]) }}">
                            @csrf
                            @if ($isDone)
                                <span class="rounded-md bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700">{{ __('careers.learn_completed_lesson') }} ✓</span>
                            @else
                                <button class="rounded-md bg-ark-navy px-5 py-2 text-sm font-semibold text-white shadow-ark-sm hover:bg-ark-ink">{{ __('careers.learn_mark_complete') }}</button>
                            @endif
                        </form>
                    @endif
                    <div class="min-w-0 text-end">
                        @if ($next)
                            <a href="{{ route('learn.lesson', [$enrollment, $next]) }}" class="text-sm font-semibold text-slate-500 hover:text-ark-navy">{{ Str::limit($next->title, 40) }} &rarr;</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
