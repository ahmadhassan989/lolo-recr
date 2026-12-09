<x-dynamic-component :component="$ctx === 'instructor' ? 'instructor-layout' : 'app-layout'">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $course->exists ? __('admin.edit_course') : __('admin.new_course') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route($ctx.'.courses.index') }}" class="text-sm font-semibold text-ark-navy hover:underline">&larr; {{ __('admin.all_courses') }}</a>

            @if ($ctx === 'instructor')
                <div class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">{{ __('admin.draft_publish_notice') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Course details --}}
            <form method="POST" action="{{ $course->exists ? route($ctx.'.courses.update', $course) : route($ctx.'.courses.store') }}" enctype="multipart/form-data" class="rounded-xl bg-white p-6 shadow-ark-sm space-y-4">
                @csrf
                @if ($course->exists)
                    @method('PUT')
                @endif
                <h3 class="font-semibold text-slate-900">{{ __('admin.course_details') }}</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.title_ar_req') }}</label>
                        <input name="title_ar" dir="rtl" value="{{ old('title_ar', $course->title_ar) }}" required class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.title_en_opt') }}</label>
                        <input name="title_en" dir="ltr" value="{{ old('title_en', $course->title_en) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.track_l') }}</label>
                        <select name="track" class="w-full rounded border-slate-300 text-sm">
                            @foreach (['development', 'marketing', 'sales', 'general'] as $v)
                                <option value="{{ $v }}" @selected(old('track', $course->track ?? 'general') === $v)>{{ \App\Support\EnumLabel::of($v) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.level_l') }}</label>
                        <select name="level" class="w-full rounded border-slate-300 text-sm">
                            @foreach (['beginner', 'intermediate', 'advanced'] as $v)
                                <option value="{{ $v }}" @selected(old('level', $course->level ?? 'beginner') === $v)>{{ \App\Support\EnumLabel::of($v) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        @can('academy.manage')
                            <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.status_l') }}</label>
                            <select name="status" class="w-full rounded border-slate-300 text-sm">
                                @foreach (['draft', 'published', 'archived'] as $v)
                                    <option value="{{ $v }}" @selected(old('status', $course->status ?? 'draft') === $v)>{{ \App\Support\EnumLabel::of($v) }}</option>
                                @endforeach
                            </select>
                        @else
                            <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.status_readonly') }}</label>
                            <div class="flex w-full items-center gap-2 rounded border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                                <x-status-badge :status="$course->status ?? 'draft'" />
                                @if ($course->needsReview())
                                    <span class="text-[11px] font-semibold text-amber-600">{{ __('admin.pending_review') }}</span>
                                @endif
                            </div>
                        @endcan
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.duration_weeks_l') }}</label>
                        <input type="number" name="duration_weeks" min="1" max="104" value="{{ old('duration_weeks', $course->duration_weeks ?? 4) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.price_jod') }}</label>
                        <input type="number" name="price" min="0" step="0.01" value="{{ old('price', $course->price ?? 0) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.instructor_l') }}</label>
                        <input name="instructor_name" value="{{ old('instructor_name', $course->instructor_name) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    @can('academy.manage')
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.instructor_account') }}</label>
                            <select name="instructor_id" class="w-full rounded border-slate-300 text-sm">
                                <option value="">{{ __('admin.select_instructor') }}</option>
                                @foreach ($instructors as $instructorUser)
                                    <option value="{{ $instructorUser->id }}" @selected((string) old('instructor_id', $course->instructor_id) === (string) $instructorUser->id)>{{ $instructorUser->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endcan
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.summary_ar_l') }}</label>
                        <input name="summary_ar" dir="rtl" maxlength="300" value="{{ old('summary_ar', $course->summary_ar) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.summary_en_l') }}</label>
                        <input name="summary_en" dir="ltr" maxlength="300" value="{{ old('summary_en', $course->summary_en) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.description_ar_l') }}</label>
                        <textarea name="description_ar" dir="rtl" rows="4" class="w-full rounded border-slate-300 text-sm">{{ old('description_ar', $course->description_ar) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.description_en_l') }}</label>
                        <textarea name="description_en" dir="ltr" rows="4" class="w-full rounded border-slate-300 text-sm">{{ old('description_en', $course->description_en) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.outcomes_ar_l') }}</label>
                        <textarea name="outcomes_ar" dir="rtl" rows="3" class="w-full rounded border-slate-300 text-sm">{{ old('outcomes_ar', $course->outcomes_ar) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.outcomes_en_l') }}</label>
                        <textarea name="outcomes_en" dir="ltr" rows="3" class="w-full rounded border-slate-300 text-sm">{{ old('outcomes_en', $course->outcomes_en) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.skills_gained_l') }}</label>
                        <input name="skills" value="{{ old('skills', $course->skills) }}" class="w-full rounded border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('admin.cover_image') }}</label>
                        <input type="file" name="cover" accept="image/*" class="w-full text-sm">
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <x-primary-button>{{ $course->exists ? __('admin.save_course') : __('admin.create_course') }}</x-primary-button>
                    @can('academy.manage')
                        @if ($course->exists && $course->status === 'draft')
                            <button type="submit" form="publish-course" class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">{{ __('admin.publish_now') }}</button>
                        @endif
                    @endcan
                </div>
            </form>
            @can('academy.manage')
                @if ($course->exists && $course->status === 'draft')
                    <form id="publish-course" method="POST" action="{{ route('admin.courses.publish', $course) }}">@csrf</form>
                @endif
            @endcan

            @if ($course->exists)
                {{-- Lessons --}}
                <div class="rounded-xl bg-white p-6 shadow-ark-sm" x-data="{ showAdd: false }">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-slate-900">{{ __('admin.lessons') }} ({{ $course->lessons->count() }})</h3>
                        <button type="button" @click="showAdd = !showAdd" class="rounded-md bg-ark-navy px-3 py-1.5 text-xs font-semibold text-white shadow-ark-sm">{{ __('admin.add_lesson') }}</button>
                    </div>

                    <div x-show="showAdd" x-cloak class="mt-4 rounded-lg border border-ark-divider bg-ark-bg/50 p-4" x-transition>
                        <form method="POST" action="{{ route($ctx.'.courses.lessons.store', $course) }}" class="grid gap-3 sm:grid-cols-2">
                            @csrf
                            <input name="title_ar" dir="rtl" placeholder="عنوان الدرس (عربي) *" required class="rounded border-slate-300 text-sm">
                            <input name="title_en" dir="ltr" placeholder="Lesson title (English — optional)" class="rounded border-slate-300 text-sm">
                            <select name="type" class="rounded border-slate-300 text-sm">
                                <option value="video">Video</option><option value="text">Text</option><option value="file">File/material</option>
                            </select>
                            <input type="number" name="duration_minutes" placeholder="Minutes" min="1" value="10" class="rounded border-slate-300 text-sm">
                            <input name="video_url" placeholder="Video URL (YouTube/Vimeo)" class="rounded border-slate-300 text-sm sm:col-span-2">
                            <textarea name="content_ar" dir="rtl" rows="2" placeholder="المحتوى النصي (عربي)" class="rounded border-slate-300 text-sm"></textarea>
                            <textarea name="content_en" dir="ltr" rows="2" placeholder="Text content (English — optional)" class="rounded border-slate-300 text-sm"></textarea>
                            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="is_preview" value="1" class="rounded text-ark-navy"> {{ __('admin.free_preview') }}</label>
                            <div class="sm:col-span-2"><x-primary-button>{{ __('admin.add_lesson') }}</x-primary-button></div>
                        </form>
                    </div>

                    <ul class="mt-4 divide-y divide-slate-100">
                        @forelse ($course->lessons as $lesson)
                            <li class="py-3" x-data="{ edit: false }">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-7 w-7 items-center justify-center rounded bg-ark-soft text-xs font-bold text-ark-navy">{{ $lesson->position }}</span>
                                        <div>
                                            <p class="font-medium text-slate-800">{{ $lesson->title }}</p>
                                            <p class="text-xs text-slate-400">{{ \App\Support\EnumLabel::of($lesson->type) }} · {{ $lesson->duration_minutes }}{{ __('admin.min_l') }} @if($lesson->is_preview) · {{ __('admin.preview_l') }} @endif</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="edit = !edit" class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.edit') }}</button>
                                        <form method="POST" action="{{ route($ctx.'.courses.lessons.destroy', [$course, $lesson]) }}" onsubmit="return confirm('{{ __('admin.confirm_delete_lesson') }}')">
                                            @csrf @method('DELETE')
                                            <button class="text-xs font-semibold text-rose-600 hover:underline">{{ __('admin.delete') }}</button>
                                        </form>
                                    </div>
                                </div>
                                <form x-show="edit" x-cloak method="POST" action="{{ route($ctx.'.courses.lessons.update', [$course, $lesson]) }}" class="mt-3 grid gap-3 rounded-lg border border-slate-100 bg-slate-50 p-4 sm:grid-cols-2">
                                    @csrf @method('PUT')
                                    <input name="title_ar" dir="rtl" value="{{ $lesson->title_ar }}" required class="rounded border-slate-300 text-sm">
                                    <input name="title_en" dir="ltr" value="{{ $lesson->title_en }}" placeholder="English title" class="rounded border-slate-300 text-sm">
                                    <select name="type" class="rounded border-slate-300 text-sm">
                                        @foreach (['video', 'text', 'file'] as $t)
                                            <option value="{{ $t }}" @selected($lesson->type === $t)>{{ \App\Support\EnumLabel::of($t) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex gap-2">
                                        <input type="number" name="duration_minutes" value="{{ $lesson->duration_minutes }}" min="1" class="w-full rounded border-slate-300 text-sm" placeholder="Min">
                                        <input type="number" name="position" value="{{ $lesson->position }}" min="0" class="w-full rounded border-slate-300 text-sm" placeholder="Pos">
                                    </div>
                                    <input name="video_url" value="{{ $lesson->video_url }}" placeholder="Video URL" class="rounded border-slate-300 text-sm sm:col-span-2">
                                    <textarea name="content_ar" dir="rtl" rows="2" class="rounded border-slate-300 text-sm">{{ $lesson->content_ar }}</textarea>
                                    <textarea name="content_en" dir="ltr" rows="2" class="rounded border-slate-300 text-sm">{{ $lesson->content_en }}</textarea>
                                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="is_preview" value="1" @checked($lesson->is_preview) class="rounded text-ark-navy"> {{ __('admin.free_preview_short') }}</label>
                                    <div class="sm:col-span-2"><x-primary-button>{{ __('admin.save_lesson') }}</x-primary-button></div>
                                </form>
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-slate-400">{{ __('admin.no_lessons') }}</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Quizzes --}}
                <div class="rounded-xl bg-white p-6 shadow-ark-sm">
                    <h3 class="font-semibold text-slate-900">{{ __('admin.assessments') }} ({{ $course->quizzes->count() }})</h3>

                    @foreach ($course->quizzes as $quiz)
                        <div class="mt-4 rounded-lg border border-slate-100 p-4" x-data="{ edit: false }">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $quiz->title }}</p>
                                    <p class="text-xs text-slate-400">{{ $quiz->questions->count() }} {{ __('admin.questions_l') }} · {{ __('admin.pass_label') }} {{ $quiz->pass_score }}%</p>
                                </div>
                                <form method="POST" action="{{ route($ctx.'.courses.quizzes.destroy', [$course, $quiz]) }}" onsubmit="return confirm('{{ __('admin.confirm_delete_quiz') }}')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">{{ __('admin.delete') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach

                    <div class="mt-5 rounded-lg border border-ark-divider bg-ark-bg/40 p-4"
                         x-data="{ qs: [{question_ar:'',question_en:'',options_ar:['','','',''],options_en:['','','',''],correct_option:0}] }">
                        <h4 class="text-sm font-semibold text-slate-800">{{ __('admin.new_quiz') }}</h4>
                        <form method="POST" action="{{ route($ctx.'.courses.quizzes.store', $course) }}" class="mt-3 space-y-4">
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-3">
                                <input name="title_ar" dir="rtl" placeholder="عنوان الاختبار (عربي) *" required class="rounded border-slate-300 text-sm">
                                <input name="title_en" dir="ltr" placeholder="Quiz title (English — optional)" class="rounded border-slate-300 text-sm">
                                <input type="number" name="pass_score" min="1" max="100" value="70" placeholder="Pass %" class="rounded border-slate-300 text-sm">
                            </div>

                            <template x-for="(q, qi) in qs" :key="qi">
                                <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-400" x-text="'{{ __('admin.question_l') }} ' + (qi + 1)"></span>
                                        <button type="button" x-show="qs.length > 1" @click="qs.splice(qi, 1)" class="text-xs text-rose-500">{{ __('admin.remove_l') }}</button>
                                    </div>
                                    <input :name="'questions[' + qi + '][question_ar]'" x-model="q.question_ar" dir="rtl" placeholder="نص السؤال (عربي) *" required class="w-full rounded border-slate-300 text-sm">
                                    <input :name="'questions[' + qi + '][question_en]'" x-model="q.question_en" dir="ltr" placeholder="Question text (English — optional)" class="w-full rounded border-slate-300 text-sm">
                                    <template x-for="(o, oi) in q.options_ar" :key="oi">
                                        <div class="grid gap-2 sm:grid-cols-[auto_1fr_1fr] sm:items-center">
                                            <input type="radio" :name="'questions[' + qi + '][correct_option]'" :value="oi" x-model="q.correct_option" class="text-ark-navy">
                                            <input :name="'questions[' + qi + '][options_ar][' + oi + ']'" x-model="q.options_ar[oi]" dir="rtl" :placeholder="'خيار ' + (oi + 1) + ' (عربي)'" required class="w-full rounded border-slate-300 text-sm">
                                            <input :name="'questions[' + qi + '][options_en][' + oi + ']'" x-model="q.options_en[oi]" dir="ltr" :placeholder="'Option ' + (oi + 1) + ' (EN — optional)'" class="w-full rounded border-slate-300 text-sm">
                                        </div>
                                    </template>
                                    <p class="text-xs text-slate-400">{{ __('admin.correct_hint') }}</p>
                                </div>
                            </template>

                            <div class="flex gap-3">
                                <button type="button" @click="qs.push({question_ar:'',question_en:'',options_ar:['','','',''],options_en:['','','',''],correct_option:0})" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">{{ __('admin.add_question') }}</button>
                                <x-primary-button>{{ __('admin.save_quiz') }}</x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Cohorts --}}
                <div class="rounded-xl bg-white p-6 shadow-ark-sm" x-data="{ showAdd: false }">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-slate-900">{{ __('admin.cohorts') }} ({{ $course->cohorts->count() }})</h3>
                        <button type="button" @click="showAdd = !showAdd" class="rounded-md bg-ark-navy px-3 py-1.5 text-xs font-semibold text-white shadow-ark-sm">{{ __('admin.new_cohort') }}</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">{{ __('admin.cohorts_hint') }}</p>

                    <div x-show="showAdd" x-cloak class="mt-4 rounded-lg border border-ark-divider bg-ark-bg/50 p-4" x-transition>
                        <form method="POST" action="{{ route($ctx.'.courses.cohorts.store', $course) }}" class="grid gap-3 sm:grid-cols-2">
                            @csrf
                            <input name="name_ar" dir="rtl" placeholder="مثال: دفعة كانون الثاني 2026 *" required class="rounded border-slate-300 text-sm">
                            <input name="name_en" dir="ltr" placeholder="e.g. January 2026 intake (English — optional)" class="rounded border-slate-300 text-sm">
                            <div><label class="block text-xs text-slate-500">{{ __('admin.starts_l') }}</label><input type="date" name="starts_at" class="mt-1 w-full rounded border-slate-300 text-sm"></div>
                            <div><label class="block text-xs text-slate-500">{{ __('admin.ends_l') }}</label><input type="date" name="ends_at" class="mt-1 w-full rounded border-slate-300 text-sm"></div>
                            <input type="number" name="capacity" placeholder="{{ __('admin.seats_unlimited_ph') }}" min="1" class="rounded border-slate-300 text-sm">
                            <div class="flex items-end"><x-primary-button>{{ __('admin.add_cohort') }}</x-primary-button></div>
                        </form>
                    </div>

                    <ul class="mt-4 divide-y divide-slate-100">
                        @forelse ($course->cohorts as $cohort)
                            <li class="flex items-center justify-between gap-3 py-3" x-data="{ edit: false }">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $cohort->name }}</p>
                                    <p class="text-xs text-slate-400">
                                        @if($cohort->starts_at) {{ $cohort->starts_at->translatedFormat('d M Y') }} @else — @endif ← @if($cohort->ends_at) {{ $cohort->ends_at->translatedFormat('d M Y') }} @else {{ __('admin.open_l') }} @endif
                                        · {{ $cohort->seatsTaken() }} {{ __('admin.enrolled_l') }}
                                        @if($cohort->capacity) · {{ $cohort->seatsLeft() }}/{{ $cohort->capacity }} {{ __('admin.seats_left') }} @endif
                                        @if(! $cohort->isOpen()) · <span class="font-semibold text-rose-500">{{ __('admin.closed_l') }}</span> @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="edit = !edit" class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.edit') }}</button>
                                    <form method="POST" action="{{ route($ctx.'.courses.cohorts.destroy', [$course, $cohort]) }}" onsubmit="return confirm('{{ __('admin.confirm_delete_cohort') }}')">
                                        @csrf @method('DELETE')
                                        <button class="text-xs font-semibold text-rose-600 hover:underline">{{ __('admin.delete') }}</button>
                                    </form>
                                </div>
                                <form x-show="edit" x-cloak method="POST" action="{{ route($ctx.'.courses.cohorts.update', [$course, $cohort]) }}" class="mt-3 grid w-full gap-3 rounded-lg border border-slate-100 bg-slate-50 p-4 sm:grid-cols-2">
                                    @csrf @method('PUT')
                                    <input name="name_ar" dir="rtl" value="{{ $cohort->name_ar }}" required class="rounded border-slate-300 text-sm">
                                    <input name="name_en" dir="ltr" value="{{ $cohort->name_en }}" placeholder="English name" class="rounded border-slate-300 text-sm">
                                    <div><label class="block text-xs text-slate-500">{{ __('admin.starts_l') }}</label><input type="date" name="starts_at" value="{{ $cohort->starts_at?->format('Y-m-d') }}" class="mt-1 w-full rounded border-slate-300 text-sm"></div>
                                    <div><label class="block text-xs text-slate-500">{{ __('admin.ends_l') }}</label><input type="date" name="ends_at" value="{{ $cohort->ends_at?->format('Y-m-d') }}" class="mt-1 w-full rounded border-slate-300 text-sm"></div>
                                    <input type="number" name="capacity" value="{{ $cohort->capacity }}" placeholder="{{ __('admin.seats_ph') }}" min="1" class="rounded border-slate-300 text-sm">
                                    <div class="flex items-end"><x-primary-button>{{ __('admin.save_cohort') }}</x-primary-button></div>
                                </form>
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-slate-400">{{ __('admin.no_cohorts') }}</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Live sessions --}}
                <div class="rounded-xl bg-white p-6 shadow-ark-sm" x-data="{ showAdd: false }">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-slate-900">{{ __('admin.live_sessions') }} ({{ $course->sessions->count() }})</h3>
                        <button type="button" @click="showAdd = !showAdd" class="rounded-md bg-ark-navy px-3 py-1.5 text-xs font-semibold text-white shadow-ark-sm">{{ __('admin.schedule_session') }}</button>
                    </div>

                    <div x-show="showAdd" x-cloak class="mt-4 rounded-lg border border-ark-divider bg-ark-bg/50 p-4" x-transition>
                        <form method="POST" action="{{ route($ctx.'.courses.sessions.store', $course) }}" class="grid gap-3 sm:grid-cols-2">
                            @csrf
                            <input name="title_ar" dir="rtl" placeholder="عنوان الجلسة (عربي) *" required class="rounded border-slate-300 text-sm">
                            <input name="title_en" dir="ltr" placeholder="Session title (English — optional)" class="rounded border-slate-300 text-sm">
                            <input type="datetime-local" name="session_at" required class="rounded border-slate-300 text-sm">
                            <input type="number" name="duration_minutes" placeholder="Minutes" min="15" value="60" class="rounded border-slate-300 text-sm">
                            <input name="instructor" placeholder="{{ __('admin.instructor_l') }}" class="rounded border-slate-300 text-sm">
                            <input name="location_ar" dir="rtl" placeholder="المكان (عربي — اتركه فارغاً لأونلاين)" class="rounded border-slate-300 text-sm">
                            <input name="location_en" dir="ltr" placeholder="Location (English — optional)" class="rounded border-slate-300 text-sm">
                            <input name="meeting_url" placeholder="Meeting URL (Zoom/Meet)" class="rounded border-slate-300 text-sm sm:col-span-2">
                            <div class="sm:col-span-2"><x-primary-button>{{ __('admin.schedule') }}</x-primary-button></div>
                        </form>
                    </div>

                    <ul class="mt-4 divide-y divide-slate-100">
                        @forelse ($course->sessions as $session)
                            <li class="flex items-center justify-between gap-3 py-3" x-data="{ edit: false }">
                                <div>
                                    <p class="font-medium text-slate-800">{{ $session->title }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $session->session_at->translatedFormat('d M Y · H:i') }} · {{ $session->duration_minutes }}{{ __('admin.min_l') }}
                                        @if($session->location) · {{ $session->location }} @endif
                                        @if($session->meeting_url) · <a href="{{ $session->meeting_url }}" class="text-ark-navy" target="_blank">{{ __('admin.link_l') }}</a> @endif
                                        @if($session->instructor) · {{ $session->instructor }} @endif
                                        · <a href="{{ route($ctx.'.courses.sessions.roster', [$course, $session]) }}" class="text-ark-navy font-semibold hover:underline">{{ $session->attendance->where('attended', true)->count() }}/{{ $session->attendance->count() }} {{ __('admin.attended_roster') }}</a>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="edit = !edit" class="text-xs font-semibold text-ark-navy hover:underline">{{ __('admin.edit') }}</button>
                                    <form method="POST" action="{{ route($ctx.'.courses.sessions.destroy', [$course, $session]) }}" onsubmit="return confirm('{{ __('admin.confirm_delete_session') }}')">
                                        @csrf @method('DELETE')
                                        <button class="text-xs font-semibold text-rose-600 hover:underline">{{ __('admin.delete') }}</button>
                                    </form>
                                </div>
                                <form x-show="edit" x-cloak method="POST" action="{{ route($ctx.'.courses.sessions.update', [$course, $session]) }}" class="mt-3 grid w-full gap-3 rounded-lg border border-slate-100 bg-slate-50 p-4 sm:grid-cols-2">
                                    @csrf @method('PUT')
                                    <input name="title_ar" dir="rtl" value="{{ $session->title_ar }}" required class="rounded border-slate-300 text-sm">
                                    <input name="title_en" dir="ltr" value="{{ $session->title_en }}" placeholder="English title" class="rounded border-slate-300 text-sm">
                                    <input type="datetime-local" name="session_at" value="{{ $session->session_at->format('Y-m-d\TH:i') }}" required class="rounded border-slate-300 text-sm">
                                    <input type="number" name="duration_minutes" value="{{ $session->duration_minutes }}" min="15" class="rounded border-slate-300 text-sm">
                                    <input name="instructor" value="{{ $session->instructor }}" placeholder="{{ __('admin.instructor_l') }}" class="rounded border-slate-300 text-sm">
                                    <input name="location_ar" dir="rtl" value="{{ $session->location_ar }}" placeholder="المكان (عربي)" class="rounded border-slate-300 text-sm">
                                    <input name="location_en" dir="ltr" value="{{ $session->location_en }}" placeholder="Location (English)" class="rounded border-slate-300 text-sm">
                                    <input name="meeting_url" value="{{ $session->meeting_url }}" placeholder="Meeting URL" class="rounded border-slate-300 text-sm sm:col-span-2">
                                    <div class="sm:col-span-2"><x-primary-button>{{ __('admin.save_session') }}</x-primary-button></div>
                                </form>
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-slate-400">{{ __('admin.no_sessions') }}</li>
                        @endforelse
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-dynamic-component>
