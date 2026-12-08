<div class="flex flex-wrap gap-3 rounded-xl bg-white p-4 shadow">
    <a href="{{ route('admin.reports.candidates') }}"
       class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">
        {{ __('admin.candidates_by_month_849a') }}
    </a>
    <a href="{{ route('admin.reports.skills') }}"
       class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">
        {{ __('admin.top_skills_fcbd') }}
    </a>
    <a href="{{ route('admin.reports.interviews') }}"
       class="inline-flex items-center rounded bg-ark-navy px-4 py-2 text-sm font-semibold text-white hover:bg-ark-ink">
        {{ __('admin.interview_results') }}
    </a>
    <a href="{{ route('admin.reports.recruiters') }}"
       class="inline-flex items-center rounded bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-200">
        {{ __('admin.recruiter_performance_1390') }}
    </a>
</div>
