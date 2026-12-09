<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $courses = Course::query()
            ->when(! $request->user()->can('academy.manage'), fn ($q) => $q->where('instructor_id', $request->user()->id))
            ->withCount(['lessons', 'enrollments'])
            ->when($request->filled('track'), fn ($q) => $q->where('track', $request->track))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('review'), fn ($q) => $q->where('status', 'draft')->whereNotNull('submitted_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingCount = Course::query()
            ->when(! $request->user()->can('academy.manage'), fn ($q) => $q->where('instructor_id', $request->user()->id))
            ->where('status', 'draft')->whereNotNull('submitted_at')
            ->count();

        return view('admin.academy.courses.index', $this->ctx() + [
            'courses' => $courses,
            'pendingCount' => $pendingCount,
            'filters' => $request->only('track', 'status'),
            'reviewing' => $request->boolean('review'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.academy.courses.form', $this->ctx() + [
            'course' => new Course,
            'instructors' => $this->instructors($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if (! $request->user()->can('academy.manage')) {
            $data['instructor_id'] = $request->user()->id;
            $data['status'] = 'draft';
            $data['submitted_at'] = now();
            $data['instructor_name'] = $data['instructor_name'] ?? $request->user()->name;
        }

        $course = Course::create($data + ['created_by' => Auth::id()]);
        if ($request->hasFile('cover')) {
            $course->update(['cover_path' => $request->file('cover')->store('course-covers', 'public')]);
        }
        $this->notifyAdminsOfReview($course, $request->user());

        return redirect()->route($this->ctxName().'.courses.edit', $course)->with('success', 'Course created — now add lessons.');
    }

    public function edit(Course $course): View
    {
        $this->authorizeCourse($course);
        $course->load(['lessons', 'quizzes.questions', 'sessions.attendance', 'cohorts']);

        return view('admin.academy.courses.form', $this->ctx() + compact('course') + [
            'instructors' => $this->instructors(request()),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($course);
        $data = $this->validated($request, $course);
        if (! $request->user()->can('academy.manage')) {
            unset($data['status']);
            $data['instructor_id'] = $request->user()->id;
            $data['submitted_at'] = now();
        }

        $course->update($data);
        if ($request->hasFile('cover')) {
            $course->update(['cover_path' => $request->file('cover')->store('course-covers', 'public')]);
        }
        $this->notifyAdminsOfReview($course, $request->user());

        return back()->with('success', 'Course updated.');
    }

    public function publish(Course $course): RedirectResponse
    {
        $course->update(['status' => 'published', 'submitted_at' => null]);

        if ($course->instructor) {
            try {
                $course->instructor->notify(new \App\Notifications\CoursePublished($course));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Course published.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorizeCourse($course);
        $course->delete();

        return redirect()->route($this->ctxName().'.courses.index')->with('success', 'Course deleted.');
    }

    // ---- Lessons ----

    public function storeLesson(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($course);
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:video,text,file'],
            'content_ar' => ['nullable', 'string'],
            'content_en' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_preview' => ['nullable', 'boolean'],
        ]);

        $data['position'] = $data['position'] ?? ($course->lessons()->max('position') ?? 0) + 1;
        $data['is_preview'] = $request->boolean('is_preview');
        $course->lessons()->create($data);

        return back()->with('success', 'Lesson added.');
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($lesson->course_id !== $course->id, 404);

        $lesson->update($request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:video,text,file'],
            'content_ar' => ['nullable', 'string'],
            'content_en' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_preview' => ['nullable', 'boolean'],
        ]) + ['is_preview' => $request->boolean('is_preview')]);

        return back()->with('success', 'Lesson updated.');
    }

    public function destroyLesson(Course $course, Lesson $lesson): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($lesson->course_id !== $course->id, 404);
        $lesson->delete();

        return back()->with('success', 'Lesson removed.');
    }

    // ---- Quizzes ----

    public function storeQuiz(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($course);
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'pass_score' => ['required', 'integer', 'min:1', 'max:100'],
            'lesson_id' => ['nullable', 'exists:lessons,id'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_ar' => ['required', 'string'],
            'questions.*.question_en' => ['nullable', 'string'],
            'questions.*.options_ar' => ['required', 'array', 'min:2'],
            'questions.*.options_ar.*' => ['required', 'string'],
            'questions.*.options_en' => ['nullable', 'array'],
            'questions.*.options_en.*' => ['nullable', 'string'],
            'questions.*.correct_option' => ['required', 'integer', 'min:0'],
        ]);

        $quiz = $course->quizzes()->create([
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'] ?? null,
            'pass_score' => $data['pass_score'],
            'lesson_id' => $data['lesson_id'] ?? null,
        ]);

        $this->syncQuestions($quiz, $data['questions']);

        return back()->with('success', 'Quiz added.');
    }

    public function updateQuiz(Request $request, Course $course, Quiz $quiz): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($quiz->course_id !== $course->id, 404);

        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'pass_score' => ['required', 'integer', 'min:1', 'max:100'],
            'lesson_id' => ['nullable', 'exists:lessons,id'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_ar' => ['required', 'string'],
            'questions.*.question_en' => ['nullable', 'string'],
            'questions.*.options_ar' => ['required', 'array', 'min:2'],
            'questions.*.options_ar.*' => ['required', 'string'],
            'questions.*.options_en' => ['nullable', 'array'],
            'questions.*.options_en.*' => ['nullable', 'string'],
            'questions.*.correct_option' => ['required', 'integer', 'min:0'],
        ]);

        $quiz->update([
            'title_ar' => $data['title_ar'],
            'title_en' => $data['title_en'] ?? null,
            'pass_score' => $data['pass_score'],
            'lesson_id' => $data['lesson_id'] ?? null,
        ]);

        $quiz->questions()->delete();
        $this->syncQuestions($quiz, $data['questions']);

        return back()->with('success', 'Quiz updated.');
    }

    public function destroyQuiz(Course $course, Quiz $quiz): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($quiz->course_id !== $course->id, 404);
        $quiz->delete();

        return back()->with('success', 'Quiz removed.');
    }

    // ---- Live sessions + attendance ----

    public function storeSession(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($course);
        $session = $course->sessions()->create($this->validatedSession($request));

        // Invite every active student — email with .ics attachment
        $course->enrollments()
            ->whereIn('status', ['enrolled', 'in_progress', 'completed'])
            ->with('candidate')
            ->get()
            ->each(fn ($enrollment) => $enrollment->candidate->notify(new \App\Notifications\SessionScheduled($session)));

        return back()->with('success', 'Session scheduled — invites sent to active students.');
    }

    public function updateSession(Request $request, Course $course, \App\Models\CourseSession $session): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($session->course_id !== $course->id, 404);
        $session->update($this->validatedSession($request));

        return back()->with('success', 'Session updated.');
    }

    public function destroySession(Course $course, \App\Models\CourseSession $session): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($session->course_id !== $course->id, 404);
        $session->delete();

        return back()->with('success', 'Session removed.');
    }

    public function roster(Course $course, \App\Models\CourseSession $session): View
    {
        $this->authorizeCourse($course);
        abort_if($session->course_id !== $course->id, 404);

        $enrollments = $course->enrollments()
            ->with('candidate')
            ->whereIn('status', ['enrolled', 'in_progress', 'completed', 'certified'])
            ->get();

        $attendance = $session->attendance()->get()->keyBy('enrollment_id');

        return view('admin.academy.sessions.roster', $this->ctx() + compact('course', 'session', 'enrollments', 'attendance'));
    }

    public function markAttendance(Request $request, Course $course, \App\Models\CourseSession $session): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($session->course_id !== $course->id, 404);

        $attendedIds = collect($request->input('attended', []))->map(fn ($id) => (int) $id);
        $enrollmentIds = $course->enrollments()->pluck('id');

        foreach ($enrollmentIds as $enrollmentId) {
            \App\Models\SessionAttendance::updateOrCreate(
                ['course_session_id' => $session->id, 'enrollment_id' => $enrollmentId],
                [
                    'attended' => $attendedIds->contains($enrollmentId),
                    'marked_at' => now(),
                    'marked_by' => Auth::id(),
                ]
            );
        }

        return back()->with('success', 'Attendance saved.');
    }

    // ---- Cohorts ----

    public function storeCohort(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($course);
        $course->cohorts()->create($this->validatedCohort($request));

        return back()->with('success', 'Cohort added.');
    }

    public function updateCohort(Request $request, Course $course, \App\Models\CourseCohort $cohort): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($cohort->course_id !== $course->id, 404);
        $cohort->update($this->validatedCohort($request));

        return back()->with('success', 'Cohort updated.');
    }

    public function destroyCohort(Course $course, \App\Models\CourseCohort $cohort): RedirectResponse
    {
        $this->authorizeCourse($course);
        abort_if($cohort->course_id !== $course->id, 404);
        $cohort->delete();

        return back()->with('success', 'Cohort removed.');
    }

    protected function validatedCohort(Request $request): array
    {
        return $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);
    }

    protected function validatedSession(Request $request): array
    {
        return $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'session_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:600'],
            'location_ar' => ['nullable', 'string', 'max:255'],
            'location_en' => ['nullable', 'string', 'max:255'],
            'meeting_url' => ['nullable', 'url', 'max:500'],
            'instructor' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]) + ['duration_minutes' => $request->integer('duration_minutes') ?: 60];
    }

    protected function syncQuestions(Quiz $quiz, array $questions): void
    {
        foreach ($questions as $i => $q) {
            $optionsAr = array_values(array_filter($q['options_ar'], fn ($o) => trim((string) $o) !== ''));
            if (count($optionsAr) < 2) {
                continue;
            }
            $optionsEn = collect($q['options_en'] ?? [])->map(fn ($o) => trim((string) $o))->all();
            QuizQuestion::create([
                'quiz_id' => $quiz->id,
                'question_ar' => $q['question_ar'],
                'question_en' => $q['question_en'] ?? null,
                'options_ar' => $optionsAr,
                'options_en' => array_filter($optionsEn) ? $optionsEn : null,
                'correct_option' => min((int) $q['correct_option'], count($optionsAr) - 1),
                'position' => $i + 1,
            ]);
        }
    }

    protected function validated(Request $request, ?Course $course = null): array
    {
        return $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'track' => ['required', 'in:development,marketing,sales,general'],
            'level' => ['required', 'in:beginner,intermediate,advanced'],
            'summary_ar' => ['nullable', 'string', 'max:300'],
            'summary_en' => ['nullable', 'string', 'max:300'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'outcomes_ar' => ['nullable', 'string'],
            'outcomes_en' => ['nullable', 'string'],
            'skills' => ['nullable', 'string', 'max:500'],
            'instructor_name' => ['nullable', 'string', 'max:255'],
            'instructor_id' => ['nullable', 'integer', 'exists:users,id'],
            'duration_weeks' => ['nullable', 'integer', 'min:1', 'max:104'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => [$request->user()->can('academy.manage') ? 'required' : 'nullable', 'in:draft,published,archived'],
            'cover' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    protected function authorizeCourse(Course $course): void
    {
        abort_unless(Auth::user()->can('academy.manage') || $course->instructor_id === Auth::id(), 403);
    }

    protected function instructors(Request $request)
    {
        return $request->user()->can('academy.manage')
            ? \App\Models\User::role('instructor')->orderBy('name')->get(['id', 'name'])
            : collect();
    }

    protected function notifyAdminsOfReview(Course $course, \App\Models\User $actor): void
    {
        if ($actor->can('academy.manage')) {
            return;
        }

        try {
            \App\Models\User::permission('academy.manage')
                ->get()
                ->each(fn ($admin) => $admin->notify(new \App\Notifications\CourseSubmittedForReview($course, $actor->name)));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function ctxName(): string
    {
        return request()->routeIs('instructor.*') ? 'instructor' : 'admin';
    }

    protected function ctx(): array
    {
        return ['ctx' => $this->ctxName()];
    }
}
