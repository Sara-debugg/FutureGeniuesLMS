<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcceptanceWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rejected_receipt_can_be_corrected_and_approved_with_audit_history(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::create(['title' => 'Paid course', 'description' => 'Learning', 'price' => 1000, 'is_published' => true]);
        $payment = Payment::create(['user_id' => $student->id, 'course_id' => $course->id, 'reference' => 'TEST-REVIEW', 'amount' => 1000, 'currency' => 'PKR', 'provider' => 'jazzcash', 'status' => 'pending']);
        $this->actingAs($student)->post(route('checkout.receipt', $payment), ['provider' => 'jazzcash', 'transaction_reference' => ' abc 123 ', 'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertSame('ABC123', $payment->refresh()->transaction_reference);
        $this->actingAs($student)->post(route('payments.reject', $payment), ['review_note' => 'Amount does not match invoice.'])->assertForbidden();
        $this->actingAs($admin)->post(route('payments.reject', $payment), ['review_note' => 'Amount does not match invoice.'])->assertSessionHasNoErrors();
        $this->assertSame('failed', $payment->refresh()->status);
        $this->assertFalse($student->canAccessCourse($course));
        $this->actingAs($student)->get(route('checkout.show', $payment))->assertOk()->assertSee('Amount does not match invoice.');
        $this->actingAs($student)->post(route('checkout.receipt', $payment), ['provider' => 'jazzcash', 'transaction_reference' => 'CORRECT123', 'receipt' => UploadedFile::fake()->create('correct.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('payments.approve', $payment))->assertSessionHasNoErrors();
        $this->assertTrue($student->canAccessCourse($course));
        $this->assertSame(2, DB::table('payment_reviews')->where('payment_id', $payment->id)->count());
        $this->actingAs($admin)->post(route('payments.approve', $payment))->assertStatus(409);
        $this->actingAs(User::factory()->create())->get(route('payments.receipt', $payment))->assertForbidden();
    }

    public function test_assignment_can_be_closed_reopened_and_scoped_to_its_teacher(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Projects', 'description' => 'Learning', 'instructor_id' => $teacher->id, 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $id = DB::table('assignments')->insertGetId(['course_id' => $course->id, 'title' => 'Project', 'instructions' => 'Build a project', 'type' => 'project', 'max_score' => 100, 'created_at' => now(), 'updated_at' => now()]);
        $data = ['title' => 'Improved project', 'instructions' => 'Build and explain a project', 'is_closed' => 1];
        $this->actingAs(User::factory()->create(['role' => 'instructor']))->put(route('workspace.assignments.update', $id), $data)->assertForbidden();
        $this->actingAs($teacher)->put(route('workspace.assignments.update', $id), $data)->assertSessionHasNoErrors();
        $this->actingAs($student)->post(route('workspace.submit', $id), ['answer' => 'My project'])->assertSessionHasErrors('answer');
        $data['is_closed'] = 0;
        $this->actingAs($teacher)->put(route('workspace.assignments.update', $id), $data)->assertSessionHasNoErrors();
        $this->actingAs($student)->post(route('workspace.submit', $id), ['answer' => 'My project'])->assertSessionHasNoErrors();
        $this->actingAs($teacher)->get(route('workspace.index'))->assertOk()->assertSee('Edit assignment');
        $this->assertDatabaseHas('submissions', ['assignment_id' => $id, 'user_id' => $student->id]);
    }

    public function test_cancelled_classes_hide_join_links_and_reject_attendance(): void
    {
        $teacher = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create(['title' => 'Classes', 'description' => 'Learning', 'instructor_id' => $teacher->id, 'price' => 0, 'is_published' => true]);
        $student->courses()->attach($course);
        $id = DB::table('training_sessions')->insertGetId(['course_id' => $course->id, 'title' => 'Workshop', 'mode' => 'zoom', 'meeting_url' => 'https://example.com/join', 'starts_at' => now()->addDay(), 'duration_minutes' => 60, 'created_at' => now(), 'updated_at' => now()]);
        $data = ['title' => 'Workshop', 'mode' => 'zoom', 'meeting_url' => 'https://example.com/join', 'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'), 'duration_minutes' => 45, 'status' => 'cancelled', 'cancellation_reason' => 'Instructor unavailable.'];
        $this->actingAs($teacher)->put(route('workspace.sessions.update', $id), $data)->assertSessionHasNoErrors();
        $this->post(route('workspace.attendance', $id), ['user_id' => $student->id, 'status' => 'present'])->assertStatus(422);
        $this->actingAs($student)->get(route('workspace.index'))->assertOk()->assertSee('Instructor unavailable.')->assertDontSee('Join class');
        $data['status'] = 'scheduled';
        $data['cancellation_reason'] = null;
        $this->actingAs($teacher)->put(route('workspace.sessions.update', $id), $data)->assertSessionHasNoErrors();
        $this->actingAs($student)->get(route('workspace.index'))->assertOk()->assertSee('Join class');
    }

    public function test_password_change_revokes_tokens_and_phone_only_user_keeps_login_identifier(): void
    {
        $student = User::factory()->create(['role' => 'student', 'password' => 'OldPassword123']);
        $token = $this->postJson('/api/v1/auth/token', ['identity' => $student->email, 'password' => 'OldPassword123'])->json('token');
        $this->assertNotEmpty($token);
        $this->actingAs($student)->put(route('account.update'), ['name' => $student->name, 'current_password' => 'OldPassword123', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('api_tokens', ['user_id' => $student->id]);
        $phoneUser = User::factory()->create(['email' => null, 'phone' => '03001234567']);
        $this->actingAs($phoneUser)->put(route('account.update'), ['name' => 'Phone learner', 'phone' => ''])->assertSessionHasErrors('phone');
        $this->assertSame('03001234567', $phoneUser->refresh()->phone);
    }

    public function test_parent_only_sees_linked_child_work_and_private_attachments(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('submissions/child.txt', 'Child project');
        $teacher = User::factory()->create(['role' => 'instructor']);
        $child = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($child);
        $course = Course::create(['title' => 'Family course', 'description' => 'Learning', 'instructor_id' => $teacher->id, 'price' => 0, 'is_published' => true]);
        $child->courses()->attach($course);
        $other->courses()->attach($course);
        $assignment = DB::table('assignments')->insertGetId(['course_id' => $course->id, 'title' => 'Private project', 'instructions' => 'Create', 'type' => 'project', 'max_score' => 100, 'created_at' => now(), 'updated_at' => now()]);
        $submission = DB::table('submissions')->insertGetId(['assignment_id' => $assignment, 'user_id' => $child->id, 'answer' => 'Child private answer', 'file_path' => 'submissions/child.txt', 'created_at' => now(), 'updated_at' => now()]);
        $otherSubmission = DB::table('submissions')->insertGetId(['assignment_id' => $assignment, 'user_id' => $other->id, 'answer' => 'Unrelated private answer', 'file_path' => 'submissions/other.txt', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($parent)->get(route('workspace.index'))->assertOk()->assertSee('Child private answer')->assertDontSee('Unrelated private answer')->assertViewHas('enrollments', fn ($rows) => $rows->count() === 1 && $rows->first()->user_id === $child->id);
        $this->get(route('workspace.download', $submission))->assertOk();
        $this->get(route('workspace.download', $otherSubmission))->assertForbidden();
        Storage::disk('local')->delete('submissions/child.txt');
        $this->get(route('workspace.download', $submission))->assertNotFound();
    }

    public function test_password_reset_revokes_existing_api_tokens(): void
    {
        $student = User::factory()->create(['password' => 'OldPassword123']);
        $this->postJson('/api/v1/auth/token', ['identity' => $student->email, 'password' => 'OldPassword123'])->assertSuccessful();
        $token = Password::createToken($student);
        $this->post(route('password.update'), ['email' => $student->email, 'token' => $token, 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('api_tokens', ['user_id' => $student->id]);
        $this->assertTrue(Hash::check('NewPassword123', $student->refresh()->password));
    }
}
