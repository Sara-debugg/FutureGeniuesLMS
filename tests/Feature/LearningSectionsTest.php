<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LearningSectionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_learning_sections_only_show_their_own_content(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Organized course', 'description' => 'Learning', 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $video = Lesson::create(['course_id' => $course->id, 'title' => 'Watch Python', 'type' => 'video', 'external_url' => 'https://youtu.be/yuc3RQ5a6Jg']);
        Lesson::create(['course_id' => $course->id, 'title' => 'Build a guessing game', 'type' => 'article', 'learning_section' => 'projects']);
        Lesson::create(['course_id' => $course->id, 'title' => 'Interactive robot lab', 'type' => 'scorm']);
        Lesson::create(['course_id' => $course->id, 'title' => 'Read variables notes', 'type' => 'article']);
        $this->actingAs($student)->get(route('learning.section', [$course, 'videos']))->assertOk()->assertSee('Watch Python')->assertDontSee('Build a guessing game')->assertDontSee('Interactive robot lab')->assertDontSee('Read variables notes');
        $this->get(route('learning.section', [$course, 'projects']))->assertOk()->assertSee('Build a guessing game')->assertDontSee('Watch Python');
        $this->get(route('learning.section', [$course, 'labs']))->assertOk()->assertSee('Interactive robot lab')->assertDontSee('Build a guessing game');
        $this->get(route('learning.section', [$course, 'notes']))->assertOk()->assertSee('Read variables notes')->assertDontSee('Interactive robot lab');
        $this->get(route('learning.lesson', [$course, $video]))->assertOk()->assertSee('Video Lectures')->assertDontSee('Build a guessing game');
    }

    public function test_sections_enforce_entitlements_and_invalid_section_is_not_found(): void
    {
        $course = Course::create(['title' => 'Private course', 'description' => 'Learning', 'price' => 3500, 'is_published' => true]);
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->get(route('learning.section', [$course, 'videos']))->assertForbidden();
        $this->get(route('learning.section', [$course, 'anything']))->assertNotFound();
    }

    public function test_teacher_can_assign_and_change_a_lesson_section(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $course = Course::create(['title' => 'Teacher course', 'description' => 'Learning', 'instructor_id' => $teacher->id]);
        $data = ['title' => 'Mini project', 'type' => 'article', 'duration_minutes' => 10, 'learning_section' => 'projects'];
        $this->actingAs($teacher)->post(route('studio.lessons.store', $course), $data)->assertSessionHasNoErrors();
        $lesson = $course->lessons()->first();
        $this->assertSame('projects', $lesson->learning_section);
        $data['learning_section'] = 'labs';
        $this->put(route('studio.lessons.update', [$course, $lesson]), $data)->assertSessionHasNoErrors();
        $this->assertSame('labs', $lesson->refresh()->learning_section);
        $data['learning_section'] = 'invalid';
        $this->put(route('studio.lessons.update', [$course, $lesson]), $data)->assertSessionHasErrors('learning_section');
    }
}
