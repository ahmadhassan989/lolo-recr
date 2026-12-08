<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AcademyPublicTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function publishedCourse(array $attrs = []): Course
    {
        return Course::create(array_merge([
            'title_ar' => 'Real Estate Sales Masterclass', 'title_en' => 'Real Estate Sales Masterclass',
            'track' => 'sales', 'level' => 'beginner', 'status' => 'published',
            'summary_ar' => 'Learn to sell', 'summary_en' => 'Learn to sell', 'skills' => 'Closing, CRM',
        ], $attrs));
    }

    public function test_catalog_lists_only_published_courses(): void
    {
        $this->publishedCourse();
        $this->publishedCourse(['title_ar' => 'Hidden Draft', 'title_en' => 'Hidden Draft', 'status' => 'draft']);

        $this->get(route('academy.index'))
            ->assertOk()
            ->assertSee('Real Estate Sales Masterclass')
            ->assertDontSee('Hidden Draft');
    }

    public function test_draft_course_pages_404(): void
    {
        $draft = $this->publishedCourse(['status' => 'draft']);

        $this->get(route('academy.show', $draft))->assertNotFound();
        $this->get(route('academy.enroll', $draft))->assertNotFound();
        $this->post(route('academy.enroll.submit', $draft), [
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@b.com',
        ])->assertNotFound();
    }

    public function test_catalog_filters_by_track_and_search(): void
    {
        $this->publishedCourse(['title_ar' => 'Sales Master', 'title_en' => 'Sales Master']);
        $this->publishedCourse(['title_ar' => 'Dev Deep Dive', 'title_en' => 'Dev Deep Dive', 'track' => 'development']);

        $this->get(route('academy.index', ['track' => 'development']))
            ->assertSee('Dev Deep Dive')->assertDontSee('Sales Master');

        $this->get(route('academy.index', ['q' => 'sales']))
            ->assertSee('Sales Master')->assertDontSee('Dev Deep Dive');
    }

    public function test_enrollment_creates_candidate_and_enrollment(): void
    {
        $course = $this->publishedCourse();

        $this->post(route('academy.enroll.submit', $course), [
            'first_name' => 'Ahmad', 'last_name' => 'Saleh',
            'email' => 'STUDENT@Test.com', 'phone' => '123',
            'motivation' => 'Career change',
        ])->assertRedirect(route('academy.enrolled'));

        $candidate = Candidate::where('email', 'student@test.com')->firstOrFail();
        $this->assertSame('Arkan Academy', $candidate->source);

        $enrollment = Enrollment::where('candidate_id', $candidate->id)->where('course_id', $course->id)->firstOrFail();
        $this->assertSame('applied', $enrollment->status);
        $this->assertDatabaseHas('candidate_logs', ['candidate_id' => $candidate->id]);
    }

    public function test_enrollment_deduplicates_same_candidate_and_course(): void
    {
        $course = $this->publishedCourse();
        $candidate = Candidate::factory()->create(['email' => 'student@test.com']);

        $payload = ['first_name' => 'X', 'last_name' => 'Y', 'email' => 'student@test.com'];
        $this->post(route('academy.enroll.submit', $course), $payload);
        $this->post(route('academy.enroll.submit', $course), $payload);

        $this->assertSame(1, Enrollment::where('candidate_id', $candidate->id)->count());
    }

    public function test_enrollment_validates_fields(): void
    {
        $course = $this->publishedCourse();

        $this->post(route('academy.enroll.submit', $course), [])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email']);
    }
}
