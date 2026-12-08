@php($isEdit = isset($project))
@php($teamLeadOptions = $teamLeadOptions ?? collect())
@csrf

@if ($isEdit)
    @method('PUT')
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.title_arabic') }}</label>
        <input
            type="text"
            name="title_ar"
            dir="rtl"
            value="{{ old('title_ar', $project->title_ar ?? '') }}"
            required
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.title_english_optional') }}</label>
        <input
            type="text"
            name="title_en"
            dir="ltr"
            value="{{ old('title_en', $project->title_en ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.department_0e33') }}</label>
        <input
            type="text"
            name="department"
            value="{{ old('department', $project->department ?? '') }}"
            required
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.location_arabic_8c86') }}</label>
        <input
            type="text"
            name="location_ar"
            dir="rtl"
            value="{{ old('location_ar', $project->location_ar ?? '') }}"
            required
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.location_english_optional') }}</label>
        <input
            type="text"
            name="location_en"
            dir="ltr"
            value="{{ old('location_en', $project->location_en ?? '') }}"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
    </div>

    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.status') }}</label>
        <select
            name="status"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
            @foreach (['open' => 'Open', 'closed' => 'Closed'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $project->status ?? 'open') === $value)>
                    {{ \App\Support\EnumLabel::of($value) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.team_lead') }}</label>
        <select
            name="team_lead_id"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >
            <option value="">{{ __('admin.select_team_lead') }}</option>
            @foreach ($teamLeadOptions as $user)
                <option value="{{ $user->id }}" @selected((string) old('team_lead_id', $project->team_lead_id ?? '') === (string) $user->id)>
                    {{ $user->name }} ({{ $user->email }})
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.description_arabic') }}</label>
        <textarea
            name="description_ar"
            dir="rtl"
            rows="4"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >{{ old('description_ar', $project->description_ar ?? '') }}</textarea>
    </div>
    <div class="space-y-3">
        <label class="block text-sm font-medium text-gray-700">{{ __('admin.description_english_optional') }}</label>
        <textarea
            name="description_en"
            dir="ltr"
            rows="4"
            class="w-full rounded border-gray-300 focus:border-slate-500 focus:ring-slate-500"
        >{{ old('description_en', $project->description_en ?? '') }}</textarea>
    </div>
</div>

<div class="flex justify-end gap-3">
    <a href="{{ route('projects.index') }}" class="inline-flex items-center px-4 py-2 rounded border border-gray-300 text-gray-700 hover:bg-gray-50">
        {{ __('admin.cancel') }}
    </a>
    <button type="submit" class="inline-flex items-center px-4 py-2 bg-ark-navy text-white rounded hover:bg-ark-ink">
        {{ $isEdit ? 'Update Project' : 'Create Project' }}
    </button>
</div>
