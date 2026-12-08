<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_thanks_page_is_reachable(): void
    {
        $this->get(route('careers.thanks'))->assertOk()->assertSee('Application received');
    }

    public function test_tracking_finds_application_by_email_and_reference(): void
    {
        $candidate = Candidate::factory()->create(['email' => 'seeker@example.com']);
        $job = Job::factory()->create(['status' => 'open']);
        $application = Application::factory()->create([
            'candidate_id' => $candidate->id,
            'job_id' => $job->id,
            'project_id' => $job->project_id,
            'status' => 'screening',
        ]);

        $this->post(route('careers.track.submit'), [
            'email' => 'seeker@example.com',
            'reference' => (string) $application->id,
        ])->assertOk()->assertSee('Under review')->assertSee($job->title);
    }

    public function test_tracking_rejects_wrong_email_or_reference(): void
    {
        $candidate = Candidate::factory()->create(['email' => 'real@example.com']);
        $application = Application::factory()->create(['candidate_id' => $candidate->id]);

        $this->post(route('careers.track.submit'), [
            'email' => 'other@example.com',
            'reference' => (string) $application->id,
        ])->assertOk()->assertViewHas('lookupFailed', true);

        $this->post(route('careers.track.submit'), [
            'email' => 'real@example.com',
            'reference' => '99999',
        ])->assertOk()->assertViewHas('lookupFailed', true);
    }
}
