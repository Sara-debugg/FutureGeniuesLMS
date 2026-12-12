<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'avatar')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('avatar')->nullable()->after('phone'));
        }
        if (! Schema::hasColumn('users', 'bio')) {
            Schema::table('users', fn (Blueprint $table) => $table->text('bio')->nullable()->after('points'));
        }
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('is_active')->default(true)->after('bio'));
        }
        if (! Schema::hasColumn('courses', 'category')) {
            Schema::table('courses', fn (Blueprint $table) => $table->string('category')->default('Coding')->after('description'));
        }
        if (! Schema::hasColumn('courses', 'age_group')) {
            Schema::table('courses', fn (Blueprint $table) => $table->string('age_group')->default('8-14 years')->after('category'));
        }
        if (! Schema::hasColumn('courses', 'duration_weeks')) {
            Schema::table('courses', fn (Blueprint $table) => $table->unsignedTinyInteger('duration_weeks')->default(6)->after('age_group'));
        }
        if (! Schema::hasColumn('courses', 'learning_outcomes')) {
            Schema::table('courses', fn (Blueprint $table) => $table->text('learning_outcomes')->nullable()->after('duration_weeks'));
        }
        if (! Schema::hasColumn('courses', 'is_featured')) {
            Schema::table('courses', fn (Blueprint $table) => $table->boolean('is_featured')->default(false)->after('is_published'));
        }
        if (! Schema::hasColumn('lessons', 'duration_minutes')) {
            Schema::table('lessons', fn (Blueprint $table) => $table->unsignedSmallInteger('duration_minutes')->default(20)->after('external_url'));
        }
        if (! Schema::hasColumn('lessons', 'is_preview')) {
            Schema::table('lessons', fn (Blueprint $table) => $table->boolean('is_preview')->default(false)->after('duration_minutes'));
        }
        if (! Schema::hasColumn('posts', 'category')) {
            Schema::table('posts', fn (Blueprint $table) => $table->string('category')->default('Learning')->after('excerpt'));
        }
        if (! Schema::hasColumn('posts', 'cover_image')) {
            Schema::table('posts', fn (Blueprint $table) => $table->string('cover_image')->nullable()->after('category'));
        }
        if (! Schema::hasTable('lesson_progress')) {
            Schema::create('lesson_progress', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'lesson_id']);
            });
        }
        if (! Schema::hasTable('quiz_attempts')) {
            Schema::create('quiz_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('score')->default(0);
                $table->boolean('passed')->default(false);
                $table->json('answers')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
                $table->enum('billing_cycle', ['monthly', 'yearly']);
                $table->enum('status', ['active', 'cancelled', 'expired'])->default('active');
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
                $table->decimal('amount', 10, 2);
                $table->string('currency', 3)->default('PKR');
                $table->enum('provider', ['demo', 'jazzcash', 'easypaisa', 'stripe'])->default('demo');
                $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
                $table->string('reference')->unique();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('phone')->nullable();
                $table->string('subject');
                $table->text('message');
                $table->enum('status', ['new', 'read', 'resolved'])->default('new');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('lesson_progress');
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn(['category', 'cover_image']));
        Schema::table('lessons', fn (Blueprint $table) => $table->dropColumn(['duration_minutes', 'is_preview']));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['category', 'age_group', 'duration_weeks', 'learning_outcomes', 'is_featured']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avatar', 'bio', 'is_active']));
    }
};
