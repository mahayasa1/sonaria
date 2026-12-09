<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_game_sessions', function (Blueprint $table) {
            $table->id('event_game_sessions_id');
            $table->foreignId('event_task_id')
                ->constrained(table: 'event_tasks', column: 'event_tasks_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained(table: 'users', column: 'users_id')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('seed');
            // Soal + kunci jawaban yang dibuat server. TIDAK PERNAH dikirim ke klien.
            $table->json('state')->nullable();
            $table->unsignedInteger('min_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->timestamps();

            $table->index(['event_task_id', 'user_id']);
            $table->index(['submitted_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_game_sessions');
    }
};
