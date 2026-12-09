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

    private function graduate(string $email): Candidate
    {
        $course = Course::create([
            'title_ar' => 'كورس', 'title_en' => 'Course',
            'track' => 'general', 'level' => 'beginner',
            'status' => 'published', 'price' => 0,
        ]);
        $candidate = Candidate::factory()->create(['email' => $email]);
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
}
