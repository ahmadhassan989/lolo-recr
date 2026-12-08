<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">
            {{ __('admin.job_offer_details') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow space-y-4">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-800">{{ $offer->position_title }}</h1>
                    <p class="text-sm text-gray-500">Candidate: {{ $offer->candidate->first_name }} {{ $offer->candidate->last_name }}</p>
                </div>

                <dl class="grid gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.project') }}</dt>
                        <dd class="text-gray-700">{{ $offer->project->title ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.status') }}</dt>
                        <dd>
                            <x-status-badge :status="$offer->status" class="capitalize" />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.salary') }}</dt>
                        <dd class="text-gray-700">
                            {{ $offer->salary ? number_format($offer->salary, 2) : '—' }} {{ $offer->currency }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.start_date') }}</dt>
                        <dd class="text-gray-700">{{ optional($offer->start_date)->translatedFormat('M d, Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.contract_duration') }}</dt>
                        <dd class="text-gray-700">{{ $offer->contract_duration ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.created_by') }}</dt>
                        <dd class="text-gray-700">{{ $offer->creator->name ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="space-y-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.notes') }}</dt>
                    <dd class="whitespace-pre-line text-gray-700">{{ $offer->notes ?: '—' }}</dd>
                </div>

                <div class="flex flex-wrap gap-3 pt-4">
                    <a href="{{ route('job-offers.export', $offer) }}" class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">
                        {{ __('admin.export_pdf') }}
                    </a>
                    @can('offers.manage')
                        <form action="{{ route('job-offers.status', $offer) }}" method="POST" class="inline-flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <select name="status" class="rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500">
                                @foreach (['pending', 'accepted', 'declined', 'expired'] as $status)
                                    <option value="{{ $status }}" @selected($offer->status === $status)>
                                        {{ \App\Support\EnumLabel::of($status) }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="inline-flex items-center rounded bg-slate-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-slate-600">
                                {{ __('admin.update_status') }}
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
