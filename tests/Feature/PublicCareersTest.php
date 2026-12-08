<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateLog;
use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class PublicCareersTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('public');
        Notification::fake();
    }

    protected function applyPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Souza',
            'email' => 'ana@example.com',
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ], $overrides);
    }

    public function test_careers_index_lists_only_open_jobs_before_deadline(): void
    {
        $open = Job::factory()->create(['status' => 'open', 'deadline' => now()->addDays(10), 'title_ar' => 'Visible Role', 'title_en' => 'Visible Role']);
        Job::factory()->create(['status' => 'closed', 'title_ar' => 'Closed Role', 'title_en' => 'Closed Role']);
        Job::factory()->create(['status' => 'draft', 'title_ar' => 'Draft Role', 'title_en' => 'Draft Role']);
        Job::factory()->create(['status' => 'open', 'deadline' => now()->subDay(), 'title_ar' => 'Expired Role', 'title_en' => 'Expired Role']);

        $response = $this->get(route('careers.index'));

        $response->assertOk()
            ->assertSee('Visible Role')
            ->assertDontSee('Closed Role')
            ->assertDontSee('Draft Role')
            ->assertDontSee('Expired Role');
    }

    public function test_careers_index_filters_by_search_department_and_type(): void
    {
        Job::factory()->create(['status' => 'open', 'title_ar' => 'PHP Developer', 'title_en' => 'PHP Developer', 'department' => 'Engineering', 'employment_type' => 'full_time']);
        Job::factory()->create(['status' => 'open', 'title_ar' => 'Sales Rep', 'title_en' => 'Sales Rep', 'department' => 'Sales', 'employment_type' => 'part_time']);

        $this->get(route('careers.index', ['q' => 'PHP']))->assertOk()
            ->assertSee('PHP Developer')->assertDontSee('Sales Rep');

        $this->get(route('careers.index', ['department' => 'Sales']))->assertOk()
            ->assertSee('Sales Rep')->assertDontSee('PHP Developer');

        $this->get(route('careers.index', ['type' => 'part_time']))->assertOk()
            ->assertSee('Sales Rep')->assertDontSee('PHP Developer');
    }

    public function test_closed_or_expired_job_pages_return_404(): void
    {
        $closed = Job::factory()->create(['status' => 'closed']);
        $expired = Job::factory()->create(['status' => 'open', 'deadline' => now()->subDays(2)]);

        foreach ([$closed, $expired] as $job) {
            $this->get(route('careers.show', $job))->assertNotFound();
            $this->get(route('careers.apply', $job))->assertNotFound();
            $this->post(route('careers.submit', $job), $this->applyPayload())->assertNotFound();
        }
    }

    public function test_job_with_deadline_today_is_still_public(): void
    {
        $job = Job::factory()->create(['status' => 'open', 'deadline' => now()->startOfDay()]);

        $this->get(route('careers.show', $job))->assertOk();
    }

    public function test_application_requires_valid_fields_and_resume(): void
    {
        $job = Job::factory()->create(['status' => 'open']);

        $this->post(route('careers.submit', $job), [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'resume']);
        $this->post(route('careers.submit', $job), $this->applyPayload(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');
        $this->post(route('careers.submit', $job), $this->applyPayload([
            'resume' => UploadedFile::fake()->create('cv.exe', 10, 'application/x-msdownload'),
        ]))->assertSessionHasErrors('resume');
        $this->post(route('careers.submit', $job), $this->applyPayload([
            'resume' => UploadedFile::fake()->create('cv.pdf', 6000, 'application/pdf'),
        ]))->assertSessionHasErrors('resume');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_application_stores_resume_and_writes_candidate_log(): void
    {
        $job = Job::factory()->create(['status' => 'open', 'title_ar' => 'Engineer', 'title_en' => 'Engineer']);

        $this->post(route('careers.submit', $job), $this->applyPayload(['email' => 'ANA@Example.com']))->assertRedirect(route('careers.thanks'));

        $candidate = Candidate::where('email', 'ana@example.com')->firstOrFail();
        Storage::disk('public')->assertExists($candidate->cv_file);
        $this->assertDatabaseHas('applications', ['candidate_id' => $candidate->id, 'job_id' => $job->id, 'status' => 'applied']);
        $this->assertTrue(CandidateLog::where('candidate_id', $candidate->id)->where('action', 'Applied for Engineer')->exists());
    }

    public function test_existing_candidate_is_updated_and_reused_across_jobs(): void
    {
        $jobA = Job::factory()->create(['status' => 'open']);
        $jobB = Job::factory()->create(['status' => 'open']);
        $candidate = Candidate::factory()->create(['email' => 'ana@example.com', 'first_name' => 'Old', 'phone' => '111']);

        $this->post(route('careers.submit', $jobA), $this->applyPayload(['first_name' => 'Ana', 'phone' => '222']));
        $this->post(route('careers.submit', $jobB), $this->applyPayload(['first_name' => 'Ana']));

        $this->assertSame(1, Candidate::where('email', 'ana@example.com')->count());
        $candidate->refresh();
        $this->assertSame('Ana', $candidate->first_name);
        $this->assertSame('222', $candidate->phone);
        $this->assertSame(2, Application::where('candidate_id', $candidate->id)->count());
    }

    public function test_careers_page_supports_arabic_locale(): void
    {
        Job::factory()->create(['status' => 'open']);

        $response = $this->get(route('careers.index', ['lang' => 'ar']));
        $response->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('انضم إلى فريقنا');

        $this->get(route('careers.index'))->assertOk()
            ->assertSee('dir="rtl"', false);
    }

    public function test_track_lookup_handles_non_numeric_reference(): void
    {
        $response = $this->post(route('careers.track.submit'), [
            'email' => 'ana@example.com',
            'reference' => '#abc',
        ]);

        $response->assertOk()->assertViewHas('lookupFailed', true);
    }

    public function test_track_lookup_accepts_padded_reference(): void
    {
        $job = Job::factory()->create(['status' => 'open']);
        $this->post(route('careers.submit', $job), $this->applyPayload());
        $application = Application::firstOrFail();

        $this->post(route('careers.track.submit'), [
            'email' => 'ana@example.com',
            'reference' => '#'.str_pad($application->id, 4, '0', STR_PAD_LEFT),
        ])->assertOk()->assertViewHas('lookupFailed', false);
    }
}
