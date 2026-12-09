<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventDailyLogin;
use App\Models\EventParticipant;
use App\Models\EventTask;
use App\Models\EventTaskProgress;
use App\Support\Event\EventGuard;
use App\Support\Event\ProgressStatus;
use App\Support\Event\TaskType;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Satu pintu hadiah event. Semua XP/point event lewat sini, di dalam DB
 * transaction dengan lock + unique key, jadi dua request bersamaan tidak
 * bisa membayar hadiah yang sama dua kali.
 */
class EventRewardService
{
    public function __construct(
        private readonly EventGamificationBridge $bridge,
        private readonly EventParticipantService $participants,
        private readonly EventAchievementService $achievements,
    ) {
    }

    /**
     * Bayar hadiah satu task (Quiz / Challenge / MiniGame).
     *
     * @return bool true = hadiah baru dibayar, false = sudah pernah dibayar
     *
     * @throws \App\Support\Event\EventException bila di luar aturan waktu
     */
    public function awardTask(EventTask $task, int $userId, ?int $score = null, ?CarbonInterface $submittedAt = null): bool
    {
        return DB::transaction(function () use ($task, $userId, $score, $submittedAt) {
            $event = Event::whereKey($task->event_id)->lockForUpdate()->firstOrFail();

            if ($task->type === TaskType::Challenge) {
                EventGuard::assertChallengeReviewable($event, $submittedAt);
            } else {
                EventGuard::assertRunning($event);
            }

            $participant = $this->lockedParticipant($event, $userId);
            $progress = $this->lockedProgress($task, $userId);

            if ($progress->isRewarded()) {
                return false; // anti klaim ganda
            }

            $this->credit($event, $participant, $task->xp_reward, $task->point_reward, 'event_task', $task->getKey());

            $progress->update([
                'status' => ProgressStatus::Completed->value,
                'score' => $score ?? $progress->score,
                'reward_claimed_at' => now(),
            ]);

            $this->afterReward($event, $participant);

            return true;
        });
    }

    /**
     * Klaim login harian. Hadiah per hari; task dianggap selesai setelah
     * required_days hari login (tidak harus berurutan).
     *
     * @return array{claimed:bool, days:int, required:int, completed:bool}
     */
    public function awardLoginDay(EventTask $task, int $userId, CarbonInterface $date): array
    {
        return DB::transaction(function () use ($task, $userId, $date) {
            $event = Event::whereKey($task->event_id)->lockForUpdate()->firstOrFail();
            EventGuard::assertRunning($event);

            $participant = $this->lockedParticipant($event, $userId);
            $progress = $this->lockedProgress($task, $userId);
            $required = (int) $task->required_days;

            // Unique (task, user, tanggal) menolak klaim ganda di hari yang sama.
            $login = EventDailyLogin::createOrFirst(
                [
                    'event_task_id' => $task->getKey(),
                    'user_id' => $userId,
                    'login_date' => $date->toDateString(),
                ],
                ['event_id' => $event->getKey()],
            );

            $days = EventDailyLogin::where('event_task_id', $task->getKey())
                ->where('user_id', $userId)
                ->count();

            if (! $login->wasRecentlyCreated) {
                return ['claimed' => false, 'days' => $days, 'required' => $required, 'completed' => $progress->isRewarded()];
            }

            $this->credit($event, $participant, $task->xp_reward, $task->point_reward, 'event_login', $login->getKey());
            $login->update(['reward_claimed_at' => now()]);

            $completed = $progress->isRewarded();
            if (! $completed && $days >= $required) {
                $progress->update([
                    'status' => ProgressStatus::Completed->value,
                    'score' => $days,
                    'reward_claimed_at' => now(),
                ]);
                $completed = true;
            } elseif (! $completed) {
                $progress->update(['score' => $days]);
            }

            $this->afterReward($event, $participant);

            return ['claimed' => true, 'days' => $days, 'required' => $required, 'completed' => $completed];
        });
    }

    /**
     * Setelah hadiah: bonus selesai semua task wajib (sekali), lalu cek achievement.
     * Harus dipanggil di dalam transaction.
     */
    private function afterReward(Event $event, EventParticipant $participant): void
    {
        $participant->refresh();
        $this->finalizeCompletion($event, $participant);
        $this->achievements->checkAll($event, (int) $participant->user_id);
    }

    public function finalizeCompletion(Event $event, EventParticipant $participant): void
    {
        if ($participant->bonus_claimed_at) {
            return;
        }

        $requiredIds = $event->tasks()->where('is_required', true)->pluck('event_tasks_id');
        if ($requiredIds->isEmpty()) {
            return;
        }

        $done = EventTaskProgress::where('user_id', $participant->user_id)
            ->whereIn('event_task_id', $requiredIds)
            ->whereNotNull('reward_claimed_at')
            ->count();

        if ($done < $requiredIds->count()) {
            return;
        }

        $this->credit($event, $participant, $event->bonus_xp, $event->bonus_point, 'event_bonus', $event->getKey());

        $participant->update([
            'bonus_claimed_at' => now(),
            'completed_at' => now(),
        ]);

        $this->achievements->unlockCompletion($event, (int) $participant->user_id);
    }

    /** Tulis XP/point lewat GamificationService dan akumulasikan ke peserta. */
    private function credit(Event $event, EventParticipant $participant, int $xp, int $point, string $sourceType, int $sourceId): void
    {
        if ($xp > 0) {
            $this->bridge->grantXp((int) $participant->user_id, $xp, $sourceType, $sourceId, $event->getKey());
        }
        if ($point > 0) {
            $this->bridge->grantPoint((int) $participant->user_id, $point, $sourceType, $sourceId, $event->getKey());
        }

        if ($xp > 0 || $point > 0) {
            $participant->increment('total_xp', $xp);
            $participant->increment('total_point', $point);
            $participant->refresh();
        }
    }

    private function lockedParticipant(Event $event, int $userId): EventParticipant
    {
        $participant = $this->participants->ensure($event, $userId);

        return EventParticipant::whereKey($participant->getKey())->lockForUpdate()->firstOrFail();
    }

    private function lockedProgress(EventTask $task, int $userId): EventTaskProgress
    {
        $progress = EventTaskProgress::createOrFirst(
            ['event_task_id' => $task->getKey(), 'user_id' => $userId],
            ['status' => ProgressStatus::InProgress->value, 'attempts' => 0],
        );

        return EventTaskProgress::whereKey($progress->getKey())->lockForUpdate()->firstOrFail();
    }
}
