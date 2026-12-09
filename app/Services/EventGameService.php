<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventGameSession;
use App\Models\EventTask;
use App\Models\EventTaskProgress;
use App\Support\Event\EventException;
use App\Support\Event\EventGuard;
use App\Support\Event\MiniGames\MiniGameRegistry;
use App\Support\Event\ProgressStatus;
use App\Support\Event\TaskType;
use Illuminate\Support\Facades\DB;

class EventGameService
{
    public function __construct(
        private readonly MiniGameRegistry $registry,
        private readonly EventRewardService $rewards,
        private readonly EventParticipantService $participants,
    ) {
    }

    /**
     * Mulai sesi. Kalau masih ada sesi terbuka (belum kedaluwarsa), sesi itu
     * dilanjutkan, jadi refresh halaman tidak menghabiskan jatah percobaan.
     *
     * @return array{session_id:int, expires_at:string, game:array<string,mixed>}
     */
    public function start(EventTask $task, int $userId): array
    {
        $this->assertMiniGame($task);

        return DB::transaction(function () use ($task, $userId) {
            $event = Event::whereKey($task->event_id)->lockForUpdate()->firstOrFail();
            EventGuard::assertRunning($event);
            $this->participants->ensure($event, $userId);

            $progress = EventTaskProgress::createOrFirst(
                ['event_task_id' => $task->getKey(), 'user_id' => $userId],
                ['status' => ProgressStatus::InProgress->value, 'attempts' => 0],
            );
            $progress = EventTaskProgress::whereKey($progress->getKey())->lockForUpdate()->firstOrFail();

            if ($progress->isRewarded()) {
                throw EventException::because('Task ini sudah selesai.');
            }

            $game = $this->registry->get($task->minigame_type);

            $open = EventGameSession::where('event_task_id', $task->getKey())
                ->where('user_id', $userId)
                ->whereNull('submitted_at')
                ->where('expires_at', '>', now())
                ->latest('event_game_sessions_id')
                ->first();

            if ($open) {
                $started = $game->start($task->config ?? [], (int) $open->seed);

                return $this->payload($open, $started['public']);
            }

            if ($progress->attempts >= $task->max_attempts) {
                throw EventException::because('Jatah percobaan mini game habis.');
            }

            $seed = random_int(1, 4294967295);
            $started = $game->start($task->config ?? [], $seed);

            $session = EventGameSession::create([
                'event_task_id' => $task->getKey(),
                'user_id' => $userId,
                'seed' => $seed,
                'state' => $started['state'],
                'min_seconds' => $started['min_seconds'],
                'started_at' => now(),
                'expires_at' => now()->addSeconds($started['duration']),
            ]);

            $progress->increment('attempts');

            return $this->payload($session, $started['public']);
        });
    }

    /**
     * Kirim jawaban. Satu sesi hanya bisa dikirim sekali.
     *
     * @return array{score:int, passed:bool, rewarded:bool, attempts_left:int}
     */
    public function submit(EventGameSession $session, int $userId, array $answers): array
    {
        return DB::transaction(function () use ($session, $userId, $answers) {
            $locked = EventGameSession::whereKey($session->getKey())->lockForUpdate()->firstOrFail();

            if ((int) $locked->user_id !== $userId) {
                throw EventException::because('Sesi ini bukan milikmu.');
            }
            if ($locked->submitted_at !== null) {
                throw EventException::because('Sesi ini sudah dikirim.');
            }

            $graceSeconds = (int) config('event.game_grace_seconds', 5);
            if (now()->gt($locked->expires_at->copy()->addSeconds($graceSeconds))) {
                throw EventException::because('Waktu sesi habis.');
            }
            if ($locked->started_at->diffInSeconds(now()) < $locked->min_seconds) {
                throw EventException::because('Jawaban dikirim terlalu cepat.');
            }

            $task = EventTask::findOrFail($locked->event_task_id);
            $this->assertMiniGame($task);

            $score = $this->registry->get($task->minigame_type)->score($locked->state ?? [], $answers);

            $locked->update(['submitted_at' => now(), 'score' => $score]);

            $progress = EventTaskProgress::where('event_task_id', $task->getKey())
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->firstOrFail();

            // Simpan skor terbaik.
            $progress->update(['score' => max((int) $progress->score, $score)]);

            $passScore = (int) ($task->config['pass_score'] ?? config('event.default_pass_score', 50));
            $passed = $score >= $passScore;
            $rewarded = false;

            if ($passed) {
                $rewarded = $this->rewards->awardTask($task, $userId, $score);
            }

            return [
                'score' => $score,
                'passed' => $passed,
                'rewarded' => $rewarded,
                'attempts_left' => max($task->max_attempts - $progress->fresh()->attempts, 0),
            ];
        });
    }

    private function assertMiniGame(EventTask $task): void
    {
        if ($task->type !== TaskType::MiniGame || $task->minigame_type === null) {
            throw EventException::because('Task ini bukan mini game.');
        }
    }

    /** @return array{session_id:int, expires_at:string, game:array<string,mixed>} */
    private function payload(EventGameSession $session, array $public): array
    {
        return [
            'session_id' => (int) $session->getKey(),
            'expires_at' => $session->expires_at->toIso8601String(),
            'game' => $public,
        ];
    }
}
