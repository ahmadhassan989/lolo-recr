<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstructorPortalTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\MakesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function courseFor(User $instructor, array $attrs = []): Course
    {
        return Course::create([
            'title_ar' => 'كورس تجريبي', 'title_en' => 'Test course',
            'track' => 'general', 'level' => 'beginner',
            'status' => 'published', 'price' => 0,
            'instructor_id' => $instructor->id,
            'created_by' => $instructor->id,
        ] + $attrs);
    }

    public function test_instructor_can_view_portal_and_own_courses_only(): void
    {
        $instructor = $this->userWithRole('instructor');
        $other = $this->userWithRole('instructor');

        $mine = $this->courseFor($instructor);
        $this->courseFor($other, ['title_ar' => 'كورس غيري', 'title_en' => 'Foreign course']);

        $this->actingAs($instructor)->get(route('instructor.dashboard'))->assertOk();

        $response = $this->actingAs($instructor)->get(route('instructor.courses.index'));
        $response->assertOk()->assertSee('Test course')->assertDontSee('Foreign course');

        $this->actingAs($instructor)->get(route('instructor.courses.edit', $mine))->assertOk();
    }

    public function test_instructor_cannot_touch_other_instructors_course(): void
    {
        $instructor = $this->userWithRole('instructor');
        $other = $this->userWithRole('instructor');
        $foreign = $this->courseFor($other);

        $this->actingAs($instructor)->get(route('instructor.courses.edit', $foreign))->assertForbidden();
        $this->actingAs($instructor)->put(route('instructor.courses.update', $foreign), [
            'title_ar' => 'اختطاف', 'track' => 'general', 'level' => 'beginner',
        ])->assertForbidden();
        $this->actingAs($instructor)->post(route('instructor.courses.lessons.store', $foreign), [
            'title_ar' => 'درس', 'type' => 'text',
        ])->assertForbidden();
    }

    public function test_instructor_course_is_forced_to_draft_and_self_owned(): void
    {
        $instructor = $this->userWithRole('instructor');

        $this->actingAs($instructor)->post(route('instructor.courses.store'), [
            'title_ar' => 'كورس المدرّب', 'title_en' => 'Instructor course',
            'track' => 'general', 'level' => 'beginner',
            'status' => 'published', 'price' => 100,
        ]);

        $course = Course::latest()->first();
        $this->assertSame('draft', $course->status);
        $this->assertSame($instructor->id, $course->instructor_id);
    }

    public function test_admin_can_publish_and_reassign_instructor(): void
    {
        $hr = $this->userWithRole('hr');
        $instructor = $this->userWithRole('instructor');

        $this->actingAs($hr)->post(route('admin.courses.store'), [
            'title_ar' => 'كورس الأدمن', 'track' => 'general', 'level' => 'beginner',
            'status' => 'published', 'price' => 0, 'instructor_id' => $instructor->id,
        ]);

        $course = Course::latest()->first();
        $this->assertSame('published', $course->status);
        $this->assertSame($instructor->id, $course->instructor_id);
    }

    public function test_instructor_sees_only_own_enrollments_and_can_certify(): void
    {
        $instructor = $this->userWithRole('instructor');
        $other = $this->userWithRole('instructor');
        $mine = $this->courseFor($instructor);
        $foreign = $this->courseFor($other);

        $myEnrollment = Enrollment::create([
            'candidate_id' => Candidate::factory()->create()->id,
            'course_id' => $mine->id, 'status' => 'enrolled', 'enrolled_at' => now(),
        ]);
        $foreignEnrollment = Enrollment::create([
            'candidate_id' => Candidate::factory()->create()->id,
            'course_id' => $foreign->id, 'status' => 'enrolled', 'enrolled_at' => now(),
        ]);

        $this->actingAs($instructor)->get(route('instructor.enrollments.index'))
            ->assertOk()
            ->assertSee($myEnrollment->candidate->email)
            ->assertDontSee($foreignEnrollment->candidate->email);

        $this->actingAs($instructor)->get(route('instructor.enrollments.show', $myEnrollment))->assertOk();
        $this->actingAs($instructor)->get(route('instructor.enrollments.show', $foreignEnrollment))->assertForbidden();
        $this->actingAs($instructor)->post(route('instructor.enrollments.certify', $foreignEnrollment))->assertForbidden();
    }

    public function test_instructor_save_marks_course_for_review_and_notifies_admin(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $instructor = $this->userWithRole('instructor');
        $hr = $this->userWithRole('hr');

        $this->actingAs($instructor)->post(route('instructor.courses.store'), [
            'title_ar' => 'كورس المدرّب', 'track' => 'general', 'level' => 'beginner',
        ]);

        $course = Course::latest()->first();
        $this->assertSame('draft', $course->status);
        $this->assertNotNull($course->submitted_at);
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $hr, \App\Notifications\CourseSubmittedForReview::class
        );
    }

    public function test_admin_publishes_course_and_notifies_instructor(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $hr = $this->userWithRole('hr');
        $instructor = $this->userWithRole('instructor');
        $course = $this->courseFor($instructor, ['status' => 'draft', 'submitted_at' => now()]);

        $this->actingAs($hr)->post(route('admin.courses.publish', $course))->assertRedirect();

        $course->refresh();
        $this->assertSame('published', $course->status);
        $this->assertNull($course->submitted_at);
        \Illuminate\Support\Facades\Notification::assertSentTo(
            $instructor, \App\Notifications\CoursePublished::class
        );
    }

    public function test_instructor_exports_only_own_enrollments_csv(): void
    {
        $instructor = $this->userWithRole('instructor');
        $other = $this->userWithRole('instructor');
        $mine = $this->courseFor($instructor);
        $foreign = $this->courseFor($other);

        $myCand = Candidate::factory()->create(['email' => 'mine@lolo.test']);
        $foreignCand = Candidate::factory()->create(['email' => 'foreign@lolo.test']);
        Enrollment::create(['candidate_id' => $myCand->id, 'course_id' => $mine->id, 'status' => 'enrolled', 'enrolled_at' => now()]);
        Enrollment::create(['candidate_id' => $foreignCand->id, 'course_id' => $foreign->id, 'status' => 'enrolled', 'enrolled_at' => now()]);

        $response = $this->actingAs($instructor)->get(route('instructor.enrollments.export'));
        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=enrollments-'.now()->format('Y-m-d').'.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('mine@lolo.test', $csv);
        $this->assertStringNotContainsString('foreign@lolo.test', $csv);
    }

    public function test_instructor_cannot_reach_admin_academy_routes(): void
    {
        $instructor = $this->userWithRole('instructor');

        $this->actingAs($instructor)->get(route('admin.courses.index'))->assertForbidden();
        $this->actingAs($instructor)->get(route('admin.enrollments.index'))->assertForbidden();
    }

    public function test_non_instructor_cannot_reach_portal(): void
    {
        $recruiter = $this->userWithRole('recruiter');

        $this->actingAs($recruiter)->get(route('instructor.dashboard'))->assertForbidden();
    }

    public function test_login_redirects_instructor_to_portal(): void
    {
        User::factory()->create(['email' => 'inst@lolo.test', 'password' => bcrypt('password')])->assignRole('instructor');

        $response = $this->post(route('login'), [
            'email' => 'inst@lolo.test', 'password' => 'password',
        ]);

        $response->assertRedirect(route('instructor.dashboard', absolute: false));
    }
}
