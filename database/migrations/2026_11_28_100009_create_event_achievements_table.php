<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_achievements', function (Blueprint $table) {
            $table->id('event_achievements_id');
            $table->foreignId('event_id')
                ->constrained(table: 'events', column: 'events_id')
                ->cascadeOnDelete();
            $table->foreignId('achievement_id')
                ->constrained(table: 'achievements', column: 'achievements_id')
                ->cascadeOnDelete();
            $table->enum('condition_type', ['completion', 'login_days', 'task_done', 'game_score', 'total_point']);
            $table->unsignedInteger('condition_value')->nullable();
            $table->foreignId('event_task_id')
                ->nullable()
                ->constrained(table: 'event_tasks', column: 'event_tasks_id')
                ->cascadeOnDelete();
            // Tepat satu per event: "Selesaikan Event" (otomatis, tidak bisa dihapus).
            $table->boolean('is_completion')->default(false);
            $table->timestamps();

            $table->unique(['event_id', 'achievement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_achievements');
    }
};
