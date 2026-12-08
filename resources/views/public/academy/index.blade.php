@extends('layouts.public')

@section('title', __('careers.nav_academy'))

@section('content')
<section class="hero">
    <div class="hero-partners">
        <span class="hero-partner-label">{{ __('careers.hero_partners') }}</span>
        <div class="hero-partner-logos">
            <img src="{{ asset('brand/arkan-logo.png') }}" alt="Arkan Al-Barq" class="partner-logo partner-arkan">
            <span class="partner-x">×</span>
            <img src="{{ asset('brand/aqari-smart.png') }}" alt="Aqari Smart" class="partner-logo partner-aqari">
        </div>
    </div>
    <h1>{{ __('careers.academy_hero_title') }}</h1>
    <p class="hero-sub">{{ __('careers.academy_hero_sub', ['count' => $courses->total()]) }}</p>
    <div class="hero-cta">
        <a href="#courses" class="btn btn-primary btn-lg">{{ __('careers.hero_cta_academy') }}</a>
        <a href="{{ route('careers.index') }}" class="btn btn-outline btn-lg">{{ __('careers.hero_cta_jobs') }}</a>
    </div>
</section>

<div class="how-strip">
    <div class="how-step"><span class="how-num">1</span><p>{{ __('careers.academy_how_1') }}</p></div>
    <div class="how-step"><span class="how-num">2</span><p>{{ __('careers.academy_how_2') }}</p></div>
    <div class="how-step"><span class="how-num">3</span><p>{{ __('careers.academy_how_3') }}</p></div>
</div>

<form method="GET" action="{{ route('academy.index') }}" class="filters filter-bar">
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

<div class="jobs-grid" id="courses">
    @forelse ($courses as $course)
        @php
            $trackLabel = __('careers.academy_track_'.$course->track);
            $tint = abs(crc32($course->track)) % 6;
            $mono = mb_substr(preg_replace('/^[اأإآ]ل/u', '', trim($trackLabel)), 0, 1) ?: mb_substr(trim($trackLabel), 0, 1);
        @endphp
        <article class="job-card">
            <div class="job-card-head">
                <span class="job-mono tint-{{ $tint }}" aria-hidden="true">{{ $mono }}</span>
                <div class="job-head-txt">
                    <h3 class="job-title"><a href="{{ route('academy.show', $course) }}" class="stretched-link">{{ $course->title }}</a></h3>
                    <p class="job-sub">
                        <span class="tint-text-{{ $tint }} fw-700">{{ $trackLabel }}</span>
                        <span class="sep">·</span><span>{{ __('careers.academy_level_'.$course->level) }}</span>
                        @if ((float) $course->price === 0.0)<span class="sep">·</span><span class="free-tag">{{ __('careers.academy_free') }}</span>@endif
                    </p>
                </div>
            </div>
            @if ($course->summary)
                <p class="course-summary">{{ $course->summary }}</p>
            @endif
            <ul class="job-meta">
                <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>{{ __('careers.academy_lessons', ['count' => $course->lessons_count]) }}</li>
                <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>{{ __('careers.academy_weeks', ['count' => $course->duration_weeks]) }}</li>
                @if ($course->instructor_name)
                    <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>{{ $course->instructor_name }}</li>
                @endif
            </ul>
            @if ($course->skills)
                @php $courseSkills = $course->skillsList(); @endphp
                <div class="skill-chips">
                    @foreach (array_slice($courseSkills, 0, 3) as $skill)
                        <span class="chip">{{ $skill }}</span>
                    @endforeach
                    @if (count($courseSkills) > 3)
                        <span class="chip chip-more">+{{ count($courseSkills) - 3 }}</span>
                    @endif
                </div>
            @endif
            <div class="job-card-foot">
                <span class="job-salary">{{ (float) $course->price === 0.0 ? __('careers.academy_free') : number_format((float) $course->price, 0).' JOD' }}</span>
                <span class="btn btn-apply">{{ __('careers.academy_enroll') }}<span class="arrow-next"></span></span>
            </div>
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
