<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LmsFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_each_role_can_render_its_dashboard(): void
    {
        foreach (['student', 'parent', 'instructor', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertViewIs('dashboard.'.$role);
        }
    }

    public function test_public_catalogue_and_course_detail_render_for_a_published_course(): void
    {
        $course = $this->createCourse();

        $this->get(route('courses'))
            ->assertSee($course->title);

        $this->get(route('courses.show', $course))
            ->assertSee($course->description);
    }

    public function test_paid_course_checkout_waits_for_verified_payment_before_enrollment(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->createCourse(['price' => 3500]);

        $this->actingAs($student)
            ->post(route('courses.enroll', $course))
            ->assertRedirect();

        $this->assertDatabaseMissing('enrollments', ['user_id' => $student->id, 'course_id' => $course->id]);
        $this->assertDatabaseHas('payments', ['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'pending']);
    }

    public function test_parent_is_forbidden_from_enrollment_and_student_learning_area(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $course = $this->createCourse();

        $this->actingAs($parent)
            ->post(route('courses.enroll', $course))
            ->assertForbidden();

        $this->actingAs($parent)
            ->get(route('learning.index'))
            ->assertForbidden();
    }

    public function test_completing_lessons_updates_progress_and_completion_state(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = $this->createCourse();
        $firstLesson = Lesson::create(['course_id' => $course->id, 'title' => 'First mission', 'type' => 'video', 'position' => 1, 'duration_minutes' => 10]);
        $secondLesson = Lesson::create(['course_id' => $course->id, 'title' => 'Second mission', 'type' => 'article', 'position' => 2, 'duration_minutes' => 10]);
        $student->courses()->attach($course->id, ['progress' => 0]);

        $this->actingAs($student)
            ->post(route('learning.complete', [$course, $firstLesson]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lesson_progress', ['user_id' => $student->id, 'lesson_id' => $firstLesson->id]);
        $this->assertDatabaseHas('enrollments', ['user_id' => $student->id, 'course_id' => $course->id, 'progress' => 50]);

        $this->actingAs($student)
            ->post(route('learning.complete', [$course, $secondLesson]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('enrollments', ['user_id' => $student->id, 'course_id' => $course->id, 'progress' => 100]);
        $this->assertSame(100, $student->refresh()->points);
    }

    public function test_passing_quiz_records_attempt_and_awards_points(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = $this->createCourse();
        $student->courses()->attach($course->id, ['progress' => 0]);
        $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Course check', 'passing_score' => 60]);
        $question = Question::create(['quiz_id' => $quiz->id, 'question' => 'Which answer is right?', 'type' => 'mcq', 'options' => ['a' => 'Correct', 'b' => 'Incorrect'], 'answer' => 'a']);

        $this->actingAs($student)
            ->post(route('learning.quiz.submit', [$course, $quiz]), ['answers' => [$question->id => 'a']])
            ->assertRedirect(route('learning.quiz', [$course, $quiz]));

        $this->assertDatabaseHas('quiz_attempts', ['user_id' => $student->id, 'quiz_id' => $quiz->id, 'score' => 100, 'passed' => 1]);
        $this->assertSame(25, $student->refresh()->points);
    }

    private function createCourse(array $attributes = []): Course
    {
        $instructor = User::factory()->create(['role' => 'instructor']);

        return Course::create(array_merge([
            'instructor_id' => $instructor->id,
            'title' => 'Creative Coding',
            'slug' => 'creative-coding',
            'description' => 'A practical coding course for young creators.',
            'category' => 'Coding',
            'age_group' => '8-12 years',
            'duration_weeks' => 6,
            'level' => 'Beginner',
            'price' => 0,
            'is_published' => true,
        ], $attributes));
    }
}
