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
        Schema::table('lessons', function (Blueprint $table): void {
            $table->string('learning_section')->nullable()->index();
        });
        DB::table('lessons')->whereIn('title', ['Make a guessing game', 'Robot obstacle mission', 'Create an AI poster helper', 'Launch your portfolio'])->update(['learning_section' => 'projects']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table): void {
            $table->dropColumn('learning_section');
        });
    }
};
