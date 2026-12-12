<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\LearningProgressService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LearningProgressIntegrityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_large_course_needs_every_lesson_before_certificate_and_reward(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0, 'password' => 'SecurePassword123']);
        $course = Course::create(['title' => 'Full curriculum', 'description' => 'Many lessons', 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $lessons = [];
        for ($position = 1; $position <= 200; $position++) {
            $lessons[] = ['course_id' => $course->id, 'title' => 'Lesson '.$position, 'type' => 'article', 'position' => $position, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('lessons')->insert($lessons);
        $ids = $course->lessons()->orderBy('position')->pluck('id');
        DB::table('lesson_progress')->insert($ids->take(198)->map(fn ($id) => ['user_id' => $student->id, 'lesson_id' => $id, 'completed_at' => now(), 'created_at' => now(), 'updated_at' => now()])->all());
        $token = $this->postJson('/api/v1/auth/token', ['identity' => $student->email, 'password' => 'SecurePassword123'])->json('token');
        $this->withToken($token)->postJson('/api/v1/courses/'.$course->slug.'/lessons/'.$ids[198].'/complete')->assertOk()->assertJsonPath('data.progress', 99)->assertJsonPath('data.completed_at', null);
        $enrollment = $student->enrollments()->first();
        $this->actingAs($student)->get(route('workspace.certificate', $enrollment))->assertForbidden();
        $this->assertSame(0, $student->refresh()->points);
        $this->post(route('learning.complete', [$course, $ids[199]]))->assertSessionHasNoErrors();
        $this->get(route('workspace.certificate', $enrollment))->assertOk();
        $completedAt = $enrollment->refresh()->completed_at;
        $this->withToken($token)->postJson('/api/v1/courses/'.$course->slug.'/lessons/'.$ids[199].'/complete')->assertOk()->assertJsonPath('data.progress', 100);
        $this->assertSame(100, $student->refresh()->points);
        $this->assertTrue($completedAt->equalTo($enrollment->refresh()->completed_at));
        $this->assertSame(1, DB::table('reward_events')->where('user_id', $student->id)->where('source', 'course:'.$course->id)->count());
    }

    public function test_incomplete_progress_records_are_not_counted_and_can_be_completed(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = Course::create(['title' => 'Incomplete lesson', 'description' => 'Learning', 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'One lesson', 'type' => 'article']);
        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $lesson->id, 'completed_at' => null]);
        $service = app(LearningProgressService::class);
        $this->assertSame(0, $service->percentage($student, $course));
        $this->actingAs($student)->post(route('learning.complete', [$course, $lesson]))->assertSessionHasNoErrors();
        $this->assertSame(100, $service->percentage($student, $course));
        $this->assertSame(100, $student->refresh()->points);
    }

    public function test_package_completion_uses_same_reward_and_progress_rules(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = Course::create(['title' => 'Package course', 'description' => 'Learning', 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Package lesson', 'type' => 'article']);
        $this->actingAs($student)->postJson(route('package.statement', [$course, $lesson]), ['status' => 'completed'])->assertOk();
        $this->post(route('learning.complete', [$course, $lesson]))->assertSessionHasNoErrors();
        $this->assertSame(100, $student->refresh()->points);
        $this->assertEquals(100, $student->enrollments()->first()->progress);
    }
}
