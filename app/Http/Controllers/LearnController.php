<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Notifications\CourseCertified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LearnController extends Controller
{
    /**
     * Student dashboard — my enrollments.
     */
    public function index(): View
    {
        $candidate = $this->myCandidate();

        $enrollments = $candidate
            ? $candidate->enrollments()->with('course.lessons')->get()
            : collect();

        return view('learn.index', compact('enrollments'));
    }

    public function course(Enrollment $enrollment): View|RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);

        if (! $enrollment->isLearning() && $enrollment->status !== 'certified') {
            return redirect()->route('learn.index')->with('error', 'This course is not active for you yet.');
        }

        $enrollment->load(['course.lessons', 'course.quizzes.questions', 'course.sessions', 'lessonProgress', 'quizAttempts', 'sessionAttendance']);

        return view('learn.course', compact('enrollment'));
    }

    /**
     * Branded PDF certificate — downloadable once certified.
     */
    public function certificate(Enrollment $enrollment)
    {
        $this->authorizeEnrollment($enrollment);
        abort_unless($enrollment->status === 'certified', 403);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.certificate', [
            'enrollment' => $enrollment->load(['candidate', 'course']),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Certificate_'.($enrollment->certificate_no ?? $enrollment->id).'.pdf');
    }

    /**
     * Download an .ics invite for an upcoming session — "add to calendar".
     */
    public function sessionIcs(Enrollment $enrollment, \App\Models\CourseSession $session)
    {
        $this->authorizeEnrollment($enrollment);
        abort_if($session->course_id !== $enrollment->course_id, 404);
        abort_unless($enrollment->isLearning() || $enrollment->status === 'certified', 403);

        $l = $enrollment->candidate->locale ?? app()->getLocale();
        $ics = \App\Support\Ics::event(
            uid: 'session-'.$session->id,
            summary: $session->loc('title', $l).' — '.$enrollment->course->loc('title', $l),
            start: $session->session_at,
            end: $session->session_at->copy()->addMinutes($session->duration_minutes),
            description: 'Live session for '.$enrollment->course->loc('title', $l)
                .($session->instructor ? ' | Instructor: '.$session->instructor : '')
                .($session->meeting_url ? ' | Join: '.$session->meeting_url : ''),
            location: $session->loc('location', $l) ?? $session->meeting_url,
        );

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="session-'.$session->id.'.ics"',
        ]);
    }

    public function lesson(Enrollment $enrollment, Lesson $lesson): View|RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);
        abort_unless($enrollment->isLearning() || $enrollment->status === 'certified', 403);
        abort_if($lesson->course_id !== $enrollment->course_id, 404);

        $enrollment->load('lessonProgress');
        $course = $enrollment->course->load('lessons');

        return view('learn.lesson', compact('enrollment', 'lesson', 'course'));
    }

    public function completeLesson(Enrollment $enrollment, Lesson $lesson): RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);
        abort_unless($enrollment->isLearning(), 403);
        abort_if($lesson->course_id !== $enrollment->course_id, 404);

        LessonProgress::firstOrCreate(
            ['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id],
            ['completed_at' => now()]
        );

        $enrollment->recalcProgress();
        $this->tryCertify($enrollment);

        return back()->with('success', 'Lesson completed.');
    }

    public function quiz(Enrollment $enrollment, Quiz $quiz): View|RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);
        abort_unless($enrollment->isLearning() || $enrollment->status === 'completed', 403);
        abort_if($quiz->course_id !== $enrollment->course_id, 404);

        $quiz->load('questions');
        $lastAttempt = $enrollment->quizAttempts()->where('quiz_id', $quiz->id)->latest()->first();

        return view('learn.quiz', compact('enrollment', 'quiz', 'lastAttempt'));
    }

    public function submitQuiz(Request $request, Enrollment $enrollment, Quiz $quiz): RedirectResponse
    {
        $this->authorizeEnrollment($enrollment);
        abort_unless($enrollment->isLearning() || $enrollment->status === 'completed', 403);
        abort_if($quiz->course_id !== $enrollment->course_id, 404);

        $quiz->load('questions');
        $answers = $request->input('answers', []);
        $total = $quiz->questions->count();

        $correct = $quiz->questions->filter(
            fn ($q) => isset($answers[$q->id]) && (int) $answers[$q->id] === (int) $q->correct_option
        )->count();

        $score = $total === 0 ? 0 : (int) round($correct / $total * 100);
        $passed = $score >= $quiz->pass_score;

        QuizAttempt::create([
            'enrollment_id' => $enrollment->id,
            'quiz_id' => $quiz->id,
            'score' => $score,
            'passed' => $passed,
            'answers' => $answers,
            'attempted_at' => now(),
        ]);

        if ($passed) {
            $enrollment->refresh();
            if ($enrollment->status === 'enrolled') {
                $enrollment->update(['status' => 'in_progress']);
            }
            $this->tryCertify($enrollment->refresh());

            return redirect()->route('learn.course', $enrollment)->with('success', "Quiz passed — {$score}%.");
        }

        return back()->with('error', "Score {$score}% — pass mark is {$quiz->pass_score}%. Review the material and try again.");
    }

    /**
     * If all requirements are met, certify — the moment the student
     * becomes a placement-ready candidate in the ATS pipeline.
     */
    protected function tryCertify(Enrollment $enrollment): void
    {
        if ($enrollment->certify(Auth::id())) {
            try {
                $enrollment->candidate->notify(new CourseCertified($enrollment->refresh()));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    protected function myCandidate(): ?Candidate
    {
        $user = Auth::user();

        return Candidate::where('user_id', $user->id)->first()
            ?? Candidate::where('email', strtolower($user->email))->first();
    }

    protected function authorizeEnrollment(Enrollment $enrollment): void
    {
        $candidate = $this->myCandidate();
        abort_unless($candidate && $enrollment->candidate_id === $candidate->id, 403);
    }
}
