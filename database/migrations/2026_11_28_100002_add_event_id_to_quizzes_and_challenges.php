<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kuis/challenge dibuat dari satu form. event_id NULL = untuk komunitas
     * (alur lama), terisi = khusus event (tidak tampil di Main Quest/Challenge
     * biasa, hadiahnya hanya lewat jalur event).
     *
     * restrictOnDelete: event tidak dihapus, hanya di-cancel. Kalau event
     * terhapus, kuis event TIDAK boleh diam-diam berubah jadi kuis komunitas.
     */
    public function up(): void
    {
        foreach (['quizzes', 'challenges'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('event_id')
                    ->nullable()
                    ->constrained(table: 'events', column: 'events_id')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['quizzes', 'challenges'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('event_id');
            });
        }
    }
};
