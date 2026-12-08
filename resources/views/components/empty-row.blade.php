@props(['title', 'hint' => null, 'action' => null, 'actionLabel' => null, 'colspan' => 5])
<tr>
    <td colspan="{{ $colspan }}" class="px-6 py-12 text-center">
        <div class="mx-auto max-w-xs space-y-2">
            <svg class="mx-auto h-9 w-9 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-5.586a1 1 0 00-.707.293l-1.414 1.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-1.414-1.414A1 1 0 006.586 13H4" />
            </svg>
            <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>
            @if ($hint)
                <p class="text-xs text-slate-400">{{ $hint }}</p>
            @endif
            @if ($action && $actionLabel)
                <a href="{{ $action }}" class="inline-flex items-center rounded-md bg-ark-navy px-3 py-1.5 text-xs font-semibold text-white hover:bg-ark-ink">
                    {{ $actionLabel }}
                </a>
            @endif
        </div>
    </td>
</tr>
