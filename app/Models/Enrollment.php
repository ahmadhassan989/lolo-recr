<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    public const STATUSES = ['applied', 'enrolled', 'in_progress', 'completed', 'certified', 'dropped'];

    protected $fillable = [
        'candidate_id', 'course_id', 'cohort_id', 'status', 'progress', 'final_grade',
        'amount_paid', 'payment_method', 'paid_at', 'payment_note',
        'enrolled_at', 'completed_at', 'certified_at', 'certificate_no',
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
        'completed_at' => 'datetime',
        'certified_at' => 'datetime',
        'paid_at' => 'datetime',
        'amount_paid' => 'decimal:2',
    ];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function cohort()
    {
        return $this->belongsTo(CourseCohort::class, 'cohort_id');
    }

    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function quizAttempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function sessionAttendance()
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function isLearning(): bool
    {
        return in_array($this->status, ['enrolled', 'in_progress'], true);
    }

    /**
     * Paid courses require a recorded payment before activation.
     */
    public function requiresPayment(): bool
    {
        return (float) ($this->course->price ?? 0) > 0 && ! $this->isPaid();
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function completedLessonIds(): array
    {
        return $this->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id')->all();
    }

    public function passedQuizIds(): array
    {
        return $this->quizAttempts()->where('passed', true)->pluck('quiz_id')->all();
    }

    public function recalcProgress(): void
    {
        $total = $this->course->lessons()->count();
        $done = $this->lessonProgress()->whereNotNull('completed_at')->count();
        $this->progress = $total === 0 ? 0 : (int) round($done / $total * 100);

        if ($this->progress > 0 && $this->status === 'enrolled') {
            $this->status = 'in_progress';
        }
        if ($total > 0 && $done === $total && $this->status === 'in_progress') {
            $this->status = 'completed';
            $this->completed_at = now();
        }
        $this->save();
    }

    public function missingRequirements(): array
    {
        $course = $this->course()->with(['lessons', 'quizzes'])->first();
        $doneLessons = $this->completedLessonIds();
        $passed = $this->passedQuizIds();

        return [
            'lessons' => $course->lessons->whereNotIn('id', $doneLessons)->count(),
            'quizzes' => $course->quizzes->whereNotIn('id', $passed)->count(),
        ];
    }

    public function readyToCertify(): bool
    {
        $missing = $this->missingRequirements();

        return $missing['lessons'] === 0 && $missing['quizzes'] === 0;
    }

    /**
     * The ATS bridge: certify the graduate and inject them into the
     * recruitment pipeline with track tag + acquired skills.
     */
    public function certify(?int $performedBy = null): bool
    {
        if ($this->status === 'certified' || ! $this->readyToCertify()) {
            return false;
        }

        $this->update([
            'status' => 'certified',
            'certified_at' => now(),
            'completed_at' => $this->completed_at ?? now(),
            'certificate_no' => 'AA-'.now()->format('Y').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT),
        ]);

        $candidate = $this->candidate;
        $course = $this->course;

        $tag = Tag::firstOrCreate(['name' => 'Graduate: '.ucfirst($course->track)]);
        $placementTag = Tag::firstOrCreate(['name' => 'Placement Ready']);
        $candidate->tags()->syncWithoutDetaching([$tag->id, $placementTag->id]);

        $merged = collect(explode(',', (string) $candidate->skills))
            ->merge($course->skillsList())
            ->map(fn ($s) => trim($s))->filter()->unique()->implode(', ');
        $candidate->forceFill(['skills' => $merged, 'source' => $candidate->source ?: 'Arkan Academy'])->save();

        CandidateLog::create([
            'candidate_id' => $candidate->id,
            'action' => 'Graduated: '.$course->title,
            'performed_by' => $performedBy,
            'notes' => 'Certificate '.$this->certificate_no.' — entered talent pool as placement ready.',
        ]);

        $this->autoMatchJobs($performedBy);

        return true;
    }

    /**
     * Bridge continuation: open jobs in the graduate's track department get
     * an auto application, linked back to this enrollment.
     */
    protected function autoMatchJobs(?int $performedBy): void
    {
        $departments = [
            'sales' => ['Sales'],
            'marketing' => ['Marketing'],
            'development' => ['Engineering', 'Development', 'Product', 'Construction'],
            'general' => [],
        ][$this->course->track] ?? [];

        if (empty($departments)) {
            return;
        }

        $jobs = Job::query()
            ->where('status', 'open')
            ->whereIn('department', $departments)
            ->where(fn ($q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString()))
            ->get();

        foreach ($jobs as $job) {
            $application = Application::firstOrCreate(
                ['candidate_id' => $this->candidate_id, 'job_id' => $job->id],
                [
                    'project_id' => $job->project_id,
                    'enrollment_id' => $this->id,
                    'status' => 'applied',
                    'notes' => 'Auto-matched from Arkan Academy graduate: '.$this->course->title,
                    'updated_by' => $performedBy,
                ]
            );

            if ($application->wasRecentlyCreated) {
                CandidateLog::create([
                    'candidate_id' => $this->candidate_id,
                    'action' => 'Auto-matched to '.$job->title,
                    'performed_by' => $performedBy,
                    'notes' => 'Application #'.$application->id.' from academy certification.',
                ]);
            }
        }
    }
}
