@extends('layouts.public')

@section('title', 'Track Your Application')

@section('content')
@php
    $statusInfo = [
        'applied' => ['label' => 'Received', 'desc' => 'Your application is in — our team will review it soon.', 'cls' => 'badge'],
        'screening' => ['label' => 'Under review', 'desc' => 'Your profile is being screened by our hiring team.', 'cls' => 'badge badge-review'],
        'interview' => ['label' => 'Interview stage', 'desc' => 'You are being considered for interviews — check your email for details.', 'cls' => 'badge badge-warn'],
        'offer' => ['label' => 'Offer stage', 'desc' => 'An offer is being prepared or has been sent — check your email.', 'cls' => 'badge badge-offer'],
        'hired' => ['label' => 'Hired', 'desc' => 'Congratulations — you got the role!', 'cls' => 'badge badge-success'],
        'rejected' => ['label' => 'Not moving forward', 'desc' => 'Unfortunately we are not proceeding with your application this time. Thanks for your interest.', 'cls' => 'badge badge-danger'],
    ];
@endphp

<a href="{{ route('careers.index') }}" class="back-link">&larr; All positions</a>

<div class="apply-layout">
    <div class="form-card">
        <h1>Track your application</h1>
        <p class="form-sub">Enter the email you applied with and the reference from your confirmation email.</p>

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
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="field">
                    <label for="reference">Application reference</label>
                    <input type="text" id="reference" name="reference" value="{{ old('reference') }}" placeholder="e.g. 42" required>
                </div>
            </div>
            <button class="btn btn-primary btn-block">Check status</button>
        </form>

        @if ($lookupFailed)
            <div class="alert-error" style="margin-top:20px">
                We couldn't find an application with those details — double-check the email and reference number from your confirmation email.
            </div>
        @endif

        @if ($application)
            @php $info = $statusInfo[$application->status] ?? $statusInfo['applied']; @endphp
            <div class="track-result">
                <p class="track-job">{{ $application->job->title ?? 'Your application' }}</p>
                <p class="track-meta">Applied {{ $application->created_at->format('M j, Y') }} · Ref #{{ $application->id }}</p>
                <div class="track-status">
                    <span class="{{ $info['cls'] }}">{{ $info['label'] }}</span>
                    <p>{{ $info['desc'] }}</p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
