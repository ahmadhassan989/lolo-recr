<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->admin = $this->userWithRole('super_admin');
    }

    public function test_dashboard_stats_count_correctly(): void
    {
        $project = Project::factory()->create(['status' => 'open']);
        Project::factory()->create(['status' => 'closed']);
        $candidate = Candidate::factory()->create();
        Application::factory()->create(['candidate_id' => $candidate->id, 'project_id' => $project->id, 'status' => 'hired']);
        Application::factory()->create(['project_id' => $project->id, 'status' => 'applied']);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();
        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['candidates']);
        $this->assertSame(1, $stats['open_projects']);
        $this->assertSame(2, $stats['applications']);
        $this->assertSame(1, $stats['hired']);
    }

    public function test_dashboard_respects_date_filter(): void
    {
        Candidate::factory()->create(['created_at' => now()->subMonths(3)]);
        Candidate::factory()->create(['created_at' => now()]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', [
            'from' => now()->subDays(7)->toDateString(),
        ]));
        $this->assertSame(1, $response->viewData('stats')['candidates']);
    }

    public function test_dashboard_shows_funnel_needs_action_and_chart(): void
    {
        $project = Project::factory()->create(['status' => 'open']);
        $staleApp = Application::factory()->create([
            'project_id' => $project->id, 'status' => 'interview',
            'updated_at' => now()->subDays(10),
        ]);
        $freshApp = Application::factory()->create(['project_id' => $project->id, 'status' => 'applied']);
        $candidate = Candidate::factory()->create();
        $candidate->interviews()->create([
            'project_id' => $project->id, 'interview_date' => now()->addDays(2),
            'interviewer' => 'HR', 'type' => 'technical', 'result' => 'pending',
        ]);
        \App\Models\JobOffer::create([
            'candidate_id' => $candidate->id, 'project_id' => $project->id,
            'position_title' => 'Dev', 'currency' => 'BRL', 'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('funnel')['interview']);
        $this->assertTrue(collect($response->viewData('stale'))->contains('id', $staleApp->id));
        $this->assertFalse(collect($response->viewData('stale'))->contains('id', $freshApp->id));
        $this->assertCount(1, $response->viewData('upcoming'));
        $this->assertCount(1, $response->viewData('pendingOffers'));
        $this->assertCount(12, $response->viewData('chart'));
    }

    public function test_analytics_page_renders(): void
    {
        Candidate::factory()->count(3)->create();
        Application::factory()->create(['status' => 'hired']);

        $this->actingAs($this->admin)->get(route('admin.analytics'))->assertOk();
    }

    public function test_csv_exports_stream_data(): void
    {
        Candidate::factory()->create(['skills' => 'PHP, Laravel']);
        Candidate::factory()->create(['skills' => 'php, excel']);
        $candidate = Candidate::factory()->create();
        $candidate->interviews()->create([
            'interview_date' => now(), 'interviewer' => 'HR', 'type' => 'hr', 'result' => 'passed',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.candidates'));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Month,Total', $response->streamedContent());

        $response = $this->actingAs($this->admin)->get(route('admin.reports.skills'));
        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Skill,Count', $content);
        $this->assertStringContainsString('Php,2', $content);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.interviews'));
        $response->assertOk();
        $this->assertStringContainsString('passed,1', $response->streamedContent());
    }

    public function test_recruiter_performance_report(): void
    {
        $recruiter = $this->userWithRole('recruiter');
        $candidate = Candidate::factory()->create(['created_by' => $recruiter->id]);
        Application::factory()->create(['candidate_id' => $candidate->id, 'status' => 'hired']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.recruiters'));
        $response->assertOk();
        $performance = collect($response->viewData('performance'));
        $row = $performance->firstWhere('id', $recruiter->id);
        $this->assertSame(1, $row['added']);
        $this->assertSame(1, $row['hired']);
        $this->assertSame(100.0, $row['conversion']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.recruiters.export'));
        $response->assertOk();
        $this->assertStringContainsString($recruiter->name, $response->streamedContent());
    }

    public function test_user_management_creates_user_with_role_and_limit(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New Recruiter',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'recruiter',
            'max_projects' => 3,
        ])->assertRedirect();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('recruiter'));
        $this->assertSame(3, $user->projectLimit->max_projects);
    }

    public function test_project_limit_blocks_creation(): void
    {
        $hr = $this->userWithRole('hr');
        $hr->projectLimit()->create(['max_projects' => 1]);
        Project::factory()->create(['created_by' => $hr->id]);

        $this->actingAs($hr)->get(route('projects.create'))->assertForbidden();
    }

    public function test_project_team_update_assigns_members_and_lead(): void
    {
        $project = Project::factory()->create(['status' => 'open']);
        $member = User::factory()->create();
        $lead = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.project-teams.update', $project), [
            'members' => [
                ['user_id' => $member->id, 'role' => 'recruiter'],
                ['user_id' => $lead->id, 'role' => 'hr'],
            ],
            'team_lead_id' => $lead->id,
        ])->assertRedirect(route('admin.project-teams.edit', $project));

        $this->assertSame($lead->id, $project->fresh()->team_lead_id);
        $this->assertTrue($member->projectsAssigned->contains($project));
    }

    public function test_project_team_lead_must_be_a_member(): void
    {
        $project = Project::factory()->create(['status' => 'open']);
        $outsider = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.project-teams.update', $project), [
            'members' => [],
            'team_lead_id' => $outsider->id,
        ])->assertSessionHasErrors('team_lead_id');
    }

    public function test_roles_management(): void
    {
        $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'coordinator',
            'permissions' => ['projects.view', 'candidates.view'],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'coordinator')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('projects.view'));
        $this->assertFalse($role->hasPermissionTo('jobs.manage'));

        $this->actingAs($this->admin)->put(route('admin.roles.update', $role), [
            'permissions' => ['jobs.view'],
        ])->assertRedirect();
        $this->assertTrue($role->fresh()->hasPermissionTo('jobs.view'));
        $this->assertFalse($role->fresh()->hasPermissionTo('candidates.view'));
    }

    public function test_admin_routes_reject_non_super_admin(): void
    {
        $hr = $this->userWithRole('hr');

        $this->actingAs($hr)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.project-teams.index'))->assertForbidden();
    }
}
