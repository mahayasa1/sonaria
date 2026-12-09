<?php

namespace App\Console\Commands;

use App\Services\EventLifecycleService;
use Illuminate\Console\Command;

class CleanupGameSessions extends Command
{
    protected $signature = 'events:cleanup-game-sessions {--days=7 : Umur minimum sesi yang dihapus}';

    protected $description = 'Hapus sesi mini game kedaluwarsa yang tidak pernah dikirim';

    public function handle(EventLifecycleService $lifecycle): int
    {
        $count = $lifecycle->cleanupGameSessions((int) $this->option('days'));

        $this->info("Sesi dihapus: {$count}");

        return self::SUCCESS;
    }
}
