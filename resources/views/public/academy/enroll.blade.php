@extends('layouts.public')

@section('title', __('careers.academy_enroll_title').' — '.$course->title)

@section('content')
<a href="{{ route('academy.show', $course) }}" class="back-link"><span class="arrow-back">{{ $course->title }}</span></a>

<div class="apply-layout">
    <div class="form-card">
        <h1>{{ __('careers.academy_enroll_title') }}</h1>
        <p class="form-sub">{{ $course->title }} · {{ __('careers.academy_track_'.$course->track) }} — {{ __('careers.academy_enroll_sub') }}</p>

        @if ($errors->any())
            <div class="alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('academy.enroll.submit', $course) }}" enctype="multipart/form-data" class="application-form">
            @csrf
            <div class="field-row">
                <div class="field">
                    <label for="first_name">{{ __('careers.first_name') }}</label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name">
                </div>
                <div class="field">
                    <label for="last_name">{{ __('careers.last_name') }}</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name">
                </div>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="email">{{ __('careers.email') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="field">
                    <label for="phone">{{ __('careers.phone') }} <span class="optional">{{ __('careers.optional') }}</span></label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                </div>
            </div>
            @if (($openCohorts ?? collect())->isNotEmpty())
                <div class="field">
                    <label for="cohort_id">{{ __('careers.academy_cohort') }} <span class="optional">{{ __('careers.optional') }}</span></label>
                    <select id="cohort_id" name="cohort_id" class="file-input">
                        <option value="">{{ __('careers.academy_cohort_any') }}</option>
                        @foreach ($openCohorts as $cohort)
                            <option value="{{ $cohort->id }}" @selected(old('cohort_id') == $cohort->id)>
                                {{ $cohort->name }}
                                @if ($cohort->starts_at) — {{ __('careers.academy_cohort_starts') }} {{ $cohort->starts_at->translatedFormat('M j, Y') }} @endif
                                @if ($cohort->seatsLeft() !== null) ({{ $cohort->seatsLeft() }} {{ __('careers.academy_seats_left') }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="field">
                <label for="resume">{{ __('careers.resume') }} <span class="optional">{{ __('careers.resume_hint') }}</span></label>
                <input type="file" id="resume" name="resume" accept=".pdf,.doc,docx" class="file-input">
            </div>
            <div class="field">
                <label for="motivation">{{ __('careers.academy_motivation') }} <span class="optional">{{ __('careers.optional') }}</span></label>
                <textarea id="motivation" name="motivation" rows="4" placeholder="{{ __('careers.academy_motivation_placeholder') }}">{{ old('motivation') }}</textarea>
            </div>
            <button class="btn btn-primary btn-block">{{ __('careers.academy_submit') }}</button>
            <p class="form-note">{{ __('careers.academy_submit_note') }}</p>
        </form>
    </div>
</div>
@endsection
