<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\RepairMissingLectureSourcesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MessagingAndStudioUiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function message(User $sender, User $recipient, string $body = 'A new message'): int
    {
        return DB::table('direct_messages')->insertGetId(['sender_id' => $sender->id, 'recipient_id' => $recipient->id, 'body' => $body, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_received_message_has_reply_and_reply_preserves_context_and_unread_count(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $id = $this->message($admin, $student, 'How is your project going?');
        $this->actingAs($student)->get(route('workspace.messages'))->assertOk()->assertSee('Reply to '.$admin->name);
        $this->post(route('workspace.messages.send'), ['recipient_id' => $admin->id, 'reply_to_id' => $id, 'body' => 'My project is ready.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('direct_messages', ['sender_id' => $student->id, 'recipient_id' => $admin->id, 'reply_to_id' => $id, 'body' => 'My project is ready.', 'read_at' => null]);
        $this->actingAs($admin)->getJson(route('workspace.messages.unread'))->assertJsonPath('count', 1);
        $this->get(route('workspace.messages'))->assertOk()->assertSee('Replying to:')->assertSee('How is your project going?')->assertSee('My project is ready.');
    }

    public function test_reply_cannot_reference_another_conversation_deleted_message_or_wrong_recipient(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'student']);
        $id = $this->message($admin, $student);
        $privateId = $this->message($admin, $other);
        $this->actingAs($student)->post(route('workspace.messages.send'), ['recipient_id' => $otherAdmin->id, 'reply_to_id' => $id, 'body' => 'Wrong target'])->assertForbidden();
        $this->post(route('workspace.messages.send'), ['recipient_id' => $admin->id, 'reply_to_id' => $privateId, 'body' => 'Private target'])->assertForbidden();
        DB::table('direct_messages')->where('id', $id)->update(['deleted_at' => now(), 'deleted_by' => $admin->id]);
        $this->post(route('workspace.messages.send'), ['recipient_id' => $admin->id, 'reply_to_id' => $id, 'body' => 'Deleted target'])->assertForbidden();
        $this->assertDatabaseCount('direct_messages', 2);
    }

    public function test_unread_badge_is_private_and_opening_only_marks_displayed_messages_read(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'instructor']);
        $other = User::factory()->create(['role' => 'parent']);
        for ($i = 0; $i < 21; $i++) {
            $this->message($teacher, $student);
        }
        $this->message($student, $teacher);
        $this->message($teacher, $other);
        $this->getJson(route('workspace.messages.unread'))->assertUnauthorized();
        $this->actingAs($student)->getJson(route('workspace.messages.unread'))->assertOk()->assertJsonPath('count', 21);
        $this->get(route('dashboard'))->assertOk()->assertSee('Messages, 21 unread')->assertSee('data-unread-count', false);
        $this->get(route('workspace.messages'))->assertOk()->assertSee('Edit message')->assertDontSee('Delete message');
        // The sent message also occupies one of the twenty displayed rows.
        $this->getJson(route('workspace.messages.unread'))->assertJsonPath('count', 2);
        $this->get(route('workspace.messages', ['page' => 2]))->assertOk();
        $this->getJson(route('workspace.messages.unread'))->assertJsonPath('count', 0);
        $this->assertDatabaseHas('direct_messages', ['recipient_id' => $other->id, 'read_at' => null]);
    }

    public function test_only_sender_can_edit_and_only_admin_can_soft_delete_a_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'instructor']);
        $id = $this->message($teacher, $student, 'Original private body');
        foreach (['student', 'instructor', 'parent'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->put(route('workspace.messages.edit', $id), ['body' => 'Unauthorized'])->assertForbidden();
            $this->delete(route('workspace.messages.delete', $id))->assertForbidden();
        }
        $this->actingAs($admin)->get(route('workspace.messages'))->assertOk()->assertSee('Original private body')->assertDontSee('Edit message')->assertSee(route('workspace.messages.delete', $id), false);
        $this->assertDatabaseHas('direct_messages', ['id' => $id, 'read_at' => null]);
        $this->put(route('workspace.messages.edit', $id), ['body' => 'Admin rewrite'])->assertForbidden();
        $this->actingAs($teacher);
        $this->put(route('workspace.messages.edit', $id), ['body' => ''])->assertSessionHasErrors('body');
        $this->put(route('workspace.messages.edit', $id), ['body' => 'Corrected message'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('direct_messages', ['id' => $id, 'body' => 'Corrected message', 'edited_by' => $teacher->id]);
        $this->delete(route('workspace.messages.delete', $id))->assertForbidden();
        $this->actingAs($admin)->delete(route('workspace.messages.delete', $id))->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('direct_messages')->find($id)->deleted_at);
        $this->assertDatabaseHas('direct_messages', ['id' => $id, 'deleted_by' => $admin->id]);
        $this->actingAs($student)->get(route('workspace.messages'))->assertDontSee('Corrected message');
        $this->getJson(route('workspace.messages.unread'))->assertJsonPath('count', 0);
    }

    public function test_every_role_can_edit_only_its_own_sent_messages(): void
    {
        $recipient = User::factory()->create(['role' => 'admin']);
        foreach (['student', 'instructor', 'parent', 'admin'] as $role) {
            $sender = User::factory()->create(['role' => $role]);
            $id = $this->message($sender, $recipient, 'Message from '.$role);
            $this->actingAs($sender)->get(route('workspace.messages'))->assertOk()->assertSee('Edit message');
            $this->put(route('workspace.messages.edit', $id), ['body' => 'Edited by '.$role])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('direct_messages', ['id' => $id, 'body' => 'Edited by '.$role, 'edited_by' => $sender->id]);
            $this->actingAs($recipient)->put(route('workspace.messages.edit', $id), ['body' => 'Someone else changed this'])->assertForbidden();
        }
    }

    public function test_course_builder_has_separate_sections_and_video_source_is_required(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $course = Course::create(['title' => 'Builder course', 'description' => 'Learning', 'instructor_id' => $teacher->id]);
        $this->actingAs($teacher)->get(route('studio.courses.edit', $course))->assertOk()->assertSee('id="course-details-panel"', false)->assertSee('id="course-lessons-panel"', false)->assertSee('id="course-quizzes-panel"', false);
        $this->post(route('studio.lessons.store', $course), ['title' => 'No source', 'type' => 'video', 'duration_minutes' => 5])->assertSessionHasErrors('external_url');
        $this->post(route('studio.lessons.store', $course), ['title' => 'Source attached', 'type' => 'video', 'duration_minutes' => 5, 'external_url' => 'https://youtu.be/yuc3RQ5a6Jg'])->assertSessionHasNoErrors();
    }

    public function test_video_player_supports_youtube_url_formats_and_native_video(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Videos', 'description' => 'Learning', 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Lecture', 'type' => 'video', 'external_url' => 'https://www.youtube.com/shorts/yuc3RQ5a6Jg']);
        $this->actingAs($student)->get(route('learning.lesson', [$course, $lesson]))->assertOk()->assertSee('youtube-nocookie.com/embed/yuc3RQ5a6Jg', false)->assertSee('encrypted-media')->assertSee('Reload video');
        $lesson->update(['external_url' => 'https://media.example.com/lesson.mp4', 'video_start_seconds' => 30, 'video_end_seconds' => 120]);
        $this->get(route('learning.lesson', [$course, $lesson]))->assertOk()->assertSee('<video controls', false)->assertSee('lesson.mp4#t=30,120', false);
        $lesson->update(['external_url' => null]);
        $this->get(route('learning.lesson', [$course, $lesson]))->assertOk()->assertSee('has not attached a video source');
    }

    public function test_lecture_source_repair_preserves_existing_content_and_custom_sources(): void
    {
        $course = Course::create(['title' => 'AI', 'slug' => 'ai-creators-lab', 'description' => 'Learning']);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'AI all around us', 'type' => 'video', 'content' => 'Original notes']);
        $this->seed(RepairMissingLectureSourcesSeeder::class);
        $this->assertSame('https://www.youtube.com/watch?v=qYNweeDHiyU', $lesson->refresh()->external_url);
        $this->assertSame('Original notes', $lesson->content);
        $lesson->update(['external_url' => 'https://example.com/teacher.mp4']);
        $this->seed(RepairMissingLectureSourcesSeeder::class);
        $this->assertSame('https://example.com/teacher.mp4', $lesson->refresh()->external_url);

    }
}
