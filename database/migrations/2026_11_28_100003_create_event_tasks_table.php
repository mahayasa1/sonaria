<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_tasks', function (Blueprint $table) {
            $table->id('event_tasks_id');
            $table->foreignId('event_id')
                ->constrained(table: 'events', column: 'events_id')
                ->cascadeOnDelete();
            $table->enum('type', ['Quiz', 'Challenge', 'MiniGame', 'DailyLogin']);
            // Quiz / Challenge yang dipakai ulang (taskable_type = FQCN model).
            $table->nullableMorphs('taskable');
            // instrument | pitch | rhythm | melody | song
            $table->string('minigame_type', 30)->nullable();
            $table->json('config')->nullable();
            $table->string('title', 200);
            // Hadiah task. Untuk DailyLogin = hadiah PER HARI login.
            $table->unsignedInteger('xp_reward')->default(0);
            $table->unsignedInteger('point_reward')->default(0);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(1);
            // Khusus DailyLogin: jumlah hari login agar task dianggap selesai (min. 7).
            $table->unsignedSmallInteger('required_days')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'sort_order']);
            $table->unique(['event_id', 'taskable_type', 'taskable_id'], 'event_tasks_unique_taskable');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_tasks');
    }
};
