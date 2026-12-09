<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AcademyLearningTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * Build a course with 2 lessons + a quiz (2 questions, pass 50%).
     * Returns [course, studentUser, enrollment].
     */
    private function enrolledStudent(): array
    {
        $course = Course::create([
            'title_ar' => 'Sales Basics', 'title_en' => 'Sales Basics', 'track' => 'sales', 'level' => 'beginner',
            'status' => 'published', 'skills' => 'Closing, CRM',
        ]);
        $l1 = $course->lessons()->create(['title_ar' => 'L1', 'title_en' => 'L1', 'type' => 'text', 'position' => 1]);
        $l2 = $course->lessons()->create(['title_ar' => 'L2', 'title_en' => 'L2', 'type' => 'video', 'position' => 2]);
        $quiz = $course->quizzes()->create(['title_ar' => 'Final', 'title_en' => 'Final', 'pass_score' => 50]);
        $quiz->questions()->create(['question_ar' => 'Q1', 'question_en' => 'Q1', 'options_ar' => ['a', 'b'], 'correct_option' => 1, 'position' => 1]);
        $quiz->questions()->create(['question_ar' => 'Q2', 'question_en' => 'Q2', 'options_ar' => ['a', 'b'], 'correct_option' => 0, 'position' => 2]);

        $user = $this->userWithRole('student');
        $candidate = Candidate::factory()->create(['email' => strtolower($user->email), 'user_id' => $user->id]);
        $enrollment = Enrollment::create([
            'candidate_id' => $candidate->id, 'course_id' => $course->id,
            'status' => 'enrolled', 'enrolled_at' => now(),
        ]);

        return [$course, $user, $enrollment, $l1, $l2, $quiz];
    }

    public function test_student_login_lands_on_learn_portal(): void
    {
        $user = $this->userWithRole('student');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('learn.index'));
    }

    public function test_student_sees_their_enrollments(): void
    {
        [$course, $user, $enrollment] = $this->enrolledStudent();

        $this->actingAs($user)->get(route('learn.index'))
            ->assertOk()->assertSee('Sales Basics');
    }

    public function test_completing_lessons_advances_progress_and_status(): void
    {
        [$course, $user, $enrollment, $l1, $l2] = $this->enrolledStudent();

        $this->actingAs($user)->post(route('learn.lesson.complete', [$enrollment, $l1]));
        $enrollment->refresh();
        $this->assertSame(50, $enrollment->progress);
        $this->assertSame('in_progress', $enrollment->status);

        $this->actingAs($user)->post(route('learn.lesson.complete', [$enrollment, $l2]));
        $enrollment->refresh();
        $this->assertSame(100, $enrollment->progress);
        $this->assertSame('completed', $enrollment->status);
    }

    public function test_quiz_grading_and_certification_bridge(): void
    {
        [$course, $user, $enrollment, $l1, $l2, $quiz] = $this->enrolledStudent();

        // Finish both lessons first
        $this->actingAs($user)->post(route('learn.lesson.complete', [$enrollment, $l1]));
        $this->actingAs($user)->post(route('learn.lesson.complete', [$enrollment, $l2]));

        // Fail the quiz (0%): answers flipped
        $this->actingAs($user)->post(route('learn.quiz.submit', [$enrollment, $quiz]), [
            'answers' => [$quiz->questions[0]->id => 0, $quiz->questions[1]->id => 1],
        ]);
        $enrollment->refresh();
        $this->assertNotSame('certified', $enrollment->status);
        $this->assertDatabaseHas('quiz_attempts', ['enrollment_id' => $enrollment->id, 'passed' => false]);
        $attempt = \App\Models\QuizAttempt::where('enrollment_id', $enrollment->id)->latest('id')->first();
        $this->assertSame(
            [(string) $quiz->questions[0]->id => 0, (string) $quiz->questions[1]->id => 1],
            collect($attempt->answers)->map(fn ($v) => (int) $v)->all()
        );

        // Pass the quiz (100%) → certification bridge fires
        $this->actingAs($user)->post(route('learn.quiz.submit', [$enrollment, $quiz]), [
            'answers' => [$quiz->questions[0]->id => 1, $quiz->questions[1]->id => 0],
        ]);

        $enrollment->refresh();
        $this->assertSame('certified', $enrollment->status);
        $this->assertNotNull($enrollment->certificate_no);
        $this->assertStringStartsWith('AA-', $enrollment->certificate_no);

        // The bridge: candidate tagged + skills merged + logged
        $candidate = $enrollment->candidate->refresh();
        $tagNames = $candidate->tags->pluck('name')->all();
        $this->assertContains('Graduate: Sales', $tagNames);
        $this->assertContains('Placement Ready', $tagNames);
        $this->assertStringContainsString('Closing', $candidate->skills);
        $this->assertStringContainsString('CRM', $candidate->skills);
        $this->assertDatabaseHas('candidate_logs', [
            'candidate_id' => $candidate->id,
            'action' => 'Graduated: Sales Basics',
        ]);
    }

    public function test_cannot_touch_other_students_enrollment(): void
    {
        [$course, $user, $enrollment, $l1] = $this->enrolledStudent();
        $other = $this->userWithRole('student');
        Candidate::factory()->create(['email' => strtolower($other->email), 'user_id' => $other->id]);

        $this->actingAs($other)->get(route('learn.course', $enrollment))->assertForbidden();
        $this->actingAs($other)->post(route('learn.lesson.complete', [$enrollment, $l1]))->assertForbidden();
    }

    public function test_guests_and_lessons_from_other_courses_are_blocked(): void
    {
        [$course, $user, $enrollment, $l1] = $this->enrolledStudent();

        $this->get(route('learn.index'))->assertRedirect(); // guests → login

        $otherCourse = Course::create(['title_ar' => 'Other', 'title_en' => 'Other', 'status' => 'published', 'track' => 'general']);
        $foreign = $otherCourse->lessons()->create(['title_ar' => 'F', 'title_en' => 'F', 'type' => 'text', 'position' => 1]);

        $this->actingAs($user)->post(route('learn.lesson.complete', [$enrollment, $foreign]))->assertNotFound();
    }
}
