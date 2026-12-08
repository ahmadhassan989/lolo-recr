<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('admin.pipeline') }}</h2>
            <a href="{{ route('applications.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">{{ __('admin.list_view') }}</a>
        </div>
    </x-slot>

    @php
        $columnStyles = [
            'applied' => ['bar' => 'bg-slate-400', 'count' => 'bg-slate-100 text-slate-600'],
            'screening' => ['bar' => 'bg-sky-500', 'count' => 'bg-sky-100 text-sky-700'],
            'interview' => ['bar' => 'bg-violet-500', 'count' => 'bg-violet-100 text-violet-700'],
            'offer' => ['bar' => 'bg-amber-500', 'count' => 'bg-amber-100 text-amber-700'],
            'hired' => ['bar' => 'bg-emerald-500', 'count' => 'bg-emerald-100 text-emerald-700'],
            'rejected' => ['bar' => 'bg-rose-500', 'count' => 'bg-rose-100 text-rose-700'],
        ];
    @endphp

    <div class="py-6">
        <div class="max-w-[1600px] mx-auto space-y-5 sm:px-6 lg:px-8">
            <form method="GET" class="flex items-center gap-3">
                <select name="project_id" class="rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:ring-slate-500" onchange="this.form.submit()">
                    <option value="">{{ __('admin.all_projects') }}</option>
                    @foreach ($projectOptions as $projectOption)
                        <option value="{{ $projectOption->id }}" @selected(($filters['project_id'] ?? '') == $projectOption->id)>{{ $projectOption->title }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-500">{{ __('admin.drag_cards_between_columns_to_move_candidates_through_the_pipeline') }}</p>
            </form>

            <div id="board-error" class="hidden rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800"></div>

            <div class="flex gap-4 overflow-x-auto pb-4" id="pipeline-board">
                @foreach ($statuses as $status)
                    <section class="kanban-column flex w-72 shrink-0 flex-col rounded-xl bg-slate-50 border border-slate-200" data-status="{{ $status }}">
                        <header class="flex items-center justify-between px-4 py-3 border-b border-slate-200 bg-white rounded-t-xl">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full {{ $columnStyles[$status]['bar'] }}"></span>
                                <h3 class="text-sm font-bold text-slate-800">{{ \App\Support\EnumLabel::of($status) }}</h3>
                            </div>
                            <span class="kanban-count rounded-full px-2.5 py-0.5 text-xs font-bold {{ $columnStyles[$status]['count'] }}">{{ $columns[$status]->count() }}</span>
                        </header>
                        <div class="kanban-cards flex-1 space-y-3 p-3 min-h-[120px]" data-status="{{ $status }}">
                            @forelse ($columns[$status] as $application)
                                <article class="kanban-card cursor-grab rounded-lg border border-slate-200 bg-white p-3 shadow-sm hover:shadow-md transition" draggable="true" data-id="{{ $application->id }}">
                                    <a href="{{ route('applications.show', $application) }}" class="block text-sm font-bold text-slate-800 hover:text-slate-600" draggable="false">
                                        {{ $application->candidate->first_name }} {{ $application->candidate->last_name }}
                                    </a>
                                    <p class="mt-1 text-xs font-semibold text-slate-600">{{ $application->job?->title ?? 'General application' }}</p>
                                    <div class="mt-2 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                                        <span class="min-w-0 truncate">{{ $application->project->title }}</span>
                                        <span class="shrink-0 whitespace-nowrap">{{ $application->created_at->diffForHumans(null, true) }}</span>
                                    </div>
                                </article>
                            @empty
                                <p class="kanban-empty px-2 py-6 text-center text-xs text-slate-400">{{ __('admin.no_applications') }}</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>

    <script>
        (() => {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const errorBox = document.getElementById('board-error');
            let dragged = null;

            const showError = (message) => {
                errorBox.textContent = message;
                errorBox.classList.remove('hidden');
            };

            const refreshCounts = () => {
                document.querySelectorAll('.kanban-column').forEach((column) => {
                    const cards = column.querySelector('.kanban-cards');
                    const count = cards.querySelectorAll('.kanban-card').length;
                    column.querySelector('.kanban-count').textContent = count;
                    let empty = cards.querySelector('.kanban-empty');
                    if (count === 0 && !empty) {
                        empty = document.createElement('p');
                        empty.className = 'kanban-empty px-2 py-6 text-center text-xs text-slate-400';
                        empty.textContent = 'No applications';
                        cards.appendChild(empty);
                    } else if (count > 0 && empty) {
                        empty.remove();
                    }
                });
            };

            document.querySelectorAll('.kanban-card').forEach((card) => {
                card.addEventListener('dragstart', (event) => {
                    dragged = card;
                    card.classList.add('opacity-50');
                    event.dataTransfer.effectAllowed = 'move';
                });
                card.addEventListener('dragend', () => {
                    card.classList.remove('opacity-50');
                    document.querySelectorAll('.kanban-cards').forEach((c) => c.classList.remove('ring-2', 'ring-sky-300', 'bg-sky-50/50'));
                    dragged = null;
                });
            });

            document.querySelectorAll('.kanban-cards').forEach((zone) => {
                zone.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'move';
                    zone.classList.add('ring-2', 'ring-sky-300', 'bg-sky-50/50');
                });
                zone.addEventListener('dragleave', () => zone.classList.remove('ring-2', 'ring-sky-300', 'bg-sky-50/50'));
                zone.addEventListener('drop', async (event) => {
                    event.preventDefault();
                    zone.classList.remove('ring-2', 'ring-sky-300', 'bg-sky-50/50');
                    if (!dragged || dragged.closest('.kanban-cards') === zone) {
                        return;
                    }

                    const origin = dragged.closest('.kanban-cards');
                    const status = zone.dataset.status;
                    zone.appendChild(dragged);
                    refreshCounts();
                    errorBox.classList.add('hidden');

                    try {
                        const response = await fetch(`/applications/${dragged.dataset.id}/status`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({ status }),
                        });

                        if (!response.ok) {
                            throw new Error(`Server responded ${response.status}`);
                        }
                    } catch (error) {
                        origin.appendChild(dragged);
                        refreshCounts();
                        showError('Could not update the status. The card was moved back — please try again.');
                    }
                });
            });
        })();
    </script>
</x-app-layout>
