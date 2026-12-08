@can('candidates.manage')
    <form action="{{ route('candidates.rate', $candidate) }}" method="POST" class="rounded-xl bg-white p-6 shadow space-y-4">
        @csrf
        <div class="flex items-center gap-3">
            <label for="candidate-rating" class="text-sm font-semibold text-slate-800">{{ __('admin.rating') }}</label>
            <select
                id="candidate-rating"
                name="rating"
                class="rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
            >
                @for ($i = 0; $i <= 5; $i++)
                    <option value="{{ $i }}" @selected($candidate->rating === $i)>{{ $i }} ★</option>
                @endfor
            </select>
            <button type="submit" class="inline-flex items-center rounded bg-ark-navy px-3 py-1.5 text-sm font-semibold text-white hover:bg-ark-ink">
                {{ __('admin.save') }}
            </button>
        </div>
        <p class="text-xs text-gray-500">
            {{ __('admin.ratings_help_recruiters_quickly_gauge_candidate_suitability_updating_the_rating_will_leave_a_note_in_the_activity_log') }}
        </p>
    </form>
@else
    <div class="rounded-xl bg-white p-6 shadow">
        <h3 class="text-sm font-semibold text-slate-800 mb-2">{{ __('admin.rating') }}</h3>
        <p class="text-lg font-semibold text-slate-900">
            {{ $candidate->rating ?? '—' }} <span class="text-base text-amber-500">★</span>
        </p>
    </div>
@endcan
