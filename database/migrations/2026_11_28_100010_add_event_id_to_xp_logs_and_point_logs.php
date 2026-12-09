<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['xp_logs', 'point_logs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('event_id')
                    ->nullable()
                    ->constrained(table: 'events', column: 'events_id')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['xp_logs', 'point_logs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('event_id');
            });
        }
    }
};
