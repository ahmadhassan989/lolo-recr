<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Course;
use App\Models\CourseCohort;
use App\Models\Enrollment;
use App\Notifications\SessionScheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AcademyV3Test extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function studentInCourse(): array
    {
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'level' => 'beginner', 'status' => 'published']);
        $user = $this->userWithRole('student');
        $candidate = Candidate::factory()->create(['email' => strtolower($user->email), 'user_id' => $user->id]);
        $enrollment = Enrollment::create(['candidate_id' => $candidate->id, 'course_id' => $course->id, 'status' => 'enrolled', 'enrolled_at' => now()]);

        return [$course, $user, $candidate, $enrollment];
    }

    public function test_scheduling_session_emails_active_students_with_ics(): void
    {
        Notification::fake();
        $hr = $this->userWithRole('hr');
        [$course, $user, $candidate, $enrollment] = $this->studentInCourse();

        // dropped student should NOT get the invite
        $droppedCand = Candidate::factory()->create();
        Enrollment::create(['candidate_id' => $droppedCand->id, 'course_id' => $course->id, 'status' => 'dropped']);

        $this->actingAs($hr)->post(route('admin.courses.sessions.store', $course), [
            'title_ar' => 'Live Q&A', 'title_en' => 'Live Q&A', 'session_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'duration_minutes' => 60,
        ])->assertRedirect();

        Notification::assertSentTo($candidate, SessionScheduled::class);
        Notification::assertNotSentTo($droppedCand, SessionScheduled::class);
    }

    public function test_student_downloads_session_ics(): void
    {
        [$course, $user, $candidate, $enrollment] = $this->studentInCourse();
        $session = $course->sessions()->create(['title_ar' => 'Workshop', 'title_en' => 'Workshop', 'session_at' => now()->addDays(2), 'duration_minutes' => 45]);

        $response = $this->actingAs($user)->get(route('learn.session.ics', [$enrollment, $session]));
        $response->assertOk();
        $this->assertStringContainsString('text/calendar', $response->headers->get('content-type'));
        $this->assertStringContainsString('BEGIN:VCALENDAR', $response->getContent());
        $this->assertStringContainsString('Workshop', $response->getContent());

        // foreign session → 404; other student → 403
        $otherCourse = Course::create(['title_ar' => 'X', 'title_en' => 'X', 'track' => 'general', 'status' => 'published']);
        $foreign = $otherCourse->sessions()->create(['title_ar' => 'F', 'title_en' => 'F', 'session_at' => now()->addDay(), 'duration_minutes' => 60]);
        $this->actingAs($user)->get(route('learn.session.ics', [$enrollment, $foreign]))->assertNotFound();

        $other = $this->userWithRole('student');
        Candidate::factory()->create(['email' => strtolower($other->email), 'user_id' => $other->id]);
        $this->actingAs($other)->get(route('learn.session.ics', [$enrollment, $session]))->assertForbidden();
    }

    public function test_admin_manages_cohorts(): void
    {
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'C', 'title_en' => 'C', 'track' => 'sales', 'status' => 'published']);

        $this->actingAs($hr)->post(route('admin.courses.cohorts.store', $course), [
            'name_ar' => 'Feb intake', 'name_en' => 'Feb intake', 'starts_at' => '2026-02-01', 'ends_at' => '2026-03-01', 'capacity' => 15,
        ])->assertRedirect();
        $cohort = CourseCohort::first();
        $this->assertNotNull($cohort);
        $this->assertSame(15, $cohort->capacity);

        $this->actingAs($hr)->put(route('admin.courses.cohorts.update', [$course, $cohort]), [
            'name_ar' => 'Feb intake v2', 'name_en' => 'Feb intake v2', 'capacity' => 10,
        ])->assertRedirect();
        $this->assertSame('Feb intake v2', $cohort->fresh()->name);
        $this->assertSame(10, $cohort->fresh()->capacity);

        // ends_at before starts_at → validation error
        $this->actingAs($hr)->put(route('admin.courses.cohorts.update', [$course, $cohort]), [
            'name_ar' => 'X', 'name_en' => 'X', 'starts_at' => '2026-03-10', 'ends_at' => '2026-03-01',
        ])->assertSessionHasErrors('ends_at');

        $this->actingAs($hr)->delete(route('admin.courses.cohorts.destroy', [$course, $cohort]))->assertRedirect();
        $this->assertDatabaseMissing('course_cohorts', ['id' => $cohort->id]);
    }

    public function test_public_enrollment_with_cohort_and_capacity(): void
    {
        $course = Course::create(['title_ar' => 'Sales', 'title_en' => 'Sales', 'track' => 'sales', 'status' => 'published']);
        $cohort = $course->cohorts()->create(['name_ar' => 'Full cohort', 'name_en' => 'Full cohort', 'capacity' => 1]);
        $open = $course->cohorts()->create(['name_ar' => 'Open cohort', 'name_en' => 'Open cohort', 'capacity' => 5]);

        // fill the small cohort
        $other = Candidate::factory()->create();
        Enrollment::create(['candidate_id' => $other->id, 'course_id' => $course->id, 'cohort_id' => $cohort->id, 'status' => 'enrolled']);

        // form shows open cohorts only
        $this->get(route('academy.enroll', $course))
            ->assertOk()->assertSee('Open cohort')->assertDontSee('Full cohort');

        // enroll in open cohort → stored
        $this->post(route('academy.enroll.submit', $course), [
            'first_name' => 'New', 'last_name' => 'Student', 'email' => 'new@x.com', 'cohort_id' => $open->id,
        ])->assertRedirect(route('academy.enrolled'));
        $this->assertDatabaseHas('enrollments', ['cohort_id' => $open->id, 'status' => 'applied']);

        // full cohort → bounced back with error
        $this->post(route('academy.enroll.submit', $course), [
            'first_name' => 'Another', 'last_name' => 'Person', 'email' => 'another@x.com', 'cohort_id' => $cohort->id,
        ])->assertSessionHasErrors('cohort_id');

        // cohort from a different course → 422
        $otherCourse = Course::create(['title_ar' => 'Y', 'title_en' => 'Y', 'track' => 'general', 'status' => 'published']);
        $foreign = $otherCourse->cohorts()->create(['name_ar' => 'F', 'name_en' => 'F']);
        $this->post(route('academy.enroll.submit', $course), [
            'first_name' => 'Sneaky', 'last_name' => 'User', 'email' => 'sneaky@x.com', 'cohort_id' => $foreign->id,
        ])->assertStatus(422);
    }

    public function test_admin_enrollment_page_shows_attendance_and_cohort(): void
    {
        $hr = $this->userWithRole('hr');
        [$course, $user, $candidate, $enrollment] = $this->studentInCourse();
        $cohort = $course->cohorts()->create(['name_ar' => 'Jan intake', 'name_en' => 'Jan intake']);
        $enrollment->update(['cohort_id' => $cohort->id]);
        $session = $course->sessions()->create(['title_ar' => 'Kickoff call', 'title_en' => 'Kickoff call', 'session_at' => now()->subDay(), 'duration_minutes' => 60]);
        $session->attendance()->create(['enrollment_id' => $enrollment->id, 'attended' => true]);

        $this->actingAs($hr)->get(route('admin.enrollments.show', $enrollment))
            ->assertOk()
            ->assertSee('Jan intake')
            ->assertSee('Kickoff call')
            ->assertSee('Attended');
    }

    public function test_paid_course_requires_payment_before_approval(): void
    {
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'Paid Course', 'title_en' => 'Paid Course', 'track' => 'marketing', 'status' => 'published', 'price' => 150]);
        $candidate = Candidate::factory()->create();
        $enrollment = Enrollment::create(['candidate_id' => $candidate->id, 'course_id' => $course->id, 'status' => 'applied']);

        // approve blocked while unpaid
        $this->actingAs($hr)->post(route('admin.enrollments.approve', $enrollment))
            ->assertSessionHas('error');
        $this->assertSame('applied', $enrollment->fresh()->status);
        $this->assertNull($candidate->fresh()->user_id);

        // record payment → approve works
        $this->actingAs($hr)->post(route('admin.enrollments.payment', $enrollment), [
            'amount_paid' => 150, 'payment_method' => 'cliq', 'payment_note' => 'CliQ #9988',
        ])->assertRedirect();
        $enrollment->refresh();
        $this->assertTrue($enrollment->isPaid());
        $this->assertSame('150.00', (string) $enrollment->amount_paid);
        $this->assertDatabaseHas('candidate_logs', [
            'candidate_id' => $candidate->id, 'action' => 'Payment recorded: Paid Course',
        ]);

        $this->actingAs($hr)->post(route('admin.enrollments.approve', $enrollment))
            ->assertSessionHas('success');
        $this->assertSame('enrolled', $enrollment->fresh()->status);
    }

    public function test_free_course_approves_without_payment(): void
    {
        $hr = $this->userWithRole('hr');
        $course = Course::create(['title_ar' => 'Free Course', 'title_en' => 'Free Course', 'track' => 'sales', 'status' => 'published', 'price' => 0]);
        $enrollment = Enrollment::create([
            'candidate_id' => Candidate::factory()->create()->id, 'course_id' => $course->id, 'status' => 'applied',
        ]);

        $this->actingAs($hr)->post(route('admin.enrollments.approve', $enrollment))
            ->assertSessionHas('success');
        $this->assertSame('enrolled', $enrollment->fresh()->status);
    }

    public function test_payment_badge_shows_in_enrollments_index(): void
    {
        $hr = $this->userWithRole('hr');
        $paid = Course::create(['title_ar' => 'Marketing Pro', 'title_en' => 'Marketing Pro', 'track' => 'marketing', 'status' => 'published', 'price' => 200]);
        Enrollment::create([
            'candidate_id' => Candidate::factory()->create()->id, 'course_id' => $paid->id, 'status' => 'applied',
        ]);
        $free = Course::create(['title_ar' => 'Free Basics', 'title_en' => 'Free Basics', 'track' => 'sales', 'status' => 'published', 'price' => 0]);
        Enrollment::create([
            'candidate_id' => Candidate::factory()->create()->id, 'course_id' => $free->id, 'status' => 'applied',
        ]);

        $this->actingAs($hr)->get(route('admin.enrollments.index'))
            ->assertOk()->assertSee('Unpaid')->assertSee('Free');
    }

    public function test_emails_follow_candidate_locale(): void
    {
        $course = Course::create(['title_ar' => 'Marketing', 'title_en' => 'Marketing', 'track' => 'marketing', 'status' => 'published']);
        $ar = Candidate::factory()->create(['locale' => 'ar']);
        $en = Candidate::factory()->create(['locale' => 'en']);
        $arEnroll = Enrollment::create(['candidate_id' => $ar->id, 'course_id' => $course->id, 'status' => 'applied']);
        $enEnroll = Enrollment::create(['candidate_id' => $en->id, 'course_id' => $course->id, 'status' => 'applied']);

        // Arabic recipient → Arabic subject/greeting
        $mail = (new \App\Notifications\EnrollmentReceived($arEnroll))->toMail($ar);
        $this->assertStringContainsString('استلمنا طلب تسجيلك', $mail->subject);
        $this->assertStringContainsString('مرحباً', $mail->greeting);

        // English recipient → English
        $mail = (new \App\Notifications\EnrollmentReceived($enEnroll))->toMail($en);
        $this->assertStringContainsString('Enrollment request received', $mail->subject);

        // certified email in Arabic too
        $mail = (new \App\Notifications\CourseCertified($arEnroll))->toMail($ar);
        $this->assertStringContainsString('صدرت شهادتك', $mail->subject);
    }

    public function test_public_enrollment_stores_candidate_locale(): void
    {
        $course = Course::create(['title_ar' => 'Sales', 'title_en' => 'Sales', 'track' => 'sales', 'status' => 'published']);

        $this->post(route('academy.enroll.submit', $course).'?lang=ar', [
            'first_name' => 'عربي', 'last_name' => 'طالب', 'email' => 'arabic@x.com',
        ]);

        $this->assertSame('ar', Candidate::where('email', 'arabic@x.com')->value('locale'));
    }

    public function test_learn_portal_renders_arabic_rtl_when_locale_set(): void
    {
        [$course, $user, $candidate, $enrollment] = $this->studentInCourse();

        $response = $this->actingAs($user)->withSession(['locale' => 'ar'])
            ->get(route('learn.course', $enrollment));
        $response->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الدروس');

        $this->actingAs($user)->withSession(['locale' => 'en'])
            ->get(route('learn.course', $enrollment))
            ->assertOk()->assertSee('dir="ltr"', false)->assertSee('Lessons');
    }

    public function test_analytics_shows_academy_funnel(): void
    {
        $hr = $this->userWithRole('hr');
        [$course, $user, $candidate, $enrollment] = $this->studentInCourse();

        // certified + auto-matched → counts in funnel
        $course->lessons()->create(['title_ar' => 'L', 'title_en' => 'L', 'type' => 'text', 'position' => 1]);
        foreach ($course->lessons as $l) {
            $enrollment->lessonProgress()->create(['lesson_id' => $l->id, 'completed_at' => now()]);
        }
        $enrollment->recalcProgress();
        $enrollment->certify();

        $this->actingAs($hr)->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee('Academy → Placement Funnel')
            ->assertSee('Certified');
    }
}
