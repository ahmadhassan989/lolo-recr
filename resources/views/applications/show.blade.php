<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('admin.application_detail') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between">
                <p class="text-sm text-gray-600">
                    {{ __('admin.review_the_full_context_for_this_application') }}
                </p>
                <a href="{{ route('applications.index') }}" class="text-sm font-semibold text-slate-700 hover:text-slate-900">
                    {{ __('admin.back_to_list') }}
                </a>
            </div>

            @if (session('status'))
                <div class="rounded-md bg-green-100 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-100 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <div class="rounded-xl bg-white p-6 shadow space-y-4">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-800">{{ __('admin.candidate') }}</h2>
                            <p class="text-gray-700">
                                <a href="{{ route('candidates.show', $application->candidate) }}" class="hover:underline">
                                    {{ $application->candidate->first_name }} {{ $application->candidate->last_name }}
                                </a>
                            </p>
                            <p class="text-sm text-gray-500">{{ $application->candidate->email }}</p>
                        </div>

                        <div>
                            <h2 class="text-lg font-semibold text-slate-800">{{ __('admin.project') }}</h2>
                            <p class="text-gray-700">
                                @can('projects.view')
                                    <a href="{{ route('projects.show', $application->project) }}" class="hover:underline">
                                        {{ $application->project->title }}
                                    </a>
                                @else
                                    {{ $application->project->title }}
                                @endcan
                            </p>
                            <p class="text-sm text-gray-500">{{ $application->project->department }} • {{ $application->project->location }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-6 shadow space-y-3">
                        <h2 class="text-lg font-semibold text-slate-800">{{ __('admin.notes') }}</h2>
                        <p class="whitespace-pre-line text-gray-600">
                            {{ $application->notes ?: 'No notes yet.' }}
                        </p>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-xl bg-white p-6 shadow space-y-3">
                        <h2 class="text-lg font-semibold text-slate-800">{{ __('admin.status') }}</h2>
                        <x-status-badge :status="$application->status" class="px-3" />
                        <p class="text-sm text-gray-500">
                            Last updated {{ $application->updated_at->diffForHumans() }}
                        </p>
                        @if ($application->updatedBy)
                            <p class="text-sm text-gray-500">
                                Updated by {{ $application->updatedBy->name }}
                            </p>
                        @endif
                    </div>

                    @can('applications.update')
                        <div class="rounded-xl bg-white p-6 shadow">
                            <form action="{{ route('applications.updateStatus', $application) }}" method="POST" class="space-y-4">
                                @csrf
                                @method('PATCH')

                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-gray-700">{{ __('admin.update_status') }}</label>
                                    <select name="status" class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500">
                                        @foreach (['applied', 'screening', 'interview', 'offer', 'hired', 'rejected'] as $status)
                                            <option value="{{ $status }}" @selected(old('status', $application->status) === $status)>
                                                {{ \App\Support\EnumLabel::of($status) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-gray-700">{{ __('admin.notes') }}</label>
                                    <textarea
                                        name="notes"
                                        rows="4"
                                        class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
                                    >{{ old('notes', $application->notes) }}</textarea>
                                </div>

                                <button type="submit"
                                        class="inline-flex items-center rounded-md bg-ark-navy px-4 py-2 text-sm font-semibold text-white shadow hover:bg-ark-ink focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                                    {{ __('admin.save_changes') }}
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
