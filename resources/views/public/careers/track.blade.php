@extends('layouts.public')

@section('title', __('careers.track_title'))

@section('content')
@php
    $statusInfo = [
        'applied' => ['label' => __('careers.status_received'), 'desc' => __('careers.status_received_desc'), 'cls' => 'badge'],
        'screening' => ['label' => __('careers.status_screening'), 'desc' => __('careers.status_screening_desc'), 'cls' => 'badge badge-review'],
        'interview' => ['label' => __('careers.status_interview'), 'desc' => __('careers.status_interview_desc'), 'cls' => 'badge badge-warn'],
        'offer' => ['label' => __('careers.status_offer'), 'desc' => __('careers.status_offer_desc'), 'cls' => 'badge badge-offer'],
        'hired' => ['label' => __('careers.status_hired'), 'desc' => __('careers.status_hired_desc'), 'cls' => 'badge badge-success'],
        'rejected' => ['label' => __('careers.status_rejected'), 'desc' => __('careers.status_rejected_desc'), 'cls' => 'badge badge-danger'],
    ];
@endphp

<a href="{{ route('careers.index') }}" class="back-link"><span class="arrow-back">{{ __('careers.back_all') }}</span></a>

<div class="apply-layout">
    <div class="form-card">
        <h1>{{ __('careers.track_title') }}</h1>
        <p class="form-sub">{{ __('careers.track_sub') }}</p>

        @if ($errors->any())
            <div class="alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('careers.track.submit') }}" class="application-form">
            @csrf
            <div class="field-row">
                <div class="field">
                    <label for="email">{{ __('careers.track_email') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="field">
                    <label for="reference">{{ __('careers.track_reference') }}</label>
                    <input type="text" id="reference" name="reference" value="{{ old('reference') }}" placeholder="{{ __('careers.track_reference_hint') }}" required>
                </div>
            </div>
            <button class="btn btn-primary btn-block">{{ __('careers.track_button') }}</button>
        </form>

        @if ($lookupFailed)
            <div class="alert-error" style="margin-top:20px">
                {{ __('careers.track_not_found') }}
            </div>
        @endif

        @if ($application)
            @php $info = $statusInfo[$application->status] ?? $statusInfo['applied']; @endphp
            <div class="track-result">
                <p class="track-job">{{ $application->job->title ?? __('careers.thanks_track') }}</p>
                <p class="track-meta">{{ __('careers.track_applied', ['date' => $application->created_at->translatedFormat('M j, Y'), 'id' => $application->id]) }}</p>
                <div class="track-status">
                    <span class="{{ $info['cls'] }}">{{ $info['label'] }}</span>
                    <p>{{ $info['desc'] }}</p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
