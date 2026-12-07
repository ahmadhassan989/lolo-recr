<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterviewsCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    protected function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_calendar_shows_interviews_for_the_month(): void
    {
        $user = $this->adminUser();
        $candidate = Candidate::factory()->create(['first_name' => 'Nadim']);
        $project = Project::factory()->create();

        Interview::create([
            'candidate_id' => $candidate->id,
            'project_id' => $project->id,
            'interview_date' => now()->startOfMonth()->addDays(4)->setHour(14),
            'type' => 'technical',
            'result' => 'pending',
        ]);
        Interview::create([
            'candidate_id' => $candidate->id,
            'project_id' => $project->id,
            'interview_date' => now()->subMonths(3),
            'type' => 'hr',
            'result' => 'passed',
        ]);

        $this->actingAs($user)->get(route('interviews.calendar'))
            ->assertOk()
            ->assertSee('Nadim')
            ->assertSee('14:00')
            ->assertSee(now()->startOfMonth()->format('F Y'));

        $this->actingAs($user)->get(route('interviews.calendar', ['month' => now()->subMonths(2)->format('Y-m')]))
            ->assertOk()
            ->assertDontSee('Nadim');
    }

    public function test_invalid_month_param_falls_back_to_current(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('interviews.calendar', ['month' => 'not-a-month']))
            ->assertOk()
            ->assertSee(now()->format('F Y'));
    }
}
