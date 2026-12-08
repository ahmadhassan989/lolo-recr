<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Enrollment;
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
            \App\Models\QuizAttempt::class,
            \App\Models\QuizQuestion::class,
            \App\Models\Quiz::class,
            \App\Models\LessonProgress::class,
            \App\Models\Enrollment::class,
            \App\Models\Lesson::class,
            \App\Models\Course::class,
        ] as $model) {
            $model::truncate();
        }
        Schema::enableForeignKeyConstraints();

        $admin = User::where('email', 'super_admin@lolo.test')->first() ?? User::first();
        $hr = User::where('email', 'hr@lolo.test')->first();
        $recruiter = User::where('email', 'recruiter@lolo.test')->first();

        $projects = collect([
            [
                'title_ar' => 'مركز عمّان التقني — توسعة الفريق الهندسي', 'title_en' => 'Amman Tech Hub — Engineering Expansion',
                'department' => 'الهندسة', 'location_ar' => 'عمّان', 'location_en' => 'Amman', 'team_lead_id' => $hr?->id,
            ],
            [
                'title_ar' => 'مجموعة تجزئة — مبيعات وتسويق 2026', 'title_en' => 'Retail Group — Sales & Marketing 2026',
                'department' => 'المبيعات', 'location_ar' => 'دبي', 'location_en' => 'Dubai', 'team_lead_id' => $hr?->id,
            ],
            [
                'title_ar' => 'شركة فينتك ناشئة — إطلاق المنتج', 'title_en' => 'Fintech Startup — Product Launch',
                'department' => 'المنتج', 'location_ar' => 'عن بُعد', 'location_en' => 'Remote', 'team_lead_id' => $admin->id,
            ],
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
                'project' => 0, 'department' => 'الهندسة', 'employment_type' => 'full_time',
                'title_ar' => 'مطوّر Laravel أول', 'title_en' => 'Senior Laravel Developer',
                'location_ar' => 'عمّان — هجين', 'location_en' => 'Amman — Hybrid',
                'salary_range' => '2,200–3,000 JOD',
                'skills' => 'PHP, Laravel, MySQL, Redis, Docker, REST',
                'description_ar' => "قيّد على تطوير باك إند منصة التوظيف: الواجهات البرمجية، التكاملات والتقارير.\n\nستعمل مع فريق صغير من كبار المطورين يطلقون ميزات أسبوعياً.",
                'description_en' => "Own our recruitment platform's backend: APIs, integrations and reporting.\n\nYou'll work with a small senior team shipping features weekly.",
                'requirements_ar' => "+5 سنوات PHP/Laravel\nإتقان MySQL وتحسين الاستعلامات\nخبرة بالطوابير والأحداث والتخزين المؤقت\nالإلمام بتكاملات الذكاء الاصطناعي ميزة إضافية",
                'requirements_en' => "5+ years PHP/Laravel\nStrong MySQL and query optimization\nExperience with queues, events and caching\nFamiliarity with AI integrations is a plus",
                'deadline' => now()->addDays(25),
            ],
            [
                'project' => 0, 'department' => 'الهندسة', 'employment_type' => 'full_time',
                'title_ar' => 'مهندس DevOps', 'title_en' => 'DevOps Engineer',
                'location_ar' => 'عمّان', 'location_en' => 'Amman',
                'salary_range' => '2,000–2,800 JOD',
                'skills' => 'Linux, Docker, AWS, CI/CD, Nginx, Kubernetes',
                'description_ar' => 'حافظ على بنيتنا التحتية على Cloudways/AWS ووسّعها عبر بيئات التطوير والإنتاج.',
                'description_en' => 'Maintain and scale our Cloudways/AWS infrastructure across staging and production.',
                'requirements_ar' => "+3 سنوات DevOps\nخبرة Docker والأوركسترasiشن\nالمراقبة والنسخ الاحتياطي والاستجابة للحوادث",
                'requirements_en' => "3+ years DevOps\nDocker + orchestration experience\nMonitoring, backups and incident response",
                'deadline' => now()->addDays(40),
            ],
            [
                'project' => 1, 'department' => 'التسويق', 'employment_type' => 'full_time',
                'title_ar' => 'أخصائي تسويق رقمي', 'title_en' => 'Digital Marketing Specialist',
                'location_ar' => 'دبي', 'location_en' => 'Dubai',
                'salary_range' => '9,000–12,000 AED',
                'skills' => 'SEO, Google Ads, Analytics, Content Strategy',
                'description_ar' => 'قُد حملات الاستحواذ لمجموعة تجزئة إقليمية عبر القنوات المدفوعة والعضوية.',
                'description_en' => 'Drive acquisition campaigns for a regional retail group across paid and organic channels.',
                'requirements_ar' => "+3 سنوات تسويق رقمي\nسجل مُثبت في ROAS على الحملات المدفوعة\nمهارات محتوى بالعربية والإنجليزية",
                'requirements_en' => "3+ years digital marketing\nProven ROAS on paid campaigns\nArabic + English content skills",
                'deadline' => now()->addDays(18),
            ],
            [
                'project' => 1, 'department' => 'المبيعات', 'employment_type' => 'full_time',
                'title_ar' => 'مدير حسابات مبيعات', 'title_en' => 'Sales Account Manager',
                'location_ar' => 'دبي — من المكتب', 'location_en' => 'Dubai — On-site',
                'salary_range' => '8,000 AED + commission',
                'skills' => 'B2B Sales, CRM, Negotiation, Account Management',
                'description_ar' => 'أدر محفظة حسابات تجزئة متوسطة الحجم؛ اصطد أعمالاً جديدة ونمّي الإيرادات القائمة.',
                'description_en' => 'Own a portfolio of mid-market retail accounts; hunt new business and grow existing revenue.',
                'requirements_ar' => "+4 سنوات مبيعات B2B\nانضباط في استخدام CRM (أي أداة)\nسجل حافل بتحقيق الحصص",
                'requirements_en' => "4+ years B2B sales\nCRM discipline (any tool)\nTrack record beating quota",
                'deadline' => now()->addDays(30),
            ],
            [
                'project' => 2, 'department' => 'المنتج', 'employment_type' => 'contract',
                'title_ar' => 'مدير منتج', 'title_en' => 'Product Manager',
                'location_ar' => 'عن بُعد', 'location_en' => 'Remote',
                'salary_range' => '$4,000–5,500/mo',
                'skills' => 'Product Strategy, Roadmapping, Agile, Figma, SQL',
                'description_ar' => 'قُد منتج فينتك من النسخة التجريبية للإطلاق العام. امتلك خارطة الطريق واعمل مباشرة مع المؤسسين.',
                'description_en' => 'Lead a fintech product from beta to public launch. Own the roadmap, work directly with founders.',
                'requirements_ar' => "+5 سنوات إدارة منتجات\nخلفية فينتك أو SaaS مفضّلة\nتواصل كتابي قوي",
                'requirements_en' => "5+ years product management\nFintech or SaaS background preferred\nStrong written communication",
                'deadline' => now()->addDays(12),
            ],
            [
                'project' => 2, 'department' => 'المنتج', 'employment_type' => 'part_time',
                'title_ar' => 'مصمّم UI/UX', 'title_en' => 'UI/UX Designer',
                'location_ar' => 'عن بُعد', 'location_en' => 'Remote',
                'salary_range' => '$35–50/hr',
                'skills' => 'Figma, Design Systems, Prototyping, User Research',
                'description_ar' => 'صمّم تدفقات ومكوّنات لمنتج فينتك موجّه للموبايل أولاً.',
                'description_en' => 'Design flows and components for a mobile-first fintech product.',
                'requirements_ar' => "بورتفوليو أعمال منتجات مُطلقة\nخبير Figma\nخبرة بأنظمة التصميم",
                'requirements_en' => "Portfolio of shipped product work\nFigma expert\nDesign systems experience",
                'deadline' => now()->addDays(20),
            ],
        ])->map(fn ($j) => Job::create(collect($j)->except('project')->all() + [
            'project_id' => $projects[$j['project']]->id,
            'status' => 'open', 'created_by' => $admin->id,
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

        $this->seedAcademy($admin, $candidates);
    }

    /**
     * Arkan Academy demo: 3 published courses (one per track), each with
     * lessons + a final quiz, plus enrollments at every pipeline stage
     * including two certified graduates already in the hiring pool.
     */
    protected function seedAcademy(User $admin, $candidates): void
    {
        $mk = function (array $c, array $lessons, array $quiz) use ($admin) {
            $course = \App\Models\Course::create($c + ['status' => 'published', 'created_by' => $admin->id]);
            foreach ($lessons as $i => [$titleAr, $titleEn, $type, $mins, $preview]) {
                $course->lessons()->create([
                    'title_ar' => $titleAr, 'title_en' => $titleEn, 'type' => $type, 'duration_minutes' => $mins,
                    'position' => $i + 1, 'is_preview' => $preview,
                    'video_url' => $type === 'video' ? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' : null,
                    'content_ar' => $type !== 'video' ? 'محتوى الدرس النصي — شرح مفصّل بالعربية مع أمثلة من السوق الأردني والخليجي.' : 'ملاحظات الدرس — نسخة عربية.',
                    'content_en' => $type !== 'video' ? fake()->paragraphs(3, true) : fake()->sentence(12),
                ]);
            }
            $quizModel = $course->quizzes()->create(['title_ar' => $quiz['title_ar'], 'title_en' => $quiz['title_en'], 'pass_score' => $quiz['pass']]);
            foreach ($quiz['questions'] as $i => [$qAr, $qEn, $optsAr, $optsEn, $correct]) {
                $quizModel->questions()->create([
                    'question_ar' => $qAr, 'question_en' => $qEn,
                    'options_ar' => $optsAr, 'options_en' => $optsEn,
                    'correct_option' => $correct, 'position' => $i + 1,
                ]);
            }

            return $course;
        };

        $courses = collect([
            $mk([
                'title_ar' => 'أساسيات التطوير العقاري', 'title_en' => 'Real Estate Development Fundamentals',
                'track' => 'development', 'level' => 'beginner',
                'summary_ar' => 'من الأرض للتسليم: الجدوى، التراخيص، التمويل وتنفيذ المشاريع السكنية.',
                'summary_en' => 'Land to launch: feasibility, permits, financing and delivery of residential projects.',
                'description_ar' => "مدخل عملي لكيفية نشوء المشاريع العقارية وتمويلها وتنفيذها في الأردن والخليج.\n\nمصمّم للداخلين الجدد للقطاع — لا يتطلب خبرة تطوير سابقة.",
                'description_en' => "A practical introduction to how real estate projects are conceived, financed and delivered in Jordan and the Gulf.\n\nBuilt for people entering the industry — no prior development experience required.",
                'outcomes_ar' => "اقرأ دراسة جدوى وحدد مخاطرها\nافهم التراخيص والتنظيم ومسار الموافقات\nحلّل هيكل التمويل لأي مشروع\nتابع مشروعاً من شراء الأرض حتى التسليم",
                'outcomes_en' => "Read a feasibility study and spot its risks\nUnderstand permits, zoning and the approvals path\nBreak down a project's capital stack\nFollow a project from land purchase to handover",
                'skills' => 'Feasibility Analysis, Zoning & Permits, Capital Stack, Project Delivery',
                'instructor_name' => 'Eng. Sami Dajani', 'duration_weeks' => 6, 'price' => 0,
            ], [
                ['كيف تولد المشاريع العقارية', 'How real estate projects are born', 'video', 18, true],
                ['دراسات الجدوى التي تصمد أمام الواقع', 'Feasibility studies that survive contact with reality', 'video', 24, false],
                ['التنظيم والتراخيص والموافقات', 'Zoning, permits and approvals', 'text', 15, false],
                ['هياكل التمويل ورأس المال', 'Financing structures and the capital stack', 'video', 22, false],
                ['التسليم والتشغيل وما بعد الإطلاق', 'Delivery, handover and post-launch', 'text', 14, false],
            ], [
                'title_ar' => 'أساسيات التطوير — التقييم النهائي', 'title_en' => 'Development Fundamentals — Final Assessment', 'pass' => 70,
                'questions' => [
                    ['ما الهدف الأساسي من دراسة الجدوى؟', 'What is the primary purpose of a feasibility study?', ['تسويق المشروع', 'اختبار جدوى المشروع قبل ضخ رأس المال', 'تصميم المبنى', 'توظيف المقاولين'], ['To market the project', 'To test if a project is viable before committing capital', 'To design the building', 'To hire contractors'], 1],
                    ['ماذا يصف "هيكل رأس المال"؟', 'What does "capital stack" describe?', ['طوابق المبنى', 'طبقات التمويل في المشروع', 'جدول الإنشاء', 'استراتيجية البيع'], ['The floors of a building', 'The layers of financing in a project', 'The construction schedule', 'The sales strategy'], 1],
                    ['ما الذي يأتي عادةً أولاً في الجدول الزمني للتطوير؟', 'Which typically comes first in a development timeline?', ['الحملة التسويقية', 'التسليم', 'شراء الأرض ومراجعة التنظيم', 'إدارة المرافق'], ['Marketing campaign', 'Handover', 'Land acquisition and zoning review', 'Facility management'], 2],
                ],
            ]),
            $mk([
                'title_ar' => 'التسويق العقاري الذي يبيع', 'title_en' => 'Real Estate Marketing that Sells',
                'track' => 'marketing', 'level' => 'intermediate',
                'summary_ar' => 'سَوّق المشاريع بوضعية صحيحة، ولّد عملاء مؤهلين، ونفّذ إطلاقات تُحوّل.',
                'summary_en' => 'Position projects, generate qualified leads, and run launches that convert.',
                'description_ar' => 'برنامج تسويقي عملي مبني على إطلاقات حقيقية: الوضعية، القنوات، الميزانيات وتسليم العملاء للمبيعات.',
                'description_en' => 'A hands-on marketing program built around real launches: positioning, channels, budgets and lead handoff to sales.',
                'outcomes_ar' => "اكتب بيان وضعية لمشروع\nخطط ميزانية إطلاق عبر القنوات المدفوعة\nقِس جودة العملاء لا عددهم فقط\nابنِ تسليم التسويق للمبيعات",
                'outcomes_en' => "Write a positioning statement for a project\nPlan a launch budget across paid channels\nMeasure lead quality, not just volume\nBuild the marketing→sales handoff",
                'skills' => 'Positioning, Launch Planning, Lead Generation, Marketing Analytics',
                'instructor_name' => 'Lina Karam', 'duration_weeks' => 5, 'price' => 150,
            ], [
                ['الوضعية: لماذا تفشل معظم إعلانات المشاريع', 'Positioning: why most project ads fail', 'video', 20, true],
                ['خطة الإطلاق: القنوات وتوزيع الميزانية', 'The launch plan: channels and budget split', 'video', 26, false],
                ['محتوى يبيع عقارات لا لايكات', 'Content that sells property, not likes', 'text', 16, false],
                ['تأهيل العملاء والتسليم للمبيعات', 'Lead qualification and the sales handoff', 'video', 19, false],
            ], [
                'title_ar' => 'تقييم التسويق النهائي', 'title_en' => 'Marketing Final Assessment', 'pass' => 70,
                'questions' => [
                    ['بيان الوضعية الجيّد يحدد أساساً…', 'A good positioning statement primarily defines…', ['اللوقو والألوان', 'لمن المشروع ولماذا يتفوق', 'الإنفاق الإعلاني', 'المخططات الطابقية'], ['The logo and colors', 'Who the project is for and why it wins', 'The ad spend', 'The floor plans'], 1],
                    ['أهم مقياس للإطلاق هو…', 'The most important launch metric is…', ['الانطباعات', 'عملاء مؤهلون مسلَّمون للمبيعات', 'متابعو التواصل', 'زيارات الموقع'], ['Impressions', 'Qualified leads delivered to sales', 'Social followers', 'Website visits'], 1],
                ],
            ]),
            $mk([
                'title_ar' => 'ماستركلاس البيع العقاري', 'title_en' => 'Real Estate Sales Masterclass',
                'track' => 'sales', 'level' => 'beginner',
                'summary_ar' => 'التنقيب، الاكتشاف، معالجة الاعتراضات والإغلاق — مبني للبيع العقاري.',
                'summary_en' => 'Prospecting, discovery, objection handling and closing — built for property sales.',
                'description_ar' => 'من أول مكالمة لتوقيع العقد: دورة البيع الكاملة للعقارات على الخارطة والجاهزة.',
                'description_en' => 'From first call to signed contract: the complete sales motion for off-plan and ready properties.',
                'outcomes_ar' => "أجرِ مكالمة اكتشاف منظمة\nتعامل مع اعتراضات السعر والتوقيت\nاعرض خطط الدفع بثقة\nأغلق ووثّق الصفقة",
                'outcomes_en' => "Run a structured discovery call\nHandle price and timing objections\nPresent payment plans confidently\nClose and document the sale",
                'skills' => 'Discovery Calls, Objection Handling, Negotiation, Closing, CRM',
                'instructor_name' => 'Karim Azar', 'duration_weeks' => 4, 'price' => 0,
            ], [
                ['دورة البيع: من العميل المحتمل للتوقيع', 'The sales motion: from lead to signature', 'video', 17, true],
                ['مكالمات اكتشاف تكشف الدافع الحقيقي', 'Discovery calls that uncover real motivation', 'video', 21, false],
                ['معالجة الاعتراضات: السعر، التوقيت، الثقة', 'Objection handling: price, timing, trust', 'video', 23, false],
                ['خطط الدفع ومحادثات التمويل', 'Payment plans and financing conversations', 'text', 14, false],
                ['الإغلاق والعقود والتسليم لما بعد البيع', 'Closing, contracts and handover to after-sales', 'video', 18, false],
            ], [
                'title_ar' => 'ماستركلاس البيع — التقييم النهائي', 'title_en' => 'Sales Masterclass — Final Assessment', 'pass' => 70,
                'questions' => [
                    ['هدف مكالمة الاكتشاف هو…', 'The goal of a discovery call is to…', ['عرض ميزات العقار', 'فهم دوافع المشتري وقيوده', 'إغلاق الصفقة', 'مناقشة العمولات'], ['Pitch the property features', 'Understand the buyer\'s motivation and constraints', 'Close the deal', 'Discuss commissions'], 1],
                    ['عندما يقول المشتري "غالي جداً" أفضل خطوة أولى…', 'When a buyer says "it\'s too expensive", the best first move is…', ['عرض خصم', 'سؤاله بماذا يقارنه', 'إنهاء المكالمة', 'إرسال بروشور'], ['Offer a discount', 'Ask what they\'re comparing it against', 'End the call', 'Send a brochure'], 1],
                    ['تُغلق الصفقة رسمياً عندما…', 'A sale is officially closed when…', ['يعجب المشتري بالعقار', 'يُوقَّع العقد ويُوثَّق', 'تتم المعاينة', 'يُعرض السعر'], ['The buyer likes the property', 'The contract is signed and documented', 'The viewing is done', 'The price is quoted'], 1],
                ],
            ]),
        ]);

        // Demo instructor account (login: instructor@lolo.test / password)
        // Owns the first two courses — full self-service via /instructor.
        $instructorUser = User::firstOrCreate(
            ['email' => 'instructor@lolo.test'],
            ['name' => 'Eng. Sami Dajani', 'password' => bcrypt('password'), 'email_verified_at' => now()]
        );
        $instructorUser->assignRole('instructor');
        $courses[0]->update(['instructor_id' => $instructorUser->id]);
        $courses[1]->update(['instructor_id' => $instructorUser->id]);

        // Demo student account (login: student@lolo.test / password)
        \Spatie\Permission\Models\Role::findOrCreate('student', 'web');
        $studentUser = User::firstOrCreate(
            ['email' => 'student@lolo.test'],
            ['name' => 'Ahmad Saleh', 'password' => bcrypt('password'), 'email_verified_at' => now()]
        );
        $studentUser->assignRole('student');
        $studentCand = Candidate::factory()->create([
            'first_name' => 'Ahmad', 'last_name' => 'Saleh',
            'email' => 'student@lolo.test', 'source' => 'Arkan Academy',
            'skills' => 'Communication, Excel', 'user_id' => $studentUser->id,
            'created_by' => $admin->id,
        ]);

        // Student mid-course: 3/5 lessons done, quiz not yet passed
        $en1 = Enrollment::create(['candidate_id' => $studentCand->id, 'course_id' => $courses[2]->id, 'status' => 'enrolled', 'enrolled_at' => now()->subDays(6)]);
        foreach ($courses[2]->lessons->take(3) as $lesson) {
            $en1->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()->subDays(fake()->numberBetween(1, 5))]);
        }
        $en1->recalcProgress();

        // Applied — waiting for approval
        $appliedCand = $candidates->firstWhere('first_name', 'Mira');
        Enrollment::create(['candidate_id' => $appliedCand->id, 'course_id' => $courses[1]->id, 'status' => 'applied']);

        // Two certified graduates — now in the talent pool
        foreach ([[$candidates->firstWhere('first_name', 'Dana'), 1, 82], [$candidates->firstWhere('first_name', 'Tala'), 2, 90]] as [$cand, $ci, $grade]) {
            $course = $courses[$ci];
            $en = Enrollment::create([
                'candidate_id' => $cand->id, 'course_id' => $course->id, 'status' => 'enrolled',
                'enrolled_at' => now()->subDays(40),
                // paid course → recorded offline payment
                'amount_paid' => (float) $course->price > 0 ? $course->price : null,
                'payment_method' => (float) $course->price > 0 ? 'cliq' : null,
                'paid_at' => (float) $course->price > 0 ? now()->subDays(41) : null,
                'payment_note' => (float) $course->price > 0 ? 'CliQ transfer to Arkan account' : null,
            ]);
            foreach ($course->lessons as $lesson) {
                $en->lessonProgress()->create(['lesson_id' => $lesson->id, 'completed_at' => now()->subDays(fake()->numberBetween(8, 30))]);
            }
            $en->recalcProgress();
            foreach ($course->quizzes as $quiz) {
                $en->quizAttempts()->create(['quiz_id' => $quiz->id, 'score' => $grade, 'passed' => true, 'attempted_at' => now()->subDays(7)]);
            }
            $en->refresh();
            $en->certify($admin->id);
        }

        // Cohorts — current intake (limited seats) + upcoming
        $salesCourse = $courses[2];
        $janIntake = $salesCourse->cohorts()->create([
            'name_ar' => 'دفعة كانون الثاني 2026', 'name_en' => 'January 2026 intake',
            'starts_at' => now()->subWeek(), 'ends_at' => now()->addWeeks(3), 'capacity' => 20,
        ]);
        $salesCourse->cohorts()->create([
            'name_ar' => 'دفعة آذار 2026', 'name_en' => 'March 2026 intake',
            'starts_at' => now()->addMonths(2), 'ends_at' => now()->addMonths(3), 'capacity' => 20,
        ]);
        $en1->update(['cohort_id' => $janIntake->id]);

        // Live sessions — one past (attended), two upcoming
        $past = $salesCourse->sessions()->create([
            'title_ar' => 'انطلاقة — البايبلاين والأهداف', 'title_en' => 'Kickoff — pipeline & goals',
            'session_at' => now()->subDays(10)->setTime(18, 0),
            'duration_minutes' => 60, 'instructor' => 'Karim Azar', 'meeting_url' => 'https://meet.google.com/arkan-sales-00',
        ]);
        $salesCourse->sessions()->create([
            'title_ar' => 'ورشة تفاوض صفقات مباشرة', 'title_en' => 'Live deal negotiation workshop',
            'session_at' => now()->addDays(4)->setTime(18, 0),
            'duration_minutes' => 90, 'instructor' => 'Karim Azar', 'meeting_url' => 'https://meet.google.com/arkan-sales-01',
        ]);
        $courses[1]->sessions()->create([
            'title_ar' => 'تشريح حملات — إطلاقات الربع الرابع', 'title_en' => 'Campaign teardown — Q4 launches',
            'session_at' => now()->addDays(2)->setTime(17, 0),
            'duration_minutes' => 75, 'instructor' => 'Lina Karam',
            'location_ar' => 'مقر أركان، عمّان', 'location_en' => 'Arkan HQ, Amman',
        ]);

        // roster rows: student attended the past session
        $past->attendance()->create(['enrollment_id' => $en1->id, 'attended' => true]);
    }
}
