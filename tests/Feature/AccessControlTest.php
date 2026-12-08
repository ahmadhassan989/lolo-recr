<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['/applications', '/candidates', '/jobs', '/projects', '/admin/dashboard', '/interviews/calendar'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_recruiter_sees_only_applications_from_assigned_projects(): void
    {
        $recruiter = $this->userWithRole('recruiter');
        $own = Project::factory()->create(['status' => 'open']);
        $other = Project::factory()->create(['status' => 'open']);
        $this->assignToProject($recruiter, $own);

        $ownApp = Application::factory()->create(['project_id' => $own->id]);
        $otherApp = Application::factory()->create(['project_id' => $other->id]);

        $response = $this->actingAs($recruiter)->get(route('applications.index'));
        $response->assertOk()
            ->assertSee($ownApp->candidate->first_name)
            ->assertDontSee($otherApp->candidate->first_name);

        $this->actingAs($recruiter)->get(route('applications.show', $ownApp))->assertOk();
        $this->actingAs($recruiter)->get(route('applications.show', $otherApp))->assertForbidden();
        $this->actingAs($recruiter)->patch(route('applications.updateStatus', $otherApp), ['status' => 'hired'])
            ->assertForbidden();
    }

    public function test_recruiter_with_no_assignments_sees_empty_lists(): void
    {
        $recruiter = $this->userWithRole('recruiter');
        Application::factory()->count(2)->create();
        Candidate::factory()->count(2)->create();

        $response = $this->actingAs($recruiter)->get(route('applications.index'));
        $response->assertOk();
        $this->assertCount(0, $response->viewData('applications'));
    }

    public function test_team_lead_gets_project_visibility_without_pivot(): void
    {
        $lead = $this->userWithRole('recruiter');
        $project = Project::factory()->create(['status' => 'open', 'team_lead_id' => $lead->id]);
        $app = Application::factory()->create(['project_id' => $project->id]);

        $this->actingAs($lead)->get(route('applications.show', $app))->assertOk();
    }

    public function test_recruiter_lacks_manage_permissions(): void
    {
        $recruiter = $this->userWithRole('recruiter');
        $candidate = Candidate::factory()->create();

        $this->actingAs($recruiter)->get(route('candidates.create'))->assertForbidden();
        $this->actingAs($recruiter)->delete(route('candidates.destroy', $candidate))->assertForbidden();
        $this->actingAs($recruiter)->get(route('jobs.create'))->assertForbidden();
        $this->actingAs($recruiter)->post(route('interviews.store', $candidate), [])->assertForbidden();
        $this->actingAs($recruiter)->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($recruiter)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($recruiter)->get(route('admin.reports.recruiters'))->assertForbidden();
    }

    public function test_hr_can_manage_but_is_scoped_to_assigned_projects(): void
    {
        $hr = $this->userWithRole('hr');
        $own = Project::factory()->create(['status' => 'open']);
        $other = Project::factory()->create(['status' => 'open']);
        $this->assignToProject($hr, $own, 'hr');

        $ownApp = Application::factory()->create(['project_id' => $own->id]);
        $otherApp = Application::factory()->create(['project_id' => $other->id]);

        $this->actingAs($hr)->get(route('jobs.index'))->assertOk();
        $this->actingAs($hr)->get(route('candidates.index'))->assertOk();
        $this->actingAs($hr)->get(route('applications.show', $ownApp))->assertOk();
        $this->actingAs($hr)->get(route('applications.show', $otherApp))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.analytics'))->assertOk();
        $this->actingAs($hr)->get(route('admin.reports.recruiters'))->assertOk();
    }

    public function test_super_admin_can_access_everything(): void
    {
        $admin = $this->userWithRole('super_admin');
        $app = Application::factory()->create();

        foreach ([
            route('applications.index'), route('applications.board'), route('applications.show', $app),
            route('candidates.index'), route('candidates.create'), route('jobs.index'),
            route('interviews.calendar'), route('job-offers.index'), route('admin.dashboard'),
            route('admin.analytics'), route('admin.users.index'), route('admin.roles.index'),
            route('admin.project-teams.index'), route('admin.reports.recruiters'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_job_offer_index_respects_project_scope(): void
    {
        $recruiter = $this->userWithRole('recruiter');
        $own = Project::factory()->create(['status' => 'open']);
        $other = Project::factory()->create(['status' => 'open']);
        $this->assignToProject($recruiter, $own);

        $ownOffer = \App\Models\JobOffer::create([
            'candidate_id' => Candidate::factory()->create(['first_name' => 'OwnCand', 'last_name' => 'X'])->id,
            'project_id' => $own->id, 'position_title' => 'A', 'currency' => 'BRL', 'status' => 'pending',
        ]);
        \App\Models\JobOffer::create([
            'candidate_id' => Candidate::factory()->create(['first_name' => 'OtherCand', 'last_name' => 'Y'])->id,
            'project_id' => $other->id, 'position_title' => 'B', 'currency' => 'BRL', 'status' => 'pending',
        ]);

        $response = $this->actingAs($recruiter)->get(route('job-offers.index'));
        $response->assertOk()->assertSee('OwnCand')->assertDontSee('OtherCand');
    }
}
