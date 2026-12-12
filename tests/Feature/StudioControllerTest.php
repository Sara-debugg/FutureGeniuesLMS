<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StudioControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_creates_course_for_selected_instructor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $instructor = User::factory()->create(['role' => 'instructor']);

        $this->actingAs($admin)
            ->post(route('studio.courses.store'), $this->coursePayload(['instructor_id' => $instructor->id]))
            ->assertRedirect(route('studio.courses'));

        $this->assertDatabaseHas('courses', [
            'title' => 'Young Innovators',
            'instructor_id' => $instructor->id,
        ]);
    }

    public function test_admin_cannot_assign_a_student_as_course_instructor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)
            ->from(route('studio.courses'))
            ->post(route('studio.courses.store'), $this->coursePayload(['instructor_id' => $student->id]))
            ->assertRedirect(route('studio.courses'))
            ->assertSessionHasErrors('instructor_id');

        $this->assertDatabaseMissing('courses', ['title' => 'Young Innovators']);
    }

    public function test_instructor_is_forbidden_from_editing_another_instructors_course(): void
    {
        $courseOwner = User::factory()->create(['role' => 'instructor']);
        $otherInstructor = User::factory()->create(['role' => 'instructor']);
        $course = $this->createCourse($courseOwner);

        $this->actingAs($otherInstructor)
            ->get(route('studio.courses.edit', $course))
            ->assertForbidden();
    }

    public function test_admin_cannot_deactivate_or_demote_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->patch(route('admin.users.update', $admin), ['role' => 'student', 'is_active' => false])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('account');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
            'is_active' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function coursePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Young Innovators',
            'description' => 'A project-based technology course for young learners.',
            'category' => 'Coding',
            'age_group' => '8-12 years',
            'duration_weeks' => 6,
            'level' => 'Beginner',
            'price' => 0,
            'is_published' => true,
        ], $overrides);
    }

    private function createCourse(User $instructor): Course
    {
        return Course::create([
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
        ]);
    }
}
