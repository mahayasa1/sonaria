<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAchievement;
use App\Models\EventDailyLogin;
use App\Models\EventParticipant;
use App\Models\EventTaskProgress;
use App\Support\Event\ConditionType;
use App\Support\Event\EventException;
use Illuminate\Support\Facades\DB;

class EventAchievementService
{
    public function __construct(private readonly EventGamificationBridge $bridge)
    {
    }

    /**
     * Buat achievement wajib "Selesaikan Event". Dipanggil sekali saat event dibuat.
     */
    public function createCompletionAchievement(Event $event): EventAchievement
    {
        $achievementId = $this->bridge->createAchievement($event, [
            'name' => 'Selesaikan Event: '.$event->title,
            'description' => 'Menyelesaikan semua task wajib pada event '.$event->title.'.',
        ]);

        return EventAchievement::create([
            'event_id' => $event->getKey(),
            'achievement_id' => $achievementId,
            'condition_type' => ConditionType::Completion->value,
            'is_completion' => true,
        ]);
    }

    /**
     * Ganti seluruh achievement kustom event (maks. total 5 termasuk completion,
     * jadi maks. 4 kustom). Hanya boleh saat event masih editable; user belum
     * mengerjakan apa pun jadi aman menghapus dan membuat ulang.
     *
     * @param  list<array{name:string,description?:?string,condition_type:string,condition_value?:?int,event_task_id?:?int}>  $items
     */
    public function syncCustom(Event $event, array $items): void
    {
        if (! $event->status->isEditable()) {
            throw EventException::because('Achievement hanya bisa diubah saat event masih draft atau terjadwal.');
        }

        $max = (int) config('event.max_achievements', 5) - 1; // 1 slot untuk completion
        if (count($items) > $max) {
            throw EventException::because("Achievement kustom maksimal {$max} (total 5 dengan 'Selesaikan Event').");
        }

        $taskIds = $event->tasks()->pluck('event_tasks_id')->all();

        foreach ($items as $i => $item) {
            $type = ConditionType::tryFrom($item['condition_type'] ?? '');
            $n = $i + 1;

            if ($type === null || $type === ConditionType::Completion) {
                throw EventException::because("Achievement {$n}: jenis syarat tidak valid.");
            }
            if ($type->needsTask() && ! in_array((int) ($item['event_task_id'] ?? 0), $taskIds, true)) {
                throw EventException::because("Achievement {$n}: pilih task yang valid dari event ini.");
            }
            if ($type !== ConditionType::TaskDone && (int) ($item['condition_value'] ?? 0) < 1) {
                throw EventException::because("Achievement {$n}: nilai syarat wajib diisi (minimal 1).");
            }
        }

        DB::transaction(function () use ($event, $items) {
            $old = EventAchievement::where('event_id', $event->getKey())
                ->where('is_completion', false)
                ->get();

            EventAchievement::whereIn('event_achievements_id', $old->modelKeys())->delete();
            foreach ($old as $row) {
                $this->bridge->deleteAchievement((int) $row->achievement_id);
            }

            foreach ($items as $item) {
                $achievementId = $this->bridge->createAchievement($event, [
                    'name' => $item['name'],
                    'description' => $item['description'] ?? null,
                ]);

                EventAchievement::create([
                    'event_id' => $event->getKey(),
                    'achievement_id' => $achievementId,
                    'condition_type' => $item['condition_type'],
                    'condition_value' => $item['condition_value'] ?? null,
                    'event_task_id' => $item['event_task_id'] ?? null,
                    'is_completion' => false,
                ]);
            }
        });
    }

    /**
     * Cek semua achievement kustom yang belum dimiliki user. Dipanggil setiap
     * selesai memberi hadiah (di dalam transaction milik EventRewardService).
     */
    public function checkAll(Event $event, int $userId): void
    {
        $conditions = EventAchievement::where('event_id', $event->getKey())
            ->where('is_completion', false)
            ->get();

        if ($conditions->isEmpty()) {
            return;
        }

        $participant = EventParticipant::where('event_id', $event->getKey())
            ->where('user_id', $userId)
            ->first();

        foreach ($conditions as $c) {
            if ($this->bridge->hasAchievement($userId, (int) $c->achievement_id)) {
                continue;
            }

            $met = match ($c->condition_type) {
                ConditionType::LoginDays => EventDailyLogin::where('event_id', $event->getKey())
                    ->where('user_id', $userId)
                    ->count() >= (int) $c->condition_value,

                ConditionType::TaskDone => EventTaskProgress::where('event_task_id', $c->event_task_id)
                    ->where('user_id', $userId)
                    ->whereNotNull('reward_claimed_at')
                    ->exists(),

                ConditionType::GameScore => EventTaskProgress::where('event_task_id', $c->event_task_id)
                    ->where('user_id', $userId)
                    ->where('score', '>=', (int) $c->condition_value)
                    ->exists(),

                ConditionType::TotalPoint => $participant !== null
                    && $participant->total_point >= (int) $c->condition_value,

                default => false,
            };

            if ($met) {
                $this->bridge->unlockAchievement($userId, (int) $c->achievement_id);
            }
        }
    }

    /** Achievement "Selesaikan Event". */
    public function unlockCompletion(Event $event, int $userId): void
    {
        $completion = EventAchievement::where('event_id', $event->getKey())
            ->where('is_completion', true)
            ->first();

        if ($completion && ! $this->bridge->hasAchievement($userId, (int) $completion->achievement_id)) {
            $this->bridge->unlockAchievement($userId, (int) $completion->achievement_id);
        }
    }
}
