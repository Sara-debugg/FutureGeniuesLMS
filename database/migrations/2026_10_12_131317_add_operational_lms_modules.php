<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->string('type');
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->dateTime('due_at')->nullable();
            $table->timestamps();
        });
        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->longText('answer');
            $table->string('file_path')->nullable();
            $table->unsignedSmallInteger('score')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id']);
        });
        Schema::create('training_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('mode');
            $table->string('location')->nullable();
            $table->string('meeting_url', 1000)->nullable();
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->timestamps();
        });
        Schema::create('attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->timestamps();
            $table->unique(['training_session_id', 'user_id']);
        });
        Schema::create('direct_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('reward_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source');
            $table->unsignedInteger('points');
            $table->timestamps();
            $table->unique(['user_id', 'source']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('billing_cycle')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->string('gateway_session_id')->nullable()->unique();
        });
        Schema::table('quiz_attempts', function (Blueprint $table): void {
            $table->boolean('needs_review')->default(false);
            $table->text('feedback')->nullable();
        });
        foreach ([['First Steps', 'Complete a course', 100], ['Quiz Explorer', 'Earn 250 points', 250], ['Future Genius', 'Earn 500 points', 500]] as [$name, $description, $points]) {
            DB::table('badges')->updateOrInsert(['name' => $name], ['description' => $description, 'points_required' => $points, 'icon' => '★', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['reward_events', 'direct_messages', 'attendance', 'training_sessions', 'submissions', 'assignments'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['billing_cycle', 'receipt_path', 'transaction_reference', 'gateway_session_id']));
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn(['needs_review', 'feedback']));
    }
};
