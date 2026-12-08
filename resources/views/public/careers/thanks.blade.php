@extends('layouts.public')

@section('title', __('careers.thanks_title'))

@section('content')
<div class="thanks-card">
    <div class="thanks-icon">&#10003;</div>
    <h1>{{ __('careers.thanks_title') }}</h1>
    <p>{{ __('careers.thanks_body') }}</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="{{ route('home') }}" class="btn btn-primary">{{ __('careers.thanks_browse') }}</a>
        <a href="{{ route('careers.track') }}" class="btn" style="border:1px solid var(--line);color:var(--ink)">{{ __('careers.thanks_track') }}</a>
    </div>
</div>
@endsection
