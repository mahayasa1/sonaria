<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Achievement event disimpan di tabel achievements yang sama supaya
     * UserAchievement dan BadgeAchievementShowcase tetap bekerja.
     * event_id terisi = achievement milik event (disembunyikan dari CRUD Admin).
     */
    public function up(): void
    {
        Schema::table('achievements', function (Blueprint $table) {
            $table->foreignId('event_id')
                ->nullable()
                ->constrained(table: 'events', column: 'events_id')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('achievements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });
    }
};
