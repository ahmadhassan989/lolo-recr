@extends('layouts.public')

@section('title', 'Application Received')

@section('content')
<div class="thanks-card">
    <div class="thanks-icon">&#10003;</div>
    <h1>Application received</h1>
    <p>Thanks for applying — our team will review your application and reach out by email if there's a fit. A confirmation is on its way to your inbox.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="{{ route('home') }}" class="btn btn-primary">Browse more positions</a>
        <a href="{{ route('careers.track') }}" class="btn" style="border:1px solid var(--line);color:var(--ink)">Track your application</a>
    </div>
</div>
@endsection
