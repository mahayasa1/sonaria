<?php

namespace App\Console\Commands;

use App\Services\EventLifecycleService;
use Illuminate\Console\Command;

class SyncEventStatus extends Command
{
    protected $signature = 'events:sync-status';

    protected $description = 'Ubah status event sesuai start_at dan end_at (Scheduled -> Active -> Ended)';

    public function handle(EventLifecycleService $lifecycle): int
    {
        $result = $lifecycle->syncStatuses();

        $this->info("Dimulai: {$result['started']}, diakhiri: {$result['ended']}");

        return self::SUCCESS;
    }
}
