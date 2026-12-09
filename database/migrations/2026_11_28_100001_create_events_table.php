<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id('events_id');
            $table->foreignId('community_id')
                ->constrained(table: 'communities', column: 'communities_id')
                ->cascadeOnDelete();
            $table->foreignId('created_by')
                ->constrained(table: 'users', column: 'users_id')
                ->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('banner', 255)->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->enum('status', ['Draft', 'Scheduled', 'Active', 'Ended', 'Cancelled'])->default('Draft');
            // Bonus sekali bayar saat peserta menyelesaikan semua task wajib.
            $table->unsignedInteger('bonus_xp')->default(0);
            $table->unsignedInteger('bonus_point')->default(0);
            $table->timestamp('published_at')->nullable();
            // Terisi saat leaderboard final (antrean review kosong / lewat batas review).
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['community_id', 'status']);
            $table->index(['status', 'start_at', 'end_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
