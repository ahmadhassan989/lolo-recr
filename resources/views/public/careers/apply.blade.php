@extends('layouts.public')

@section('title', __('careers.apply_title').' — '.$job->title)

@section('content')
<a href="{{ route('careers.show', $job) }}" class="back-link"><span class="arrow-back">{{ $job->title }}</span></a>

<div class="apply-layout">
    <div class="form-card">
        <h1>{{ __('careers.apply_title') }}</h1>
        <p class="form-sub">{{ $job->title }}@if ($job->department) · {{ $job->department }}@endif · {{ $job->location ?? __('careers.remote') }}</p>

        @if ($errors->any())
            <div class="alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('careers.submit', $job) }}" enctype="multipart/form-data" class="application-form">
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
            <div class="field">
                <label for="resume">{{ __('careers.resume') }} <span class="optional">{{ __('careers.resume_hint') }}</span></label>
                <input type="file" id="resume" name="resume" accept=".pdf,.doc,.docx" required class="file-input">
            </div>
            <div class="field">
                <label for="cover_letter">{{ __('careers.cover_letter') }} <span class="optional">{{ __('careers.optional') }}</span></label>
                <textarea id="cover_letter" name="cover_letter" rows="4" placeholder="{{ __('careers.cover_placeholder') }}">{{ old('cover_letter') }}</textarea>
            </div>
            <button class="btn btn-primary btn-block">{{ __('careers.submit') }}</button>
            <p class="form-note">{{ __('careers.submit_note') }}</p>
        </form>
    </div>
</div>
@endsection
