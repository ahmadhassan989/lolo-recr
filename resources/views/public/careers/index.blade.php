@extends('layouts.public')

@section('title', __('careers.nav_positions'))

@section('content')
<section class="hero">
    <h1>{{ __('careers.hero_title') }}</h1>
    <p class="hero-sub">{{ __('careers.hero_sub', ['count' => $jobs->total()]) }}</p>
</section>

<form method="GET" action="{{ route('careers.index') }}" class="filters">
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

<div class="jobs-grid">
    @forelse ($jobs as $job)
        <article class="job-card">
            <div class="job-card-top">
                @if ($job->department)
                    <span class="badge">{{ $job->department }}</span>
                @endif
                @if ($job->employment_type)
                    <span class="badge badge-muted">{{ __('careers.type_'.$job->employment_type) !== 'careers.type_'.$job->employment_type ? __('careers.type_'.$job->employment_type) : str_replace('_', ' ', Str::title($job->employment_type)) }}</span>
                @endif
            </div>
            <h3 class="job-title"><a href="{{ route('careers.show', $job) }}">{{ $job->title }}</a></h3>
            <ul class="job-meta">
                <li>{{ $job->location ?? __('careers.remote') }}</li>
                @if ($job->salary_range)
                    <li><span dir="ltr">{{ $job->salary_range }}</span></li>
                @endif
                @if ($job->deadline)
                    <li class="{{ $job->deadline->diffInDays(now()) <= 7 ? 'meta-urgent' : '' }}">
                        {{ __('careers.closes', ['date' => $job->deadline->translatedFormat('M j')]) }}
                    </li>
                @endif
            </ul>
            @if ($job->skills)
                <div class="skill-chips">
                    @foreach (array_slice(array_filter(array_map('trim', preg_split('/[,\n]+/', $job->skills))), 0, 4) as $skill)
                        <span class="chip">{{ $skill }}</span>
                    @endforeach
                </div>
            @endif
            <a href="{{ route('careers.show', $job) }}" class="btn btn-ghost"><span class="arrow-next">{{ __('careers.view_position') }}</span></a>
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
