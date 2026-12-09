<?php

namespace App\Console\Commands;

use App\Services\EventLifecycleService;
use Illuminate\Console\Command;

class FinalizeEndedEvents extends Command
{
    protected $signature = 'events:finalize
                            {event? : ID event tertentu (opsional)}
                            {--force : Abaikan antrean review dan batas review}';

    protected $description = 'Finalisasi leaderboard event yang sudah berakhir';

    public function handle(EventLifecycleService $lifecycle): int
    {
        $eventId = $this->argument('event') ? (int) $this->argument('event') : null;

        $result = $lifecycle->finalizeEnded($eventId, (bool) $this->option('force'));

        foreach ($result['deferred'] as $id) {
            $this->line("Event #{$id} ditunda: masih ada review berjalan.");
        }
        foreach ($result['done'] as $id) {
            $this->info("Event #{$id} difinalisasi.");
        }

        $this->info('Total difinalisasi: '.count($result['done']));

        return self::SUCCESS;
    }
}
