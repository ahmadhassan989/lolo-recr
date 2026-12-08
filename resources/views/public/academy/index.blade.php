@extends('layouts.public')

@section('title', __('careers.nav_academy'))

@section('content')
<section class="hero">
    <h1>{{ __('careers.academy_hero_title') }}</h1>
    <p class="hero-sub">{{ __('careers.academy_hero_sub', ['count' => $courses->total()]) }}</p>
</section>

<div class="how-strip">
    <div class="how-step"><span class="how-num">1</span><p>{{ __('careers.academy_how_1') }}</p></div>
    <div class="how-step"><span class="how-num">2</span><p>{{ __('careers.academy_how_2') }}</p></div>
    <div class="how-step"><span class="how-num">3</span><p>{{ __('careers.academy_how_3') }}</p></div>
</div>

<form method="GET" action="{{ route('academy.index') }}" class="filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('careers.academy_search_placeholder') }}" class="filter-search">
    @if ($tracks->isNotEmpty())
        <select name="track" class="filter-select">
            <option value="">{{ __('careers.academy_all_tracks') }}</option>
            @foreach ($tracks as $track)
                <option value="{{ $track }}" @selected(request('track') === $track)>{{ __('careers.academy_track_'.$track) }}</option>
            @endforeach
        </select>
    @endif
    <button type="submit" class="btn btn-primary">{{ __('careers.search') }}</button>
    @if (request()->hasAny(['q', 'track']))
        <a href="{{ route('academy.index') }}" class="filter-clear">{{ __('careers.clear') }}</a>
    @endif
</form>

<div class="jobs-grid">
    @forelse ($courses as $course)
        <article class="job-card">
            <div class="job-card-top">
                <span class="badge">{{ __('careers.academy_track_'.$course->track) }}</span>
                <span class="badge badge-muted">{{ __('careers.academy_level_'.$course->level) }}</span>
                @if ((float) $course->price === 0.0)
                    <span class="badge badge-muted">{{ __('careers.academy_free') }}</span>
                @endif
            </div>
            <h3 class="job-title"><a href="{{ route('academy.show', $course) }}">{{ $course->title }}</a></h3>
            @if ($course->summary)
                <p class="course-summary">{{ $course->summary }}</p>
            @endif
            <ul class="job-meta">
                <li>{{ __('careers.academy_lessons', ['count' => $course->lessons_count]) }}</li>
                <li>{{ __('careers.academy_weeks', ['count' => $course->duration_weeks]) }}</li>
                @if ($course->instructor_name)
                    <li>{{ $course->instructor_name }}</li>
                @endif
            </ul>
            @if ($course->skills)
                <div class="skill-chips">
                    @foreach (array_slice($course->skillsList(), 0, 4) as $skill)
                        <span class="chip">{{ $skill }}</span>
                    @endforeach
                </div>
            @endif
            <a href="{{ route('academy.show', $course) }}" class="btn btn-ghost"><span class="arrow-next">{{ __('careers.academy_view_course') }}</span></a>
        </article>
    @empty
        <div class="empty-state">
            <h3>{{ __('careers.academy_empty_title') }}</h3>
            <p>{!! __('careers.academy_empty_hint', ['url' => route('academy.index')]) !!}</p>
        </div>
    @endforelse
</div>

{{ $courses->links() }}
@endsection
