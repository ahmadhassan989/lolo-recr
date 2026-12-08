<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateLog;
use App\Models\Job;
use App\Models\JobOffer;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class RecruitmentWorkflowTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->admin = $this->userWithRole('super_admin');
    }

    public function test_candidate_crud_and_validation(): void
    {
        $this->actingAs($this->admin)->post(route('candidates.store'), [
            'first_name' => 'João', 'last_name' => 'Silva', 'email' => 'joao@example.com',
        ])->assertRedirect(route('candidates.index'));

        $candidate = Candidate::where('email', 'joao@example.com')->firstOrFail();
        $this->assertSame('active', $candidate->status);

        $this->actingAs($this->admin)->post(route('candidates.store'), [
            'first_name' => 'Dup', 'last_name' => 'X', 'email' => 'joao@example.com',
        ])->assertSessionHasErrors('email');

        $this->actingAs($this->admin)->put(route('candidates.update', $candidate), [
            'first_name' => 'João', 'last_name' => 'Silva', 'email' => 'joao@example.com',
            'status' => 'blacklisted', 'rating' => 4,
        ])->assertRedirect(route('candidates.index'));
        $this->assertSame('blacklisted', $candidate->fresh()->status);

        $this->actingAs($this->admin)->put(route('candidates.update', $candidate), [
            'first_name' => 'João', 'last_name' => 'Silva', 'email' => 'joao@example.com', 'rating' => 9,
        ])->assertSessionHasErrors('rating');

        $this->actingAs($this->admin)->delete(route('candidates.destroy', $candidate))
            ->assertRedirect(route('candidates.index'));
        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);
    }

    public function test_candidate_index_filters(): void
    {
        Candidate::factory()->create(['first_name' => 'UniqueFindMe', 'status' => 'active', 'experience_years' => 10]);
        Candidate::factory()->create(['first_name' => 'HideMe', 'status' => 'archived', 'experience_years' => 1]);

        $this->actingAs($this->admin)->get(route('candidates.index', ['search' => 'UniqueFindMe']))
            ->assertOk()->assertSee('UniqueFindMe')->assertDontSee('HideMe');
        $this->actingAs($this->admin)->get(route('candidates.index', ['status' => 'archived']))
            ->assertOk()->assertSee('HideMe')->assertDontSee('UniqueFindMe');
        $this->actingAs($this->admin)->get(route('candidates.index', ['min_exp' => 5]))
            ->assertOk()->assertSee('UniqueFindMe')->assertDontSee('HideMe');
    }

    public function test_rating_and_tags_endpoints(): void
    {
        $candidate = Candidate::factory()->create();
        $tag = Tag::create(['name' => 'Priority']);

        $this->actingAs($this->admin)->post(route('candidates.rate', $candidate), ['rating' => 5])->assertRedirect();
        $this->assertSame(5, $candidate->fresh()->rating);

        $this->actingAs($this->admin)->post(route('candidates.rate', $candidate), ['rating' => 7])
            ->assertSessionHasErrors('rating');

        $this->actingAs($this->admin)->post(route('candidates.tags.update', $candidate), ['tags' => [$tag->id]])->assertRedirect();
        $this->assertTrue($candidate->fresh()->tags->contains($tag));

        $this->actingAs($this->admin)->post(route('candidates.tags.update', $candidate), ['tags' => []])->assertRedirect();
        $this->assertCount(0, $candidate->fresh()->tags);
    }

    public function test_attachment_upload_cv_parses_skills(): void
    {
        Storage::fake('public');
        $candidate = Candidate::factory()->create(['skills' => 'Excel', 'experience_years' => 0]);

        $file = UploadedFile::fake()->createWithContent('cv.txt', "PHP Laravel Docker\n10 years of experience\nBachelor");

        $this->actingAs($this->admin)->post(route('attachments.store', $candidate), [
            'file' => $file, 'type' => 'cv',
        ])->assertRedirect();

        $candidate->refresh();
        $this->assertStringContainsString('Php', $candidate->skills);
        $this->assertStringContainsString('Excel', $candidate->skills);
        $this->assertSame(10, $candidate->experience_years);
        $this->assertTrue(CandidateLog::where('candidate_id', $candidate->id)->where('action', 'Parsed CV')->exists());
    }

    public function test_attachment_download_and_delete(): void
    {
        Storage::fake('public');
        $candidate = Candidate::factory()->create();
        $path = UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf')->store('attachments', 'public');
        $attachment = $candidate->attachments()->create([
            'file_path' => $path, 'file_name' => 'doc.pdf', 'type' => 'other', 'uploaded_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('attachments.download', $attachment))->assertOk();
        $this->actingAs($this->admin)->delete(route('attachments.destroy', $attachment))->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_attachment_rejects_invalid_type(): void
    {
        Storage::fake('public');
        $candidate = Candidate::factory()->create();

        $this->actingAs($this->admin)->post(route('attachments.store', $candidate), [
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            'type' => 'secret',
        ])->assertSessionHasErrors('type');
    }

    public function test_interview_update_and_destroy(): void
    {
        Notification::fake();
        $candidate = Candidate::factory()->create();
        $interview = $candidate->interviews()->create([
            'interview_date' => now()->addDay(), 'interviewer' => 'HR', 'type' => 'hr', 'result' => 'pending',
        ]);

        $this->actingAs($this->admin)->put(route('interviews.update', $interview), [
            'interview_date' => now()->addDays(2)->format('Y-m-d H:i'),
            'interviewer' => 'Tech Lead', 'type' => 'technical', 'result' => 'passed',
        ])->assertRedirect();

        $interview->refresh();
        $this->assertSame('technical', $interview->type);
        $this->assertSame('passed', $interview->result);

        $this->actingAs($this->admin)->delete(route('interviews.destroy', $interview))->assertRedirect();
        $this->assertDatabaseMissing('interviews', ['id' => $interview->id]);
    }

    public function test_interview_validation_rejects_bad_enums(): void
    {
        Notification::fake();
        $candidate = Candidate::factory()->create();

        $this->actingAs($this->admin)->post(route('interviews.store', $candidate), [
            'interview_date' => 'not-a-date', 'type' => 'skype', 'result' => 'maybe',
        ])->assertSessionHasErrors(['interview_date', 'type', 'result']);
    }

    public function test_job_offer_lifecycle(): void
    {
        Notification::fake();
        $candidate = Candidate::factory()->create();
        $project = Project::factory()->create(['status' => 'open']);

        $response = $this->actingAs($this->admin)->post(route('job-offers.store'), [
            'candidate_id' => $candidate->id,
            'project_id' => $project->id,
            'position_title' => 'Dev',
            'salary' => 9000,
            'currency' => 'brl',
        ]);
        $offer = JobOffer::firstOrFail();
        $response->assertRedirect(route('job-offers.show', $offer));
        $this->assertSame('pending', $offer->status);
        $this->assertSame('BRL', $offer->currency);
        $this->assertSame($this->admin->id, $offer->created_by);
        $this->assertTrue(CandidateLog::where('candidate_id', $candidate->id)->where('action', 'Job offer created')->exists());

        $this->actingAs($this->admin)->put(route('job-offers.status', $offer), ['status' => 'accepted'])->assertRedirect();
        $this->assertSame('accepted', $offer->fresh()->status);

        $this->actingAs($this->admin)->put(route('job-offers.status', $offer), ['status' => 'bogus'])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin)->get(route('job-offers.show', $offer))->assertOk();
    }

    public function test_job_offer_requires_valid_candidate(): void
    {
        $this->actingAs($this->admin)->post(route('job-offers.store'), [
            'candidate_id' => 9999, 'position_title' => 'Dev', 'currency' => 'BRL',
        ])->assertSessionHasErrors('candidate_id');
    }

    public function test_jobs_crud(): void
    {
        $project = Project::factory()->create(['status' => 'open']);

        $this->actingAs($this->admin)->post(route('jobs.store'), [
            'title_ar' => 'Analyst', 'title_en' => 'Analyst', 'employment_type' => 'full_time', 'status' => 'open',
            'project_id' => $project->id,
        ])->assertRedirect();

        $job = Job::where('title_ar', 'Analyst')->firstOrFail();

        $this->actingAs($this->admin)->post(route('jobs.store'), [
            'title_ar' => 'Bad', 'title_en' => 'Bad', 'employment_type' => 'eternal', 'status' => 'open',
        ])->assertSessionHasErrors('employment_type');

        $this->actingAs($this->admin)->put(route('jobs.update', $job), [
            'title_ar' => 'Analyst II', 'title_en' => 'Analyst II', 'employment_type' => 'contract', 'status' => 'closed',
        ])->assertRedirect();
        $this->assertSame('closed', $job->fresh()->status);

        $this->actingAs($this->admin)->delete(route('jobs.destroy', $job))->assertRedirect();
        $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
    }

    public function test_application_index_filters(): void
    {
        $project = Project::factory()->create(['status' => 'open']);
        $a = Application::factory()->create(['status' => 'applied', 'project_id' => $project->id]);
        $b = Application::factory()->create(['status' => 'hired']);

        $this->actingAs($this->admin)->get(route('applications.index', ['status' => 'hired']))
            ->assertOk()->assertSee($b->candidate->first_name)->assertDontSee($a->candidate->first_name);
        $this->actingAs($this->admin)->get(route('applications.index', ['project_id' => $project->id]))
            ->assertOk()->assertSee($a->candidate->first_name)->assertDontSee($b->candidate->first_name);
        $this->actingAs($this->admin)->get(route('applications.index', ['search' => $b->candidate->email]))
            ->assertOk()->assertSee($b->candidate->first_name)->assertDontSee($a->candidate->first_name);
    }

    public function test_application_status_update_redirects_and_saves_notes(): void
    {
        $application = Application::factory()->create(['status' => 'applied']);

        $this->actingAs($this->admin)->patch(route('applications.updateStatus', $application), [
            'status' => 'interview', 'notes' => 'Moving forward',
        ])->assertRedirect(route('applications.show', $application));

        $application->refresh();
        $this->assertSame('interview', $application->status);
        $this->assertSame('Moving forward', $application->notes);
        $this->assertSame($this->admin->id, $application->updated_by);
    }
}
