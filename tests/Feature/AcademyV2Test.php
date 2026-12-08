<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Job;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AcademyV2Test extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function certifiedStudent(string $track = 'sales'): array
    {
        $course = Course::create([
            'title_ar' => 'Sales Pro', 'title_en' => 'Sales Pro', 'track' => $track, 'level' => 'beginner',
            'status' => 'published', 'skills' => 'Closing',
        ]);
        $course->lessons()->create(['title_ar' => 'L1', 'title_en' => 'L1', 'type' => 'text', 'position' => 1]);

        $user = $this->userWithRole('student');
        $candidate = Candidate::factory()->create(['email' => strtolower($user->email), 'user_id' => $user->id]);
        $enrollment = Enrollment::create([
            'candidate_id' => $candidate->id, 'course_id' => $course->id,
            'status' => 'enrolled', 'enrolled_at' => now(),
        ]);

        return [$course, $user, $candidate, $enrollment];
    }

    private function certify(Enrollment $enrollment): void
    {
        foreach ($enrollment->course->lessons as $lesson) {
            $enrollment->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()]);
        }
        $enrollment->recalcProgress();
        $enrollment->certify();
        $enrollment->refresh();
    }

    public function test_certified_student_downloads_pdf_certificate(): void
    {
        [$course, $user, $candidate, $enrollment] = $this->certifiedStudent();
        $this->certify($enrollment);

        $response = $this->actingAs($user)->get(route('learn.certificate', $enrollment));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_certificate_blocked_before_certification_and_for_others(): void
    {
        [$course, $user, $candidate, $enrollment] = $this->certifiedStudent();

        $this->actingAs($user)->get(route('learn.certificate', $enrollment))->assertForbidden();

        $other = $this->userWithRole('student');
        Candidate::factory()->create(['email' => strtolower($other->email), 'user_id' => $other->id]);
        $this->certify($enrollment);
        $this->actingAs($other)->get(route('learn.certificate', $enrollment))->assertForbidden();
    }

    public function test_certification_auto_matches_open_jobs_in_track(): void
    {
        [$course, $user, $candidate, $enrollment] = $this->certifiedStudent('sales');
        $project = Project::factory()->create();
        $salesJob = Job::factory()->create(['project_id' => $project->id, 'status' => 'open', 'department' => 'Sales']);
        $hrJob = Job::factory()->create(['project_id' => $project->id, 'status' => 'open', 'department' => 'HR']);
        $draftJob = Job::factory()->create(['project_id' => $project->id, 'status' => 'draft', 'department' => 'Sales']);

        $this->certify($enrollment);

        // Matched the open Sales job only
        $this->assertDatabaseHas('applications', [
            'candidate_id' => $candidate->id,
            'job_id' => $salesJob->id,
            'enrollment_id' => $enrollment->id,
        ]);
        $this->assertDatabaseMissing('applications', ['candidate_id' => $candidate->id, 'job_id' => $hrJob->id]);
        $this->assertDatabaseMissing('applications', ['candidate_id' => $candidate->id, 'job_id' => $draftJob->id]);

        $application = Application::where('job_id', $salesJob->id)->first();
        $this->assertSame('applied', $application->status);
        $this->assertStringContainsString('Auto-matched', $application->notes);
    }

    public function test_admin_manages_course_sessions(): void
    {
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);

        $this->actingAs($hr)->post(route('admin.courses.sessions.store', $course), [
            'title_ar' => 'Live workshop', 'title_en' => 'Live workshop', 'session_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'duration_minutes' => 60, 'meeting_url' => 'https://meet.google.com/x',
        ])->assertRedirect();
        $session = CourseSession::first();
        $this->assertNotNull($session);
        $this->assertSame('Live workshop', $session->title);

        $this->actingAs($hr)->put(route('admin.courses.sessions.update', [$course, $session]), [
            'title_ar' => 'Renamed', 'title_en' => 'Renamed', 'session_at' => now()->addDays(5)->format('Y-m-d\TH:i'), 'duration_minutes' => 45,
        ])->assertRedirect();
        $this->assertSame('Renamed', $session->fresh()->title);

        $this->actingAs($hr)->delete(route('admin.courses.sessions.destroy', [$course, $session]))->assertRedirect();
        $this->assertDatabaseMissing('course_sessions', ['id' => $session->id]);
    }

    public function test_session_routes_require_manage_permission(): void
    {
        $recruiter = $this->userWithRole('recruiter');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);

        $this->actingAs($recruiter)->post(route('admin.courses.sessions.store', $course), [
            'title_ar' => 'X', 'title_en' => 'X', 'session_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertForbidden();
    }

    public function test_roster_shows_active_students_and_marks_attendance(): void
    {
        $hr = $this->userWithRole('hr');
        [$course, $user, $candidate, $enrollment] = $this->certifiedStudent();
        $session = $course->sessions()->create(['title_ar' => 'S1', 'title_en' => 'S1', 'session_at' => now()->addDay(), 'duration_minutes' => 60]);

        $this->actingAs($hr)->get(route('admin.courses.sessions.roster', [$course, $session]))
            ->assertOk()->assertSee($candidate->first_name);

        $this->actingAs($hr)->post(route('admin.courses.sessions.attendance', [$course, $session]), [
            'attended' => [$enrollment->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('session_attendance', [
            'course_session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'attended' => true,
        ]);
    }

    public function test_unified_calendar_shows_academy_sessions(): void
    {
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);
        $course->sessions()->create(['title_ar' => 'Sales Bootcamp Live', 'title_en' => 'Sales Bootcamp Live', 'session_at' => now()->addDays(2), 'duration_minutes' => 60]);

        $this->actingAs($hr)->get(route('interviews.calendar'))
            ->assertOk()->assertSee('Sales Bootcamp Live');

        // Recruiter (no academy.view) sees calendar but not the session
        $recruiter = $this->userWithRole('recruiter');
        $this->actingAs($recruiter)->get(route('interviews.calendar'))
            ->assertOk()->assertDontSee('Sales Bootcamp Live');
    }

    public function test_student_sees_sessions_and_attendance_on_course_page(): void
    {
        [$course, $user, $candidate, $enrollment] = $this->certifiedStudent();
        $past = $course->sessions()->create(['title_ar' => 'Kickoff', 'title_en' => 'Kickoff', 'session_at' => now()->subDay(), 'duration_minutes' => 60]);
        $upcoming = $course->sessions()->create(['title_ar' => 'Workshop', 'title_en' => 'Workshop', 'session_at' => now()->addDays(2), 'duration_minutes' => 60, 'meeting_url' => 'https://meet.google.com/x']);
        $past->attendance()->create(['enrollment_id' => $enrollment->id, 'attended' => true]);

        $this->actingAs($user)->get(route('learn.course', $enrollment))
            ->assertOk()
            ->assertSee('Kickoff')->assertSee('Attended')
            ->assertSee('Workshop')->assertSee('Join');
    }
}
