
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE notifications
            MODIFY COLUMN type ENUM(
                'Main Quest',
                'Quiz',
                'Practice',
                'Daily Mission',
                'Challenge',
                'Forum',
                'System',
                'Event'
            ) NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE notifications
            MODIFY COLUMN type ENUM(
                'Main Quest',
                'Quiz',
                'Practice',
                'Daily Mission',
                'Challenge',
                'Forum',
                'System'
            ) NOT NULL
        ");
    }
};
