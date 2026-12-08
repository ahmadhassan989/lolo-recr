@extends('layouts.public')

@section('title', __('careers.nav_positions'))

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
    <h1>{{ __('careers.hero_title') }}</h1>
    <p class="hero-sub">{{ __('careers.hero_sub', ['count' => $jobs->total()]) }}</p>
    <div class="hero-cta">
        <a href="#jobs" class="btn btn-primary btn-lg">{{ __('careers.hero_cta_jobs') }}</a>
        <a href="{{ route('academy.index') }}" class="btn btn-outline btn-lg">{{ __('careers.hero_cta_academy') }}</a>
    </div>
</section>

<div class="how-strip">
    <div class="how-step"><span class="how-num">1</span><p>{{ __('careers.how_1') }}</p></div>
    <div class="how-step"><span class="how-num">2</span><p>{{ __('careers.how_2') }}</p></div>
    <div class="how-step"><span class="how-num">3</span><p>{{ __('careers.how_3') }}</p></div>
</div>

<form method="GET" action="{{ route('careers.index') }}" class="filters filter-bar">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('careers.search_placeholder') }}" class="filter-search">
    @if ($departments->isNotEmpty())
        <select name="department" class="filter-select">
            <option value="">{{ __('careers.all_departments') }}</option>
            @foreach ($departments as $department)
                <option value="{{ $department }}" @selected(request('department') === $department)>{{ $department }}</option>
            @endforeach
        </select>
    @endif
    @if ($types->isNotEmpty())
        <select name="type" class="filter-select">
            <option value="">{{ __('careers.any_type') }}</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(request('type') === $type)>{{ __('careers.type_'.$type) !== 'careers.type_'.$type ? __('careers.type_'.$type) : str_replace('_', ' ', Str::title($type)) }}</option>
            @endforeach
        </select>
    @endif
    <button type="submit" class="btn btn-primary">{{ __('careers.search') }}</button>
    @if (request()->hasAny(['q', 'department', 'type']))
        <a href="{{ route('careers.index') }}" class="filter-clear">{{ __('careers.clear') }}</a>
    @endif
</form>

<div class="jobs-grid" id="jobs">
    @forelse ($jobs as $job)
        @php
            $deptLabel = $job->department ?: __('careers.general_dept');
            $tint = abs(crc32($deptLabel)) % 6;
            $mono = mb_substr(preg_replace('/^[اأإآ]ل/u', '', trim($deptLabel)), 0, 1) ?: mb_substr(trim($deptLabel), 0, 1);
            $typeLabel = $job->employment_type ? (__('careers.type_'.$job->employment_type) !== 'careers.type_'.$job->employment_type ? __('careers.type_'.$job->employment_type) : str_replace('_', ' ', Str::title($job->employment_type))) : null;
        @endphp
        <article class="job-card">
            <div class="job-card-head">
                <span class="job-mono tint-{{ $tint }}" aria-hidden="true">{{ $mono }}</span>
                <div class="job-head-txt">
                    <h3 class="job-title"><a href="{{ route('careers.show', $job) }}" class="stretched-link">{{ $job->title }}</a></h3>
                    <p class="job-sub">
                        <span class="tint-text-{{ $tint }} fw-700">{{ $deptLabel }}</span>
                        @if ($typeLabel)<span class="sep">·</span><span>{{ $typeLabel }}</span>@endif
                        @if ($job->created_at)<span class="sep">·</span><span>{{ __('careers.posted', ['time' => $job->created_at->diffForHumans()]) }}</span>@endif
                    </p>
                </div>
            </div>
            <ul class="job-meta">
                <li><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>{{ $job->location ?? __('careers.remote') }}</li>
                @if ($job->deadline)
                    <li class="{{ $job->deadline->diffInDays(now()) <= 7 ? 'meta-urgent' : '' }}">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        {{ __('careers.closes', ['date' => $job->deadline->translatedFormat('M j')]) }}
                    </li>
                @endif
            </ul>
            @if ($job->skills)
                @php $skillList = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $job->skills)))); @endphp
                <div class="skill-chips">
                    @foreach (array_slice($skillList, 0, 3) as $skill)
                        <span class="chip">{{ $skill }}</span>
                    @endforeach
                    @if (count($skillList) > 3)
                        <span class="chip chip-more">+{{ count($skillList) - 3 }}</span>
                    @endif
                </div>
            @endif
            <div class="job-card-foot">
                @if ($job->salary_range)
                    <span class="job-salary"><span dir="ltr">{{ $job->salary_range }}</span></span>
                @endif
                <span class="btn btn-apply">{{ __('careers.card_apply') }}<span class="arrow-next"></span></span>
            </div>
        </article>
    @empty
        <div class="empty-state">
            <h3>{{ __('careers.empty_title') }}</h3>
            <p>{!! __('careers.empty_hint', ['url' => route('careers.index')]) !!}</p>
        </div>
    @endforelse
</div>

{{ $jobs->links() }}
@endsection
