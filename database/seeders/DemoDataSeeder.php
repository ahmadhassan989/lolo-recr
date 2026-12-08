<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobOffer;
use App\Models\Project;
use App\Models\ProjectUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Curated demo data for client presentations.
 * Wipes business tables first so it can run on top of any previous data.
 * Run: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            \App\Models\CandidateLog::class,
            \App\Models\Attachment::class,
            \App\Models\Interview::class,
            \App\Models\Application::class,
            \App\Models\JobOffer::class,
            \App\Models\Candidate::class,
            \App\Models\Job::class,
            \App\Models\ProjectUser::class,
            \App\Models\Project::class,
        ] as $model) {
            $model::truncate();
        }
        Schema::enableForeignKeyConstraints();

        $admin = User::where('email', 'super_admin@lolo.test')->first() ?? User::first();
        $hr = User::where('email', 'hr@lolo.test')->first();
        $recruiter = User::where('email', 'recruiter@lolo.test')->first();

        $projects = collect([
            ['title' => 'Amman Tech Hub — Engineering Expansion', 'department' => 'Engineering', 'location' => 'Amman', 'team_lead_id' => $hr?->id],
            ['title' => 'Retail Group — Sales & Marketing 2026', 'department' => 'Sales', 'location' => 'Dubai', 'team_lead_id' => $hr?->id],
            ['title' => 'Fintech Startup — Product Launch', 'department' => 'Product', 'location' => 'Remote', 'team_lead_id' => $admin->id],
        ])->map(fn ($p) => Project::factory()->create($p + ['status' => 'open', 'created_by' => $admin->id]));

        if ($recruiter) {
            ProjectUser::create(['project_id' => $projects[0]->id, 'user_id' => $recruiter->id, 'role' => 'recruiter']);
            ProjectUser::create(['project_id' => $projects[1]->id, 'user_id' => $recruiter->id, 'role' => 'recruiter']);
        }
        if ($hr) {
            ProjectUser::create(['project_id' => $projects[0]->id, 'user_id' => $hr->id, 'role' => 'hr']);
        }

        $jobs = collect([
            [
                'project' => 0, 'title' => 'Senior Laravel Developer', 'department' => 'Engineering',
                'location' => 'Amman — Hybrid', 'employment_type' => 'full_time',
                'salary_range' => '2,200–3,000 JOD',
                'skills' => 'PHP, Laravel, MySQL, Redis, Docker, REST',
                'description' => "Own our recruitment platform's backend: APIs, integrations and reporting.\n\nYou'll work with a small senior team shipping features weekly.",
                'requirements' => "5+ years PHP/Laravel\nStrong MySQL and query optimization\nExperience with queues, events and caching\nFamiliarity with AI integrations is a plus",
                'deadline' => now()->addDays(25),
            ],
            [
                'project' => 0, 'title' => 'DevOps Engineer', 'department' => 'Engineering',
                'location' => 'Amman', 'employment_type' => 'full_time',
                'salary_range' => '2,000–2,800 JOD',
                'skills' => 'Linux, Docker, AWS, CI/CD, Nginx, Kubernetes',
                'description' => 'Maintain and scale our Cloudways/AWS infrastructure across staging and production.',
                'requirements' => "3+ years DevOps\nDocker + orchestration experience\nMonitoring, backups and incident response",
                'deadline' => now()->addDays(40),
            ],
            [
                'project' => 1, 'title' => 'Digital Marketing Specialist', 'department' => 'Marketing',
                'location' => 'Dubai', 'employment_type' => 'full_time',
                'salary_range' => '9,000–12,000 AED',
                'skills' => 'SEO, Google Ads, Analytics, Content Strategy',
                'description' => 'Drive acquisition campaigns for a regional retail group across paid and organic channels.',
                'requirements' => "3+ years digital marketing\nProven ROAS on paid campaigns\nArabic + English content skills",
                'deadline' => now()->addDays(18),
            ],
            [
                'project' => 1, 'title' => 'Sales Account Manager', 'department' => 'Sales',
                'location' => 'Dubai — On-site', 'employment_type' => 'full_time',
                'salary_range' => '8,000 AED + commission',
                'skills' => 'B2B Sales, CRM, Negotiation, Account Management',
                'description' => 'Own a portfolio of mid-market retail accounts; hunt new business and grow existing revenue.',
                'requirements' => "4+ years B2B sales\nCRM discipline (any tool)\nTrack record beating quota",
                'deadline' => now()->addDays(30),
            ],
            [
                'project' => 2, 'title' => 'Product Manager', 'department' => 'Product',
                'location' => 'Remote', 'employment_type' => 'contract',
                'salary_range' => '$4,000–5,500/mo',
                'skills' => 'Product Strategy, Roadmapping, Agile, Figma, SQL',
                'description' => 'Lead a fintech product from beta to public launch. Own the roadmap, work directly with founders.',
                'requirements' => "5+ years product management\nFintech or SaaS background preferred\nStrong written communication",
                'deadline' => now()->addDays(12),
            ],
            [
                'project' => 2, 'title' => 'UI/UX Designer', 'department' => 'Product',
                'location' => 'Remote', 'employment_type' => 'part_time',
                'salary_range' => '$35–50/hr',
                'skills' => 'Figma, Design Systems, Prototyping, User Research',
                'description' => 'Design flows and components for a mobile-first fintech product.',
                'requirements' => "Portfolio of shipped product work\nFigma expert\nDesign systems experience",
                'deadline' => now()->addDays(20),
            ],
        ])->map(fn ($j) => Job::create([
            'title' => $j['title'], 'department' => $j['department'], 'project_id' => $projects[$j['project']]->id,
            'location' => $j['location'], 'description' => $j['description'], 'requirements' => $j['requirements'],
            'skills' => $j['skills'], 'employment_type' => $j['employment_type'], 'salary_range' => $j['salary_range'],
            'deadline' => $j['deadline'], 'status' => 'open', 'created_by' => $admin->id,
        ]));

        $people = [
            ['Omar', 'Khalil', 'PHP, Laravel, MySQL, Redis, Docker, Vue, REST', 7, 'Engineering'],
            ['Sara', 'Nasser', 'PHP, Laravel, SQL, Git, JavaScript', 5, 'Engineering'],
            ['Layla', 'Haddad', 'Docker, Kubernetes, AWS, Linux, CI/CD', 4, 'Engineering'],
            ['Yousef', 'Abdallah', 'Docker, AWS, Nginx, Terraform', 3, 'Engineering'],
            ['Dana', 'Saleh', 'SEO, Google Ads, Analytics, Content Strategy, Meta Ads', 4, 'Marketing'],
            ['Rania', 'Freij', 'SEO, Content Strategy, Email Marketing', 2, 'Marketing'],
            ['Karim', 'Azar', 'B2B Sales, CRM, Negotiation, Account Management', 6, 'Sales'],
            ['Tala', 'Habib', 'B2B Sales, CRM, Lead Generation', 3, 'Sales'],
            ['Nadim', 'Barakat', 'Product Strategy, Roadmapping, Agile, Figma, SQL', 8, 'Product'],
            ['Hiba', 'Qassem', 'Product Strategy, Agile, User Research', 5, 'Product'],
            ['Mira', 'Awad', 'Figma, Design Systems, Prototyping, User Research', 4, 'Product'],
            ['Adam', 'Nash', 'Figma, Prototyping, Illustration', 2, 'Product'],
            ['Faris', 'Odeh', 'PHP, Symfony, MySQL, Docker', 6, 'Engineering'],
            ['Jana', 'Rizk', 'SEO, Analytics, Social Media', 3, 'Marketing'],
            ['Wael', 'Khoury', 'B2B Sales, Negotiation, Account Management, CRM', 9, 'Sales'],
        ];

        $sources = ['LinkedIn', 'Referral', 'Bayt.com', 'Company Website', 'Indeed'];
        $candidates = collect($people)->map(function ($p, $i) use ($sources, $admin) {
            return Candidate::factory()->create([
                'first_name' => $p[0], 'last_name' => $p[1],
                'email' => strtolower($p[0].'.'.$p[1].$i.'@example.com'),
                'phone' => '+9627'.str_pad((string) (90000000 + $i * 137), 8, '0', STR_PAD_LEFT),
                'skills' => $p[2], 'experience_years' => $p[3],
                'education_level' => fake()->randomElement(['Bachelor', 'Master']),
                'nationality' => fake()->randomElement(['Jordanian', 'Lebanese', 'Emirati', 'Egyptian']),
                'source' => $sources[$i % 5],
                'expected_salary' => fake()->numberBetween(1800, 5200),
                'availability_date' => now()->addDays(fake()->numberBetween(7, 45)),
                'rating' => fake()->numberBetween(2, 5),
                'status' => 'active',
                'created_by' => $admin->id,
            ]);
        });

        // Applications: distributed across the pipeline, newest first
        $plan = [
            [$people[0], 0, 'hired', -45], [$people[1], 0, 'offer', -9], [$people[2], 1, 'interview', -6],
            [$people[3], 1, 'screening', -4], [$people[4], 2, 'interview', -12], [$people[5], 2, 'rejected', -15],
            [$people[6], 3, 'offer', -5], [$people[7], 3, 'screening', -3], [$people[8], 4, 'interview', -7],
            [$people[9], 4, 'rejected', -20], [$people[10], 5, 'applied', -2], [$people[11], 5, 'applied', -1],
            [$people[12], 0, 'screening', -5], [$people[13], 2, 'applied', -3], [$people[14], 3, 'interview', -8],
            [$people[1], 4, 'rejected', -30], [$people[0], 3, 'hired', -60], [$people[7], 4, 'applied', -1],
        ];

        $applications = collect($plan)->map(function ($a) use ($candidates, $jobs, $admin) {
            $cand = $candidates->firstWhere('first_name', $a[0][0]);
            $job = $jobs[$a[1]];

            return Application::factory()->create([
                'candidate_id' => $cand->id,
                'job_id' => $job->id,
                'project_id' => $job->project_id,
                'status' => $a[2],
                'notes' => $a[2] === 'rejected' ? fake()->randomElement([
                    'Not enough seniority for this role.', 'Salary expectations above budget.',
                    'Weaker technical fit vs other candidates.',
                ]) : null,
                'updated_by' => $admin->id,
                'created_at' => now()->addDays($a[3]),
                'updated_at' => now()->addDays($a[3] + fake()->numberBetween(1, 4)),
            ]);
        });

        // Interviews — a few upcoming this week, two already scored
        $interviewJobs = [
            [$applications[2], 'technical', 2, 'pending', 'Randa (Engineering Lead)'],
            [$applications[4], 'hr', 1, 'pending', 'HR Team'],
            [$applications[6], 'final', 3, 'pending', 'CEO'],
            [$applications[8], 'technical', 4, 'pending', 'Product Team'],
            [$applications[14], 'hr', 0, 'pending', 'HR Team'],
            [$applications[4], 'technical', -4, 'passed', 'Randa (Engineering Lead)'],
            [$applications[8], 'hr', -8, 'passed', 'HR Team'],
            [$applications[5], 'hr', -14, 'failed', 'HR Team'],
        ];
        foreach ($interviewJobs as [$app, $type, $days, $result, $interviewer]) {
            $app->candidate->interviews()->create([
                'project_id' => $app->project_id,
                'interview_date' => now()->addDays($days)->setTime(fake()->randomElement([10, 11, 13, 14]), fake()->randomElement([0, 30])),
                'interviewer' => $interviewer, 'type' => $type, 'result' => $result,
                'notes' => $result === 'pending' ? null : fake()->sentence(8),
            ]);
        }

        // Offers — one accepted, one pending, one declined
        $offers = [
            [$applications[0], 'Senior Laravel Developer', 2800, 'JOD', 'accepted', -30],
            [$applications[1], 'Senior Laravel Developer', 2600, 'JOD', 'pending', -4],
            [$applications[6], 'Sales Account Manager', 8000, 'AED', 'pending', -3],
            [$applications[16], 'Sales Account Manager', 9500, 'AED', 'accepted', -45],
        ];
        foreach ($offers as [$app, $title, $salary, $cur, $status, $days]) {
            JobOffer::create([
                'candidate_id' => $app->candidate_id, 'project_id' => $app->project_id,
                'position_title' => $title, 'salary' => $salary, 'currency' => $cur,
                'start_date' => now()->addDays(30), 'contract_duration' => '12 months',
                'status' => $status, 'created_by' => $admin->id,
                'created_at' => now()->addDays($days),
            ]);
        }
    }
}
