<?php

use App\Http\Controllers\Event\EventActivityController;
use App\Http\Controllers\Event\EventController;
use App\Http\Controllers\Event\EventTaskController;
use App\Http\Controllers\Event\EventWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute modul Event
|--------------------------------------------------------------------------
| Muat dari routes/web.php:   require __DIR__.'/event.php';
| HAPUS rute event lama (events, manage/events*, api/events*, api/event-tasks*)
| supaya tidak bentrok dengan rute di bawah.
|
| Kuis dan challenge event TIDAK punya rute di sini: tetap lewat
| QuizAttemptController dan ChallengeSubmissionController yang memanggil
| EventTaskService (lihat README.md).
*/

Route::middleware(['auth', 'verified'])->group(function () {
    // ------------------------------------------------------------ halaman
    Route::get('communities/{community}/events', [EventWebController::class, 'index'])->name('events.index');
    Route::get('communities/{community}/events/{event}', [EventWebController::class, 'show'])->name('events.show');

    Route::get('communities/{community}/manage/events', [EventWebController::class, 'manage'])->name('manage.events.index');
    Route::get('communities/{community}/manage/events/create', [EventWebController::class, 'form'])->name('manage.events.create');
    Route::get('communities/{community}/manage/events/{event}/edit', [EventWebController::class, 'form'])->name('manage.events.edit');

    // ---------------------------------------------------------------- API
    Route::prefix('api/communities/{community}')->name('api.')->group(function () {
        Route::get('events', [EventController::class, 'index'])->name('events.index');
        Route::post('events', [EventController::class, 'store'])->name('events.store');
        Route::get('event-minigames', [EventController::class, 'minigames'])->name('events.minigames');

        Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');
        Route::patch('events/{event}', [EventController::class, 'update'])->name('events.update');
        Route::post('events/{event}/publish', [EventController::class, 'publish'])->name('events.publish');
        Route::post('events/{event}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
        Route::post('events/{event}/close', [EventController::class, 'close'])->name('events.close');
        Route::put('events/{event}/achievements', [EventController::class, 'syncAchievements'])->name('events.achievements');
        Route::get('events/{event}/leaderboard', [EventController::class, 'leaderboard'])->name('events.leaderboard');

        // Task (Ketua/Wakil)
        Route::post('events/{event}/tasks', [EventTaskController::class, 'store'])->name('event-tasks.store');
        Route::patch('events/{event}/tasks/{task}', [EventTaskController::class, 'update'])->name('event-tasks.update');
        Route::delete('events/{event}/tasks/{task}', [EventTaskController::class, 'destroy'])->name('event-tasks.destroy');

        // Aksi member
        Route::post('events/{event}/tasks/{task}/login', [EventActivityController::class, 'claimLogin'])->name('event-tasks.login');
        Route::post('events/{event}/tasks/{task}/game/start', [EventActivityController::class, 'startGame'])->name('event-tasks.game.start');
        Route::post('events/{event}/tasks/{task}/game/{session}/submit', [EventActivityController::class, 'submitGame'])->name('event-tasks.game.submit');
    });
});
