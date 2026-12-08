@props(['status', 'label' => null])
@php
    $map = [
        'applied' => 'bg-blue-100 text-blue-700',
        'screening' => 'bg-violet-100 text-violet-700',
        'interview' => 'bg-amber-100 text-amber-700',
        'offer' => 'bg-teal-100 text-teal-700',
        'hired' => 'bg-green-100 text-green-700',
        'rejected' => 'bg-rose-100 text-rose-700',
        'active' => 'bg-green-100 text-green-700',
        'archived' => 'bg-amber-100 text-amber-700',
        'blacklisted' => 'bg-rose-100 text-rose-700',
        'pending' => 'bg-amber-100 text-amber-700',
        'accepted' => 'bg-green-100 text-green-700',
        'declined' => 'bg-rose-100 text-rose-700',
        'expired' => 'bg-gray-200 text-gray-700',
        'open' => 'bg-green-100 text-green-700',
        'closed' => 'bg-gray-200 text-gray-700',
        'draft' => 'bg-amber-100 text-amber-700',
        'passed' => 'bg-green-100 text-green-700',
        'failed' => 'bg-rose-100 text-rose-700',
        'hr' => 'bg-blue-100 text-blue-700',
        'technical' => 'bg-violet-100 text-violet-700',
        'final' => 'bg-teal-100 text-teal-700',
        'enrolled' => 'bg-blue-100 text-blue-700',
        'in_progress' => 'bg-violet-100 text-violet-700',
        'completed' => 'bg-teal-100 text-teal-700',
        'certified' => 'bg-green-100 text-green-700',
        'dropped' => 'bg-slate-200 text-slate-600',
        'published' => 'bg-green-100 text-green-700',
    ];
    $cls = $map[strtolower((string) $status)] ?? 'bg-slate-100 text-slate-700';
    $key = 'careers.status_'.strtolower((string) $status);
    $text = $label ?? (trans()->has($key) ? __($key) : ucfirst(str_replace('_', ' ', (string) $status)));
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2 py-1 text-xs font-semibold '.$cls]) }}>{{ $text }}</span>
