<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_daily_logins', function (Blueprint $table) {
            $table->id('event_daily_logins_id');
            $table->foreignId('event_id')
                ->constrained(table: 'events', column: 'events_id')
                ->cascadeOnDelete();
            $table->foreignId('event_task_id')
                ->constrained(table: 'event_tasks', column: 'event_tasks_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained(table: 'users', column: 'users_id')
                ->cascadeOnDelete();
            $table->date('login_date');
            $table->timestamp('reward_claimed_at')->nullable();
            $table->timestamps();

            // Satu klaim per task per user per tanggal (penahan klaim ganda).
            $table->unique(['event_task_id', 'user_id', 'login_date'], 'event_daily_logins_unique_day');
            $table->index(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_daily_logins');
    }
};
