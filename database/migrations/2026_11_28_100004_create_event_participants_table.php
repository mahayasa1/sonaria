<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_participants', function (Blueprint $table) {
            $table->id('event_participants_id');
            $table->foreignId('event_id')
                ->constrained(table: 'events', column: 'events_id')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained(table: 'users', column: 'users_id')
                ->cascadeOnDelete();
            // Akumulasi seluruh XP/point yang didapat dari event ini.
            $table->unsignedInteger('total_xp')->default(0);
            $table->unsignedInteger('total_point')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('bonus_claimed_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->index(['event_id', 'total_point', 'total_xp']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_participants');
    }
};
