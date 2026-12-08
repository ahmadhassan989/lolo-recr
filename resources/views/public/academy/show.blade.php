@extends('layouts.public')

@section('title', $course->title)

@section('content')
<a href="{{ route('academy.index') }}" class="back-link"><span class="arrow-back">{{ __('careers.nav_academy') }}</span></a>

<div class="job-layout">
    <div class="job-main">
        <div class="job-card-top">
            <span class="badge">{{ __('careers.academy_track_'.$course->track) }}</span>
            <span class="badge badge-muted">{{ __('careers.academy_level_'.$course->level) }}</span>
        </div>
        <h1 class="job-heading">{{ $course->title }}</h1>
        @if ($course->summary)
            <p class="course-lede">{{ $course->summary }}</p>
        @endif

        @if ($course->description)
            <section class="job-section">
                <h4>{{ __('careers.about_role') }}</h4>
                <div class="rich-text">{!! nl2br(e($course->description)) !!}</div>
            </section>
        @endif

        @if ($course->outcomes)
            <section class="job-section">
                <h4>{{ __('careers.academy_what_you_learn') }}</h4>
                <div class="rich-text">{!! nl2br(e($course->outcomes)) !!}</div>
            </section>
        @endif

        @if ($course->lessons->isNotEmpty())
            <section class="job-section">
                <h4>{{ __('careers.academy_syllabus') }}</h4>
                <ol class="syllabus">
                    @foreach ($course->lessons as $lesson)
                        <li>
                            <span class="syllabus-title">{{ $lesson->title }}</span>
                            <span class="syllabus-meta">
                                {{ $lesson->duration_minutes }} min
                                @if ($lesson->is_preview)
                                    · <em>{{ __('careers.academy_preview') }}</em>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($course->skills)
            <section class="job-section">
                <h4>{{ __('careers.skills') }}</h4>
                <div class="skill-chips">
                    @foreach ($course->skillsList() as $skill)
                        <span class="chip">{{ $skill }}</span>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <aside class="job-aside">
        <div class="apply-card">
            <ul class="apply-facts">
                <li><span>{{ __('careers.academy_duration') }}</span><strong>{{ __('careers.academy_weeks', ['count' => $course->duration_weeks]) }}</strong></li>
                <li><span>{{ __('careers.academy_lessons', ['count' => $course->lessons->count()]) }}</span><strong>{{ $course->lessons->sum('duration_minutes') }} min</strong></li>
                @if ($course->instructor_name)
                    <li><span>{{ __('careers.academy_instructor') }}</span><strong>{{ $course->instructor_name }}</strong></li>
                @endif
                <li><span>{{ __('careers.academy_price') }}</span><strong>{{ (float) $course->price === 0.0 ? __('careers.academy_free') : number_format((float) $course->price, 0).' JOD' }}</strong></li>
                <li><span></span><strong>{{ __('careers.academy_certificate') }}</strong></li>
            </ul>
            <a href="{{ route('academy.enroll', $course) }}" class="btn btn-primary btn-block">{{ __('careers.academy_enroll') }}</a>
            <p class="apply-note">{{ __('careers.academy_submit_note') }}</p>
        </div>
    </aside>
</div>
@endsection
