<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademyGraduatesTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\MakesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function graduate(string $email, string $track = 'general', ?string $name = null): Candidate
    {
        $course = Course::create([
            'title_ar' => 'كورس', 'title_en' => 'Course',
            'track' => $track, 'level' => 'beginner',
            'status' => 'published', 'price' => 0,
        ]);
        $candidate = Candidate::factory()->create([
            'email' => $email,
            'first_name' => $name ?? 'Grad',
            'last_name' => 'Uate',
        ]);
        Enrollment::create([
            'candidate_id' => $candidate->id, 'course_id' => $course->id,
            'status' => 'certified', 'enrolled_at' => now(),
            'certified_at' => now(), 'certificate_no' => 'AA-2026-00001',
        ]);

        return $candidate;
    }

    public function test_graduate_filter_shows_only_certified_candidates(): void
    {
        $admin = $this->userWithRole('super_admin');
        $grad = $this->graduate('grad@lolo.test');
        Candidate::factory()->create(['email' => 'plain@lolo.test']);

        $response = $this->actingAs($admin)->get(route('candidates.index', ['graduate' => '1']));
        $response->assertOk()
            ->assertSee('grad@lolo.test')
            ->assertDontSee('plain@lolo.test');
    }

    public function test_graduate_badge_and_academy_section_render(): void
    {
        $admin = $this->userWithRole('super_admin');
        $grad = $this->graduate('grad@lolo.test');

        $this->actingAs($admin)->get(route('candidates.index'))
            ->assertOk()
            ->assertSee('bg-emerald-100'); // graduate badge renders on the row

        $this->actingAs($admin)->get(route('candidates.show', $grad))
            ->assertOk()
            ->assertSee('AA-2026-00001')
            ->assertSee('Course');
    }

    public function test_graduates_page_lists_only_certified(): void
    {
        $admin = $this->userWithRole('super_admin');
        $this->graduate('grad@lolo.test', 'general', 'CertifiedGrad');
        Candidate::factory()->create(['first_name' => 'PlainCand', 'email' => 'plain@lolo.test']);
        // Enrolled-but-not-certified stays hidden
        $course = Course::create(['title_ar' => 'ك', 'title_en' => 'C2', 'track' => 'sales', 'level' => 'beginner', 'status' => 'published', 'price' => 0]);
        $other = Candidate::factory()->create(['first_name' => 'StillLearning', 'email' => 'learning@lolo.test']);
        Enrollment::create(['candidate_id' => $other->id, 'course_id' => $course->id, 'status' => 'in_progress', 'enrolled_at' => now()]);

        $this->actingAs($admin)->get(route('graduates.index'))
            ->assertOk()
            ->assertSee('CertifiedGrad')
            ->assertDontSee('PlainCand')
            ->assertDontSee('StillLearning');
    }

    public function test_graduates_track_filter(): void
    {
        $admin = $this->userWithRole('super_admin');
        $this->graduate('sales-grad@lolo.test', 'sales', 'SalesGrad');
        $this->graduate('dev-grad@lolo.test', 'development', 'DevGrad');

        $this->actingAs($admin)->get(route('graduates.index', ['track' => 'sales']))
            ->assertOk()
            ->assertSee('SalesGrad')
            ->assertDontSee('DevGrad');
    }

    public function test_graduates_page_requires_candidates_permission(): void
    {
        // UserFactory auto-assigns recruiter — strip it so the user truly lacks candidates.view
        $instructor = $this->userWithRole('instructor');
        $instructor->syncRoles(['instructor']);

        $this->actingAs($instructor)->get(route('graduates.index'))->assertForbidden();
    }
}
