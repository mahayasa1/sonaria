<?php

namespace App\Providers;

use App\Console\Commands\CleanupGameSessions;
use App\Console\Commands\FinalizeEndedEvents;
use App\Console\Commands\SyncEventStatus;
use App\Support\Event\MiniGames\InstrumentGuessGame;
use App\Support\Event\MiniGames\MelodyMemoryGame;
use App\Support\Event\MiniGames\MiniGameRegistry;
use App\Support\Event\MiniGames\PitchGuessGame;
use App\Support\Event\MiniGames\RhythmTapGame;
use App\Support\Event\MiniGames\SongGuessGame;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/event.php', 'event');

        // Lima mini game bertema musik; tambah game baru cukup dengan menambah kelasnya di sini.
        $this->app->singleton(MiniGameRegistry::class, fn () => new MiniGameRegistry([
            new InstrumentGuessGame,
            new PitchGuessGame,
            new RhythmTapGame,
            new MelodyMemoryGame,
            new SongGuessGame,
        ]));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncEventStatus::class,
                FinalizeEndedEvents::class,
                CleanupGameSessions::class,
            ]);

            $this->publishes([
                __DIR__.'/../../config/event.php' => config_path('event.php'),
            ], 'event-config');
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('events:sync-status')->everyMinute()->withoutOverlapping()->onOneServer();
            $schedule->command('events:finalize')->hourly()->withoutOverlapping()->onOneServer();
            $schedule->command('events:cleanup-game-sessions')->dailyAt('03:00')->onOneServer();
        });
    }
}
