<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_task_progress', function (Blueprint $table) {
            $table->id('event_task_progress_id');
            $table->foreignId('event_task_id')
                ->constrained(table: 'event_tasks', column: 'event_tasks_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained(table: 'users', column: 'users_id')
                ->cascadeOnDelete();
            $table->enum('status', ['InProgress', 'Pending', 'Approved', 'Rejected', 'Completed', 'Expired'])
                ->default('InProgress');
            $table->unsignedInteger('score')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            // Waktu challenge dikirim; dipakai untuk aturan "dikirim sebelum end_at".
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained(table: 'users', column: 'users_id')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            // Kunci anti klaim ganda: terisi sekali, tidak pernah dibayar dua kali.
            $table->timestamp('reward_claimed_at')->nullable();
            $table->timestamps();

            $table->unique(['event_task_id', 'user_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_task_progress');
    }
};
