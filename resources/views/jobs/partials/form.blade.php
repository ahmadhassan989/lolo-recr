@php($job = $job ?? null)

<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.title_arabic') }}</label>
        <input
            type="text"
            name="title_ar"
            dir="rtl"
            value="{{ old('title_ar', $job->title_ar ?? '') }}"
            required
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.title_english_optional') }}</label>
        <input
            type="text"
            name="title_en"
            dir="ltr"
            value="{{ old('title_en', $job->title_en ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.department') }}</label>
        <input
            type="text"
            name="department"
            value="{{ old('department', $job->department ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.project') }}</label>
        <select
            name="project_id"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
            <option value="">{{ __('admin.no_project_linked') }}</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}" @selected(old('project_id', $job->project_id ?? null) == $project->id)>
                    {{ $project->title }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.location_arabic') }}</label>
        <input
            type="text"
            name="location_ar"
            dir="rtl"
            value="{{ old('location_ar', $job->location_ar ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.location_english_optional') }}</label>
        <input
            type="text"
            name="location_en"
            dir="ltr"
            value="{{ old('location_en', $job->location_en ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.description_arabic') }}</label>
        <textarea
            name="description_ar"
            dir="rtl"
            rows="4"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >{{ old('description_ar', $job->description_ar ?? '') }}</textarea>
    </div>
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.description_english_optional') }}</label>
        <textarea
            name="description_en"
            dir="ltr"
            rows="4"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >{{ old('description_en', $job->description_en ?? '') }}</textarea>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.requirements_arabic') }}</label>
        <textarea
            name="requirements_ar"
            dir="rtl"
            rows="4"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >{{ old('requirements_ar', $job->requirements_ar ?? '') }}</textarea>
    </div>
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.requirements_english_optional') }}</label>
        <textarea
            name="requirements_en"
            dir="ltr"
            rows="4"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >{{ old('requirements_en', $job->requirements_en ?? '') }}</textarea>
    </div>
</div>

<div class="space-y-1">
    <label class="block text-sm font-medium text-gray-700">{{ __('admin.skills') }}</label>
    <textarea
        name="skills"
        rows="3"
        class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
    >{{ old('skills', $job->skills ?? '') }}</textarea>
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.employment_type') }}</label>
        <select
            name="employment_type"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
            @foreach ([
                'full_time' => 'Full Time',
                'part_time' => 'Part Time',
                'contract' => 'Contract',
                'internship' => 'Internship',
            ] as $value => $label)
                <option value="{{ $value }}" @selected(old('employment_type', $job->employment_type ?? 'full_time') === $value)>
                    {{ \App\Support\EnumLabel::of($value) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.salary_range') }}</label>
        <input
            type="text"
            name="salary_range"
            value="{{ old('salary_range', $job->salary_range ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.deadline') }}</label>
        <input
            type="date"
            name="deadline"
            value="{{ old('deadline', optional($job->deadline ?? null)->format('Y-m-d')) }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>
    <div class="space-y-1">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.status') }}</label>
        <select
            name="status"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
            @foreach (['open' => 'Open', 'draft' => 'Draft', 'closed' => 'Closed'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $job->status ?? 'open') === $value)>
                    {{ \App\Support\EnumLabel::of($value) }}
                </option>
            @endforeach
        </select>
    </div>
</div>
