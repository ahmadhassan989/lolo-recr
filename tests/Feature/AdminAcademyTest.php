<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AdminAcademyTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_hr_can_manage_courses_and_lessons(): void
    {
        $hr = $this->userWithRole('hr');

        $this->actingAs($hr)->post(route('admin.courses.store'), [
            'title_ar' => 'Sales Basics', 'title_en' => 'Sales Basics', 'track' => 'sales', 'level' => 'beginner',
            'status' => 'published', 'duration_weeks' => 4, 'price' => 0,
        ])->assertRedirect();

        $course = Course::where('title_ar', 'Sales Basics')->firstOrFail();
        $this->assertSame('sales-basics', $course->slug);

        $this->actingAs($hr)->post(route('admin.courses.lessons.store', $course), [
            'title_ar' => 'Intro', 'title_en' => 'Intro', 'type' => 'video', 'duration_minutes' => 15,
        ]);
        $this->assertSame(1, $course->lessons()->count());

        $this->actingAs($hr)->post(route('admin.courses.quizzes.store', $course), [
            'title_ar' => 'Final', 'title_en' => 'Final', 'pass_score' => 70,
            'questions' => [
                ['question_ar' => 'Q1', 'question_en' => 'Q1', 'options_ar' => ['a', 'b'], 'correct_option' => 1],
                ['question_ar' => 'Q2', 'question_en' => 'Q2', 'options_ar' => ['x', 'y'], 'correct_option' => 0],
            ],
        ]);
        $this->assertSame(2, $course->quizzes()->first()->questions()->count());
    }

    public function test_approving_enrollment_creates_student_account_and_notifies(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);
        $candidate = Candidate::factory()->create(['email' => 'newstudent@test.com']);
        $enrollment = Enrollment::create(['candidate_id' => $candidate->id, 'course_id' => $course->id, 'status' => 'applied']);

        $this->actingAs($hr)->post(route('admin.enrollments.approve', $enrollment));

        $enrollment->refresh();
        $this->assertSame('enrolled', $enrollment->status);
        $this->assertNotNull($enrollment->enrolled_at);

        $user = User::where('email', 'newstudent@test.com')->firstOrFail();
        $this->assertTrue($user->hasRole('student'));
        $this->assertSame($user->id, $candidate->refresh()->user_id);

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $candidate, \App\Notifications\EnrollmentApproved::class
        );
    }

    public function test_approval_links_existing_user_without_new_password(): void
    {
        $hr = $this->userWithRole('hr');
        $existing = $this->userWithRole('student');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);
        $candidate = Candidate::factory()->create(['email' => strtolower($existing->email)]);
        $enrollment = Enrollment::create(['candidate_id' => $candidate->id, 'course_id' => $course->id, 'status' => 'applied']);

        $this->actingAs($hr)->post(route('admin.enrollments.approve', $enrollment));

        $this->assertSame($existing->id, $candidate->refresh()->user_id);
        $this->assertSame('enrolled', $enrollment->refresh()->status);
    }

    public function test_drop_and_certify_guards(): void
    {
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);
        $course->lessons()->create(['title_ar' => 'L', 'title_en' => 'L', 'type' => 'text', 'position' => 1]);
        $candidate = Candidate::factory()->create();
        $enrollment = Enrollment::create(['candidate_id' => $candidate->id, 'course_id' => $course->id, 'status' => 'in_progress']);

        // Cannot certify before requirements met
        $this->actingAs($hr)->post(route('admin.enrollments.certify', $enrollment));
        $this->assertSame('in_progress', $enrollment->refresh()->status);

        // Drop works
        $this->actingAs($hr)->post(route('admin.enrollments.drop', $enrollment));
        $this->assertSame('dropped', $enrollment->refresh()->status);
    }

    public function test_recruiter_cannot_access_academy_admin(): void
    {
        $recruiter = $this->userWithRole('recruiter');

        $this->actingAs($recruiter)->get(route('admin.courses.index'))->assertForbidden();
        $this->actingAs($recruiter)->get(route('admin.enrollments.index'))->assertForbidden();
    }

    public function test_guests_cannot_access_academy_admin(): void
    {
        $this->get(route('admin.courses.index'))->assertRedirect();
    }
}
