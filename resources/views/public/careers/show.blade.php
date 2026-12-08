@extends('layouts.public')

@section('title', $job->title)

@section('content')
<a href="{{ route('careers.index') }}" class="back-link"><span class="arrow-back">{{ __('careers.back_all') }}</span></a>

<div class="job-layout">
    <div class="job-main">
        <div class="job-card-top">
            @if ($job->department)
                <span class="badge">{{ $job->department }}</span>
            @endif
            @if ($job->employment_type)
                <span class="badge badge-muted">{{ __('careers.type_'.$job->employment_type) !== 'careers.type_'.$job->employment_type ? __('careers.type_'.$job->employment_type) : str_replace('_', ' ', Str::title($job->employment_type)) }}</span>
            @endif
        </div>
        <h1 class="job-heading">{{ $job->title }}</h1>

        <section class="job-section">
            <h4>{{ __('careers.about_role') }}</h4>
            <div class="rich-text">{!! $job->description ? nl2br(e($job->description)) : __('careers.about_fallback') !!}</div>
        </section>

        @if ($job->requirements)
            <section class="job-section">
                <h4>{{ __('careers.what_you_bring') }}</h4>
                <div class="rich-text">{!! nl2br(e($job->requirements)) !!}</div>
            </section>
        @endif

        @if ($job->skills)
            <section class="job-section">
                <h4>{{ __('careers.skills') }}</h4>
                <div class="skill-chips">
                    @foreach (array_filter(array_map('trim', preg_split('/[,\n]+/', $job->skills))) as $skill)
                        <span class="chip">{{ $skill }}</span>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <aside class="job-aside">
        <div class="apply-card">
            <ul class="apply-facts">
                <li><span>{{ __('careers.location') }}</span><strong>{{ $job->location ?? __('careers.remote') }}</strong></li>
                @if ($job->employment_type)
                    <li><span>{{ __('careers.type') }}</span><strong>{{ __('careers.type_'.$job->employment_type) !== 'careers.type_'.$job->employment_type ? __('careers.type_'.$job->employment_type) : str_replace('_', ' ', Str::title($job->employment_type)) }}</strong></li>
                @endif
                @if ($job->salary_range)
                    <li><span>{{ __('careers.salary') }}</span><strong dir="ltr">{{ $job->salary_range }}</strong></li>
                @endif
                @if ($job->deadline)
                    <li><span>{{ __('careers.apply_by') }}</span><strong class="{{ $job->deadline->diffInDays(now()) <= 7 ? 'meta-urgent' : '' }}">{{ $job->deadline->translatedFormat('M j, Y') }}</strong></li>
                @endif
            </ul>
            <a href="{{ route('careers.apply', $job) }}" class="btn btn-primary btn-block">{{ __('careers.apply_for_role') }}</a>
            <p class="apply-note">{{ __('careers.apply_note') }}</p>
        </div>
    </aside>
</div>
@endsection
