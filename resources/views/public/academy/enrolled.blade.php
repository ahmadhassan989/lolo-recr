@extends('layouts.public')

@section('title', __('careers.academy_enrolled_title'))

@section('content')
<div class="thanks-card">
    <div class="thanks-icon">&#10003;</div>
    <h1>{{ __('careers.academy_enrolled_title') }}</h1>
    <p>{{ __('careers.academy_enrolled_message') }}</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="{{ route('academy.index') }}" class="btn btn-primary">{{ __('careers.academy_browse') }}</a>
        <a href="{{ route('home') }}" class="btn" style="border:1px solid var(--line);color:var(--ink)">{{ __('careers.nav_positions') }}</a>
    </div>
</div>
@endsection
