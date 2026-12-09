<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CandidateLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\CourseCertified;
use App\Notifications\EnrollmentApproved;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $enrollments = $this->filteredEnrollments($request)
            ->paginate(20)
            ->withQueryString();

        return view('admin.academy.enrollments.index', [
            'ctx' => $this->ctxName(),
            'enrollments' => $enrollments,
            'courses' => Course::when(! $request->user()->can('academy.manage'), fn ($q) => $q->where('instructor_id', $request->user()->id))
                ->orderBy('title_ar')->get(['id', 'title_ar', 'title_en']),
            'filters' => $request->only('course_id', 'status', 'q'),
        ]);
    }

    /**
     * CSV export of the same filtered list — instructors get their own
     * courses only, admins everything.
     */
    public function export(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $enrollments = $this->filteredEnrollments($request)->get();

        return response()->streamDownload(function () use ($enrollments) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads Arabic correctly
            fputcsv($out, ['Student', 'Email', 'Course', 'Status', 'Progress %', 'Final grade', 'Sessions attended', 'Paid', 'Certified', 'Certificate no']);
            foreach ($enrollments as $e) {
                fputcsv($out, [
                    $e->candidate->first_name.' '.$e->candidate->last_name,
                    $e->candidate->email,
                    $e->course->title_en ?: $e->course->title_ar,
                    $e->status,
                    $e->progress,
                    $e->final_grade ?? '',
                    $e->attended_count.'/'.$e->course->sessions_count,
                    $e->paid_at ? 'yes' : 'no',
                    $e->certified_at?->toDateString() ?? '',
                    $e->certificate_no ?? '',
                ]);
            }
            fclose($out);
        }, 'enrollments-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    protected function filteredEnrollments(Request $request)
    {
        return Enrollment::query()
            ->with(['candidate', 'course' => fn ($q) => $q->withCount('sessions')])
            ->withCount(['sessionAttendance as attended_count' => fn ($q) => $q->where('attended', true)])
            ->when(! $request->user()->can('academy.manage'), fn ($q) => $q->whereHas('course', fn ($c) => $c->where('instructor_id', $request->user()->id)))
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->course_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $q->whereHas('candidate', fn ($c) => $c->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->latest();
    }

    public function show(Enrollment $enrollment): View
    {
        $this->authorizeEnrollment($enrollment);
        $enrollment->load(['candidate', 'course.lessons', 'course.quizzes.questions', 'course.sessions', 'cohort', 'lessonProgress', 'quizAttempts', 'sessionAttendance']);

        return view('admin.academy.enrollments.show', ['ctx' => $this->ctxName()] + compact('enrollment'));
    }

    /**
     * Approve an applied enrollment: activate it and (if needed) create the
     * student's login account linked to their candidate profile.
     */
    public function approve(Enrollment $enrollment): RedirectResponse
    {
        abort_unless($enrollment->status === 'applied', 422);

        if ($enrollment->requiresPayment()) {
            return back()->with('error', 'This course costs '.number_format((float) $enrollment->course->price, 0).' '.config('app.currency', 'JOD').' — record payment before approving.');
        }

        $candidate = $enrollment->candidate;
        $tempPassword = null;

        if (! $candidate->user_id) {
            $user = User::where('email', strtolower($candidate->email))->first();
            if (! $user) {
                $tempPassword = Str::random(10);
                $user = User::create([
                    'name' => trim($candidate->first_name.' '.$candidate->last_name),
                    'email' => strtolower($candidate->email),
                    'password' => bcrypt($tempPassword),
                ]);
                $user->assignRole('student');
            }
            $candidate->forceFill(['user_id' => $user->id])->save();
        }

        $enrollment->update(['status' => 'enrolled', 'enrolled_at' => now()]);

        CandidateLog::create([
            'candidate_id' => $candidate->id,
            'action' => 'Enrollment approved: '.$enrollment->course->title,
            'performed_by' => Auth::id(),
        ]);

        try {
            $candidate->notify(new EnrollmentApproved($enrollment, $tempPassword));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Enrollment approved — student can start learning.');
    }

    /**
     * Record an offline payment (bank transfer / CliQ / cash / card at office).
     */
    public function markPaid(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $data = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'payment_method' => ['required', 'in:transfer,cliq,cash,card,other'],
            'payment_note' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment->update($data + ['paid_at' => now()]);

        CandidateLog::create([
            'candidate_id' => $enrollment->candidate_id,
            'action' => 'Payment recorded: '.$enrollment->course->title,
            'performed_by' => Auth::id(),
            'notes' => number_format((float) $data['amount_paid'], 2).' via '.$data['payment_method']
                .($data['payment_note'] ?? '' ? ' — '.$data['payment_note'] : ''),
        ]);

        return back()->with('success', 'Payment recorded.');
    }

    public function drop(Enrollment $enrollment): RedirectResponse
    {
        abort_if($enrollment->status === 'certified', 422);

        $enrollment->update(['status' => 'dropped']);

        CandidateLog::create([
            'candidate_id' => $enrollment->candidate_id,
            'action' => 'Enrollment dropped: '.$enrollment->course->title,
            'performed_by' => Auth::id(),
        ]);

        return back()->with('success', 'Enrollment dropped.');
    }

    public function certify(Enrollment $enrollment): RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);

        if (! $enrollment->certify(Auth::id())) {
            return back()->with('error', 'Student has not completed all lessons and quizzes yet.');
        }

        try {
            $enrollment->candidate->notify(new CourseCertified($enrollment->refresh()));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Certified — graduate is now in the talent pool as placement ready.');
    }

    protected function authorizeEnrollment(Enrollment $enrollment): void
    {
        abort_unless(Auth::user()->can('academy.manage') || $enrollment->course->instructor_id === Auth::id(), 403);
    }

    protected function ctxName(): string
    {
        return request()->routeIs('instructor.*') ? 'instructor' : 'admin';
    }
}
