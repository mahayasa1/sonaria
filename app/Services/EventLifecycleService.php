<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventTaskProgress;
use App\Support\Event\EventStatus;
use App\Support\Event\ProgressStatus;
use App\Support\Event\TaskType;
use Illuminate\Support\Facades\DB;

/** Logika waktu event; dipanggil oleh Artisan command (dan bisa dites langsung). */
class EventLifecycleService
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** @return array{started:int, ended:int} */
    public function syncStatuses(): array
    {
        $now = now();
        $started = 0;
        $ended = 0;

        Event::where('status', EventStatus::Scheduled->value)
            ->where('start_at', '<=', $now)
            ->where('end_at', '>', $now)
            ->get()
            ->each(function (Event $event) use (&$started) {
                // Update bersyarat: hanya satu proses yang berhasil mengubah status.
                $changed = Event::whereKey($event->getKey())
                    ->where('status', EventStatus::Scheduled->value)
                    ->update(['status' => EventStatus::Active->value]);

                if ($changed) {
                    $started++;
                    $this->notifications->eventStarted($event->refresh());
                }
            });

        // Termasuk event yang terlewat saat server mati.
        Event::whereIn('status', [EventStatus::Scheduled->value, EventStatus::Active->value])
            ->where('end_at', '<=', $now)
            ->get()
            ->each(function (Event $event) use (&$ended) {
                $changed = Event::whereKey($event->getKey())
                    ->whereIn('status', [EventStatus::Scheduled->value, EventStatus::Active->value])
                    ->update(['status' => EventStatus::Ended->value]);

                if ($changed) {
                    $ended++;
                    $this->notifications->eventEnded($event->refresh());
                }
            });

        return ['started' => $started, 'ended' => $ended];
    }

    /**
     * Finalisasi leaderboard event yang sudah Ended: setelah antrean review
     * challenge kosong ATAU lewat end_at + review_grace_days (atau $force).
     *
     * @return array{done:list<int>, deferred:list<int>}
     */
    public function finalizeEnded(?int $eventId = null, bool $force = false): array
    {
        $query = Event::where('status', EventStatus::Ended->value)->whereNull('finalized_at');
        if ($eventId) {
            $query->whereKey($eventId);
        }

        $done = [];
        $deferred = [];

        foreach ($query->get() as $event) {
            $challengeTaskIds = $event->tasks()
                ->where('type', TaskType::Challenge->value)
                ->pluck('event_tasks_id');

            $pending = EventTaskProgress::whereIn('event_task_id', $challengeTaskIds)
                ->where('status', ProgressStatus::Pending->value)
                ->exists();

            $deadlinePassed = now()->gte(
                $event->end_at->copy()->addDays((int) config('event.review_grace_days', 3))
            );

            if (! $force && $pending && ! $deadlinePassed) {
                $deferred[] = (int) $event->getKey();
                continue;
            }

            $finalized = DB::transaction(function () use ($event) {
                $locked = Event::whereKey($event->getKey())->lockForUpdate()->first();
                if (! $locked || $locked->finalized_at) {
                    return false;
                }

                // Submission yang tidak sempat direview: kedaluwarsa, tanpa hadiah.
                EventTaskProgress::whereIn('event_task_id', $locked->tasks()->pluck('event_tasks_id'))
                    ->where('status', ProgressStatus::Pending->value)
                    ->update(['status' => ProgressStatus::Expired->value]);

                $locked->update(['finalized_at' => now()]);
                $this->notifications->eventFinalized($locked->refresh());

                return true;
            });

            if ($finalized) {
                $done[] = (int) $event->getKey();
            }
        }

        return ['done' => $done, 'deferred' => $deferred];
    }

    public function cleanupGameSessions(int $olderThanDays = 7): int
    {
        return \App\Models\EventGameSession::whereNull('submitted_at')
            ->where('expires_at', '<', now()->subDays($olderThanDays))
            ->delete();
    }
}
