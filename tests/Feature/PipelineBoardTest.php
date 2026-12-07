<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PipelineBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_board_groups_applications_by_status(): void
    {
        $user = $this->adminUser();
        $job = Job::factory()->create(['status' => 'open']);
        $applied = Application::factory()->create(['job_id' => $job->id, 'project_id' => $job->project_id, 'status' => 'applied']);
        $hired = Application::factory()->create(['job_id' => $job->id, 'project_id' => $job->project_id, 'status' => 'hired']);

        $response = $this->actingAs($user)->get(route('applications.board'));

        $response->assertOk();
        $response->assertSee('data-status="applied"', false);
        $response->assertSee('data-status="hired"', false);
        $response->assertSee($applied->candidate->first_name);
        $response->assertSee($hired->candidate->first_name);
    }

    public function test_status_update_accepts_json_for_board_drag(): void
    {
        $user = $this->adminUser();
        $job = Job::factory()->create(['status' => 'open']);
        $application = Application::factory()->create(['job_id' => $job->id, 'project_id' => $job->project_id, 'status' => 'applied']);

        $response = $this->actingAs($user)->patchJson(
            route('applications.updateStatus', $application),
            ['status' => 'screening']
        );

        $response->assertOk()->assertJson(['id' => $application->id, 'status' => 'screening']);
        $this->assertSame('screening', $application->fresh()->status);
        $this->assertSame($user->id, $application->fresh()->updated_by);
    }

    public function test_status_update_rejects_invalid_status(): void
    {
        $user = $this->adminUser();
        $application = Application::factory()->create(['status' => 'applied']);

        $this->actingAs($user)->patchJson(
            route('applications.updateStatus', $application),
            ['status' => 'skipped']
        )->assertUnprocessable();

        $this->assertSame('applied', $application->fresh()->status);
    }
}
