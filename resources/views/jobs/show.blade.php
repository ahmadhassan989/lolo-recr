<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">
            {{ $job->title }}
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
                <dl class="grid gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.department') }}</dt>
                        <dd class="text-gray-700">{{ $job->department ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.project') }}</dt>
                        <dd class="text-gray-700">{{ $job->project->title ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.location') }}</dt>
                        <dd class="text-gray-700">{{ $job->location ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.employment_type') }}</dt>
                        <dd class="text-gray-700">{{ \App\Support\EnumLabel::of($job->employment_type) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.salary_range') }}</dt>
                        <dd class="text-gray-700">{{ $job->salary_range ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.deadline') }}</dt>
                        <dd class="text-gray-700">{{ optional($job->deadline)->translatedFormat('M d, Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.status') }}</dt>
                        <dd class="text-gray-700 capitalize">{{ $job->status }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.created_by') }}</dt>
                        <dd class="text-gray-700">{{ $job->creator->name ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="space-y-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.description') }}</dt>
                    <dd class="whitespace-pre-line text-gray-700">{{ $job->description ?: '—' }}</dd>
                </div>

                <div class="space-y-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.requirements') }}</dt>
                    <dd class="whitespace-pre-line text-gray-700">{{ $job->requirements ?: '—' }}</dd>
                </div>

                <div class="space-y-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">{{ __('admin.skills') }}</dt>
                    <dd class="whitespace-pre-line text-gray-700">{{ $job->skills ?: '—' }}</dd>
                </div>

                @can('jobs.manage')
                    <div class="flex gap-3 pt-4">
                        <a href="{{ route('jobs.edit', $job) }}" class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">
                            {{ __('admin.edit_job') }}
                        </a>
                        <form action="{{ route('jobs.destroy', $job) }}" method="POST" onsubmit="return confirm('Delete this job post?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center rounded border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                                {{ __('admin.delete') }}
                            </button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
