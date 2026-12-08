<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Notifications\EnrollmentReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademyController extends Controller
{
    /**
     * Public course catalog.
     */
    public function index(Request $request): View
    {
        $published = Course::query()->where('status', 'published')->withCount('lessons');

        $courses = (clone $published)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function ($q) use ($term) {
                    $q->where('title_ar', 'like', $term)
                        ->orWhere('title_en', 'like', $term)
                        ->orWhere('summary_ar', 'like', $term)
                        ->orWhere('summary_en', 'like', $term)
                        ->orWhere('skills', 'like', $term);
                });
            })
            ->when($request->filled('track'), fn ($query) => $query->where('track', $request->track))
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();

        $tracks = (clone $published)->distinct()->orderBy('track')->pluck('track');

        return view('public.academy.index', compact('courses', 'tracks'));
    }

    public function show(Course $course): View
    {
        abort_unless($course->isPublished(), 404);

        $course->load('lessons');

        return view('public.academy.show', compact('course'));
    }

    public function enrollForm(Course $course): View
    {
        abort_unless($course->isPublished(), 404);

        $openCohorts = $course->cohorts()->withCount(['enrollments as active_count' => fn ($q) => $q->where('status', '!=', 'dropped')])->get()->filter->isOpen();

        return view('public.academy.enroll', compact('course', 'openCohorts'));
    }

    /**
     * Enroll a student — same find-or-create candidate pattern as job applications.
     * The student IS a candidate from day one; graduation later feeds the pipeline.
     */
    public function submitEnrollment(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isPublished(), 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'cohort_id' => ['nullable', 'integer', 'exists:course_cohorts,id'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'motivation' => ['nullable', 'string'],
        ]);

        // Cohort capacity check (only cohorts belonging to this course)
        $cohort = null;
        if (! empty($validated['cohort_id'])) {
            $cohort = $course->cohorts()->find($validated['cohort_id']);
            abort_if(! $cohort, 422);
            if (! $cohort->isOpen()) {
                return back()->withInput()->withErrors(['cohort_id' => 'This cohort is full or has ended — pick another one.']);
            }
        }

        $candidate = Candidate::firstOrNew(['email' => strtolower($validated['email'])]);
        $candidate->fill([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'phone' => $validated['phone'] ?? $candidate->phone,
            'locale' => app()->getLocale(),
        ]);

        if ($request->hasFile('resume')) {
            $candidate->cv_file = $request->file('resume')->store('resumes', 'public');
        }
        $candidate->status = $candidate->status ?? 'active';
        $candidate->source = $candidate->source ?: 'Arkan Academy';
        $candidate->save();

        $enrollment = Enrollment::firstOrCreate(
            ['candidate_id' => $candidate->id, 'course_id' => $course->id],
            ['status' => 'applied', 'cohort_id' => $cohort?->id]
        );

        if ($enrollment->wasRecentlyCreated) {
            CandidateLog::create([
                'candidate_id' => $candidate->id,
                'action' => 'Enrolled in '.$course->title,
                'performed_by' => null,
                'notes' => 'Enrollment #'.$enrollment->id.($validated['motivation'] ?? '' ? ' — '.$validated['motivation'] : ''),
            ]);

            try {
                $candidate->notify(new EnrollmentReceived($enrollment));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('academy.enrolled');
    }

    public function enrolled(): View
    {
        return view('public.academy.enrolled');
    }
}
