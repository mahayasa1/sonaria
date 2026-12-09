<?php

namespace App\Support\Event;

use App\Models\Event;
use App\Models\EventAchievement;
use App\Models\EventTask;
use App\Models\EventTaskProgress;

/**
 * Bentuk data event untuk API dan props Inertia. Tidak pernah memuat kunci
 * jawaban: config mini game hanya dikirim ke manajer, dan itu pun tanpa
 * isi soal lengkap bila bukan pembuatnya perlu (lihat $includeConfig).
 */
final class EventPresenter
{
    public static function event(Event $event, bool $includeConfig = false, ?int $userId = null): array
    {
        $event->loadMissing('tasks');

        $progress = $userId
            ? EventTaskProgress::where('user_id', $userId)
                ->whereIn('event_task_id', $event->tasks->modelKeys())
                ->get()
                ->keyBy('event_task_id')
            : collect();

        return [
            'id' => $event->getKey(),
            'community_id' => $event->community_id,
            'title' => $event->title,
            'description' => $event->description,
            'banner' => $event->banner,
            'status' => $event->status->value,
            'start_at' => $event->start_at->toIso8601String(),
            'end_at' => $event->end_at->toIso8601String(),
            'bonus_xp' => $event->bonus_xp,
            'bonus_point' => $event->bonus_point,
            'finalized' => $event->isFinal(),
            'locked' => $event->status !== EventStatus::Active,
            'tasks' => $event->tasks
                ->map(fn (EventTask $t) => self::task($t, $includeConfig, $progress->get($t->getKey())))
                ->values()
                ->all(),
        ];
    }

    public static function task(EventTask $task, bool $includeConfig = false, ?EventTaskProgress $progress = null): array
    {
        $data = [
            'id' => $task->getKey(),
            'type' => $task->type->value,
            'title' => $task->title,
            'minigame_type' => $task->minigame_type?->value,
            'minigame_label' => $task->minigame_type?->label(),
            'taskable_id' => $task->taskable_id,
            'xp_reward' => $task->xp_reward,
            'point_reward' => $task->point_reward,
            'is_required' => $task->is_required,
            'sort_order' => $task->sort_order,
            'max_attempts' => $task->max_attempts,
            'required_days' => $task->required_days,
        ];

        // Config berisi kunci jawaban (answer). Hanya untuk manajer.
        if ($includeConfig) {
            $data['config'] = $task->config;
        }

        if ($progress !== null) {
            $data['my_progress'] = [
                'status' => $progress->status->value,
                'score' => $progress->score,
                'attempts' => $progress->attempts,
                'completed' => $progress->isRewarded(),
            ];
        }

        return $data;
    }

    /** @return list<array<string,mixed>> */
    public static function achievements(Event $event): array
    {
        return EventAchievement::where('event_id', $event->getKey())
            ->orderByDesc('is_completion')
            ->get()
            ->map(fn (EventAchievement $a) => [
                'id' => $a->getKey(),
                'achievement_id' => $a->achievement_id,
                'condition_type' => $a->condition_type->value,
                'condition_value' => $a->condition_value,
                'event_task_id' => $a->event_task_id,
                'is_completion' => $a->is_completion,
            ])
            ->all();
    }
}
