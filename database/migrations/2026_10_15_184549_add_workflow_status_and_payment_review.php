<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assignments', fn (Blueprint $table) => $table->boolean('is_closed')->default(false));
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->string('status')->default('scheduled');
            $table->text('cancellation_reason')->nullable();
        });
        Schema::table('payments', fn (Blueprint $table) => $table->text('review_note')->nullable());
        Schema::create('payment_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision');
            $table->text('note');
            $table->string('receipt_path')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_reviews');
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('review_note'));
        Schema::table('training_sessions', fn (Blueprint $table) => $table->dropColumn(['status', 'cancellation_reason']));
        Schema::table('assignments', fn (Blueprint $table) => $table->dropColumn('is_closed'));
    }
};
