<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalLmsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function course(User $teacher, int $price = 0): Course
    {
        return Course::create(['title' => 'Working course', 'description' => 'Learning', 'instructor_id' => $teacher->id, 'price' => $price, 'is_published' => true]);
    }

    public function test_video_lectures_render_with_credit_and_owner_can_edit(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course($teacher);
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Video', 'type' => 'video', 'external_url' => 'https://www.youtube.com/watch?v=rfscVS0vtbw', 'video_creator' => 'freeCodeCamp.org', 'video_start_seconds' => 60, 'video_end_seconds' => 300]);
        $this->actingAs($student)->get(route('learning.lesson', [$course, $lesson]))->assertOk()->assertSee('youtube-nocookie.com/embed/rfscVS0vtbw', false)->assertSee('start=60', false)->assertSee('end=300', false)->assertSee('SHORT LESSON')->assertSee('freeCodeCamp.org');
        $data = ['title' => 'Updated lecture', 'type' => 'video', 'external_url' => 'https://youtu.be/8ext9G7xspg', 'video_creator' => 'Kylie Ying', 'duration_minutes' => 30];
        $this->actingAs($student)->put(route('studio.lessons.update', [$course, $lesson]), $data)->assertForbidden();
        $this->actingAs($teacher)->put(route('studio.lessons.update', [$course, $lesson]), $data)->assertSessionHasNoErrors();
        $this->assertSame('Updated lecture', $lesson->refresh()->title);
    }

    public function test_admin_plan_and_badge_controls_are_role_protected(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($student)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
        $plan = Plan::create(['name' => 'Premium', 'monthly_price' => 1000, 'yearly_price' => 10000, 'features' => ['Premium course access']]);
        $this->actingAs($admin)->put(route('admin.plans.update', $plan), ['name' => 'Premium', 'monthly_price' => 1500, 'yearly_price' => 15000, 'features' => "Premium course access\nMentoring"])->assertSessionHasNoErrors();
        $this->assertSame(['Premium course access', 'Mentoring'], $plan->refresh()->features);
    }

    public function test_phone_only_signup_and_instructor_activation_rules(): void
    {
        $this->post(route('register'), ['name' => 'Phone learner', 'phone' => '03001234567', 'role' => 'student', 'password' => 'securePassword123', 'password_confirmation' => 'securePassword123'])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', ['phone' => '03001234567', 'email' => null, 'is_active' => true]);
        $this->post(route('logout'));
        $this->post(route('register'), ['name' => 'New teacher', 'email' => 'newteacher@example.com', 'role' => 'instructor', 'password' => 'securePassword123', 'password_confirmation' => 'securePassword123'])->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', ['email' => 'newteacher@example.com', 'is_active' => false]);
    }

    public function test_expired_membership_blocks_a_paid_lesson(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course(User::factory()->create(['role' => 'instructor']), 1000);
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Private', 'type' => 'article']);
        $plan = Plan::create(['name' => 'Premium', 'monthly_price' => 2000, 'yearly_price' => 20000, 'features' => []]);
        $subscription = Subscription::create(['user_id' => $student->id, 'plan_id' => $plan->id, 'billing_cycle' => 'monthly', 'status' => 'active', 'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay()]);
        $this->actingAs($student)->get(route('learning.lesson', [$course, $lesson]))->assertForbidden();
        $subscription->update(['ends_at' => now()->addMonth()]);
        $this->actingAs($student)->get(route('learning.lesson', [$course, $lesson]))->assertOk();
    }

    public function test_api_completion_is_idempotent(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0, 'password' => 'securePassword123']);
        $course = $this->course(User::factory()->create(['role' => 'instructor']));
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Private', 'type' => 'article']);
        $token = $this->postJson('/api/v1/auth/token', ['identity' => $student->email, 'password' => 'securePassword123'])->json('token');
        for ($i = 0; $i < 2; $i++) {
            $this->withToken($token)->postJson('/api/v1/courses/'.$course->slug.'/lessons/'.$lesson->id.'/complete')->assertOk()->assertJsonPath('data.progress', 100);
        }
        $this->assertSame(100, $student->refresh()->points);
    }

    public function test_verified_stripe_webhook_grants_access_once(): void
    {
        config(['services.stripe.webhook_secret' => 'test_secret']);
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course(User::factory()->create(['role' => 'instructor']), 1000);
        $payment = Payment::create(['user_id' => $student->id, 'course_id' => $course->id, 'amount' => 1000, 'currency' => 'PKR', 'provider' => 'stripe', 'status' => 'pending', 'reference' => 'FG-TEST', 'gateway_session_id' => 'cs_test']);
        $body = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_test', 'payment_status' => 'paid', 'amount_total' => 100000, 'currency' => 'pkr']]]);
        $time = time();
        $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$body, 'test_secret');
        for ($i = 0; $i < 2; $i++) {
            $this->call('POST', '/webhooks/stripe', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        }
        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertSame(1, $student->enrollments()->count());
    }

    public function test_scorm_upload_launch_isolation_and_completion_tracking(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course($teacher);
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Interactive', 'type' => 'scorm']);
        $path = tempnam(sys_get_temp_dir(), 'fgzip');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('imsmanifest.xml', '<manifest><metadata><schemaversion>1.2</schemaversion></metadata><resources><resource href="index.html" /></resources></manifest>');
        $zip->addFromString('index.html', '<html><head></head><body>Interactive activity</body></html>');
        $zip->close();
        $this->actingAs($teacher)->post(route('package.upload', [$course, $lesson]), ['package' => new UploadedFile($path, 'lesson.zip', 'application/zip', null, true)])->assertSessionHasNoErrors();
        $page = $this->actingAs($student)->get(route('learning.lesson', [$course, $lesson]))->assertOk()->assertSee('scorm-player');
        preg_match('/src="([^"]*learning-assets[^"]*)"/', $page->getContent(), $match);
        $this->get(html_entity_decode($match[1]))->assertOk()->assertSee('LMSInitialize', false)->assertHeader('Content-Security-Policy');
        $this->actingAs($student)->postJson(route('package.statement', [$course, $lesson]), ['status' => 'completed', 'state' => ['cmi.core.lesson_status' => 'completed']])->assertOk()->assertJsonPath('saved', true);
        $this->assertDatabaseHas('learning_statements', ['user_id' => $student->id, 'lesson_id' => $lesson->id]);
        $this->assertDatabaseHas('lesson_progress', ['user_id' => $student->id, 'lesson_id' => $lesson->id]);
        unlink($path);
    }

    public function test_scorm_traversal_package_is_rejected_before_writing(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'instructor']);
        $course = $this->course($teacher);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'Interactive', 'type' => 'scorm']);
        $path = tempnam(sys_get_temp_dir(), 'fgzip');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('../evil.html', 'bad');
        $zip->close();
        $this->actingAs($teacher)->post(route('package.upload', [$course, $lesson]), ['package' => new UploadedFile($path, 'lesson.zip', 'application/zip', null, true)])->assertStatus(422);
        $this->assertSame([], Storage::allFiles());
        unlink($path);
    }

    public function test_workspace_screens_render_for_every_role(): void
    {
        foreach (['admin', 'instructor', 'student', 'parent'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            foreach (['workspace.index', 'workspace.reports', 'workspace.achievements', 'workspace.messages', 'account', 'payments'] as $route) {
                $this->actingAs($user)->get(route($route))->assertOk();
            }
        }
    }

    public function test_assignment_submission_grading_and_rewards_are_real_and_scoped(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = $this->course($teacher);
        $student->courses()->attach($course);
        $this->actingAs($teacher)->post(route('workspace.assignments.store'), ['course_id' => $course->id, 'title' => 'Write a function', 'instructions' => 'Return the sum', 'type' => 'coding', 'max_score' => 100])->assertSessionHasNoErrors();
        $id = DB::table('assignments')->value('id');
        $this->actingAs($student)->post(route('workspace.submit', $id), ['answer' => 'function sum(a,b) { return a+b; }'])->assertSessionHasNoErrors();
        $work = DB::table('submissions')->value('id');
        $other = User::factory()->create(['role' => 'instructor']);
        $this->actingAs($other)->post(route('workspace.grade', $work), ['score' => 90, 'feedback' => 'Good'])->assertForbidden();
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($teacher)->post(route('workspace.grade', $work), ['score' => 90, 'feedback' => 'Good'])->assertSessionHasNoErrors();
        }
        $this->assertSame(40, $student->refresh()->points);
        $this->actingAs($student)->get(route('workspace.index'))->assertOk()->assertSee('Good');
        $this->actingAs($teacher)->get(route('workspace.index'))->assertOk()->assertSee('Write a function');
    }

    public function test_repeat_completion_does_not_duplicate_points_and_awards_a_badge(): void
    {
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = $this->course(User::factory()->create(['role' => 'instructor']));
        $student->courses()->attach($course);
        $lesson = Lesson::create(['course_id' => $course->id, 'title' => 'One', 'type' => 'article']);
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($student)->post(route('learning.complete', [$course, $lesson]))->assertRedirect();
        }
        $this->assertSame(100, $student->refresh()->points);
        $this->assertDatabaseHas('user_badge', ['user_id' => $student->id]);
        $this->actingAs($student)->get(route('workspace.achievements'))->assertOk()->assertSee('View / print certificate');
    }

    public function test_mixed_quiz_is_reviewed_then_awards_once(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student', 'points' => 0]);
        $course = $this->course($teacher);
        $student->courses()->attach($course);
        $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Review', 'passing_score' => 60]);
        $question = Question::create(['quiz_id' => $quiz->id, 'question' => 'Explain loops', 'type' => 'subjective']);
        $this->actingAs($student)->post(route('learning.quiz.submit', [$course, $quiz]), ['answers' => [$question->id => 'Loops repeat instructions']])->assertRedirect();
        $attempt = QuizAttempt::first();
        $this->assertTrue($attempt->needs_review);
        $this->assertSame(0, $student->refresh()->points);
        $this->actingAs($teacher)->post(route('workspace.quiz.review', $attempt), ['score' => 85, 'feedback' => 'Correct'])->assertSessionHasNoErrors();
        $this->assertSame(25, $student->refresh()->points);
        $this->actingAs($teacher)->get(route('workspace.reports'))->assertOk()->assertSee('Loops repeat instructions');
    }

    public function test_receipt_checkout_is_private_and_requires_admin_confirmation(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $this->course(User::factory()->create(['role' => 'instructor']), 3500);
        $this->actingAs($student)->post(route('courses.enroll', $course))->assertRedirect();
        $payment = Payment::first();
        $this->actingAs($student)->get(route('checkout.show', $payment))->assertOk();
        $this->actingAs($student)->post(route('checkout.receipt', $payment), ['provider' => 'easypaisa', 'transaction_reference' => 'TX123', 'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertSame('pending', $payment->refresh()->status);
        $this->actingAs($student)->post(route('payments.approve', $payment))->assertForbidden();
        $this->actingAs($admin)->post(route('payments.approve', $payment))->assertRedirect();
        $this->assertTrue($student->canAccessCourse($course));
        $this->assertDatabaseHas('enrollments', ['course_id' => $course->id, 'user_id' => $student->id]);
    }

    public function test_scheduling_attendance_and_reports_work(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student']);
        $course = $this->course($teacher);
        $student->courses()->attach($course);
        $this->actingAs($teacher)->post(route('workspace.sessions.store'), ['course_id' => $course->id, 'title' => 'Robot workshop', 'mode' => 'in_person', 'location' => 'Lab 1', 'starts_at' => now()->addDay()->format('Y-m-d H:i:s'), 'duration_minutes' => 60])->assertSessionHasNoErrors();
        $id = DB::table('training_sessions')->value('id');
        $this->actingAs($teacher)->post(route('workspace.attendance', $id), ['user_id' => $student->id, 'status' => 'present'])->assertSessionHasNoErrors();
        $this->actingAs($student)->get(route('workspace.index'))->assertOk()->assertSee('Robot workshop')->assertSee('Present');
        $this->actingAs($teacher)->get(route('workspace.reports', ['export' => 'csv']))->assertDownload('learning-report.csv');
    }

    public function test_api_tokens_are_hashed_scoped_and_revocable(): void
    {
        $student = User::factory()->create(['role' => 'student', 'password' => 'strongPassword123']);
        $token = $this->postJson('/api/v1/auth/token', ['identity' => $student->email, 'password' => 'strongPassword123'])->assertOk()->json('token');
        $this->assertDatabaseMissing('api_tokens', ['token_hash' => $token]);
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $student->id);
        $this->withToken($token)->deleteJson('/api/v1/auth/token')->assertOk();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_forged_stripe_webhook_is_rejected(): void
    {
        config(['services.stripe.webhook_secret' => 'secret']);
        $this->postJson('/webhooks/stripe', ['type' => 'checkout.session.completed'])->assertStatus(400);
    }

    public function test_parent_cannot_read_another_learners_reports_or_messages(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'instructor']);
        $course = $this->course($teacher);
        $student->courses()->attach($course);
        $other->courses()->attach($course);
        $parent->children()->attach($student);
        $this->actingAs($parent)->get(route('workspace.reports'))->assertOk()->assertSee($student->name)->assertDontSee($other->name);
        $this->actingAs($parent)->post(route('workspace.messages.send'), ['recipient_id' => $other->id, 'body' => 'Hello'])->assertForbidden();
    }

    public function test_password_reset_and_account_pages_render(): void
    {
        Notification::fake();
        $student = User::factory()->create(['role' => 'student']);
        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => $student->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($student, ResetPassword::class);
    }
}
