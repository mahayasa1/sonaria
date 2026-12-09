<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Event;
use App\Models\EventAchievement;
use App\Models\EventTask;
use App\Models\EventTaskProgress;
use App\Support\Event\EventException;
use App\Support\Event\EventStatus;
use App\Support\Event\MiniGameType;
use App\Support\Event\MiniGames\MiniGameRegistry;
use App\Support\Event\TaskType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** CRUD event + task, dijalankan Ketua/Wakil (otorisasi dicek di controller lewat policy). */
class EventService
{
    public function __construct(
        private readonly EventAchievementService $achievements,
        private readonly NotificationService $notifications,
        private readonly MiniGameRegistry $games,
    ) {
    }

    public function create(Community $community, int $userId, array $data): Event
    {
        return DB::transaction(function () use ($community, $userId, $data) {
            $event = Event::create([
                'community_id' => $community->getKey(),
                'created_by' => $userId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'banner' => $data['banner'] ?? null,
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'],
                'bonus_xp' => $data['bonus_xp'] ?? 0,
                'bonus_point' => $data['bonus_point'] ?? 0,
                'status' => EventStatus::Draft->value,
            ]);

            // Achievement "Selesaikan Event" selalu ada dan tidak bisa dihapus.
            $this->achievements->createCompletionAchievement($event);

            return $event;
        });
    }

    public function update(Event $event, array $data): Event
    {
        $this->assertEditable($event);

        $event->update(array_intersect_key($data, array_flip([
            'title', 'description', 'banner', 'start_at', 'end_at', 'bonus_xp', 'bonus_point',
        ])));

        return $event->refresh();
    }

    /** Draft -> Scheduled setelah validasi kelengkapan, lalu notifikasi "event baru". */
    public function publish(Event $event): Event
    {
        if ($event->status !== EventStatus::Draft) {
            throw EventException::because('Hanya event draft yang bisa dipublish.');
        }

        $this->assertPublishable($event);

        $event->update(['status' => EventStatus::Scheduled->value, 'published_at' => now()]);
        $this->notifications->eventPublished($event->refresh());

        return $event;
    }

    public function cancel(Event $event): Event
    {
        if (in_array($event->status, [EventStatus::Ended, EventStatus::Cancelled], true)) {
            throw EventException::because('Event ini sudah berakhir atau dibatalkan.');
        }

        $event->update(['status' => EventStatus::Cancelled->value]);

        return $event;
    }

    /** Tutup manual: Active -> Ended (task terkunci; review 3 hari tetap berlaku). */
    public function close(Event $event): Event
    {
        if ($event->status !== EventStatus::Active) {
            throw EventException::because('Hanya event yang sedang aktif yang bisa ditutup.');
        }

        $event->update(['status' => EventStatus::Ended->value, 'end_at' => min($event->end_at, now())]);
        $this->notifications->eventEnded($event->refresh());

        return $event;
    }

    // ---------------------------------------------------------------- tasks

    public function addTask(Event $event, array $data): EventTask
    {
        $this->assertEditable($event);

        $type = TaskType::from($data['type']);
        $attributes = [
            'event_id' => $event->getKey(),
            'type' => $type->value,
            'title' => $data['title'],
            'xp_reward' => $data['xp_reward'] ?? 0,
            'point_reward' => $data['point_reward'] ?? 0,
            'is_required' => $data['is_required'] ?? true,
            'sort_order' => $data['sort_order'] ?? ((int) $event->tasks()->max('sort_order') + 1),
            'max_attempts' => $data['max_attempts'] ?? 1,
        ];

        switch ($type) {
            case TaskType::Quiz:
            case TaskType::Challenge:
                $taskable = $this->resolveTaskable($event, $type, (int) ($data['taskable_id'] ?? 0));
                $attributes['taskable_type'] = $taskable::class;
                $attributes['taskable_id'] = $taskable->getKey();
                break;

            case TaskType::MiniGame:
                $miniType = MiniGameType::tryFrom($data['minigame_type'] ?? '')
                    ?? throw EventException::because('Jenis mini game wajib dipilih.');
                $config = $this->games->get($miniType)->validateConfig($data['config'] ?? []);
                if (isset($data['config']['pass_score'])) {
                    $config['pass_score'] = min(max((int) $data['config']['pass_score'], 0), 100);
                }
                $attributes['minigame_type'] = $miniType->value;
                $attributes['config'] = $config;
                break;

            case TaskType::DailyLogin:
                $minDays = (int) config('event.min_login_days', 7);
                $days = (int) ($data['required_days'] ?? $minDays);
                if ($days < $minDays) {
                    throw EventException::because("Daily login minimal {$minDays} hari.");
                }
                if ($event->tasks()->where('type', TaskType::DailyLogin->value)->exists()) {
                    throw EventException::because('Satu event hanya boleh punya satu task daily login.');
                }
                $attributes['required_days'] = $days;
                $attributes['max_attempts'] = 1;
                break;
        }

        return EventTask::create($attributes);
    }

    public function updateTask(EventTask $task, array $data): EventTask
    {
        $event = $task->event;
        $this->assertEditable($event);

        $fields = array_intersect_key($data, array_flip([
            'title', 'xp_reward', 'point_reward', 'is_required', 'sort_order', 'max_attempts',
        ]));

        if ($task->type === TaskType::MiniGame && isset($data['config'])) {
            $config = $this->games->get($task->minigame_type)->validateConfig($data['config']);
            if (isset($data['config']['pass_score'])) {
                $config['pass_score'] = min(max((int) $data['config']['pass_score'], 0), 100);
            }
            $fields['config'] = $config;
        }

        if ($task->type === TaskType::DailyLogin && isset($data['required_days'])) {
            $minDays = (int) config('event.min_login_days', 7);
            if ((int) $data['required_days'] < $minDays) {
                throw EventException::because("Daily login minimal {$minDays} hari.");
            }
            $fields['required_days'] = (int) $data['required_days'];
        }

        $task->update($fields);

        return $task->refresh();
    }

    public function deleteTask(EventTask $task): void
    {
        $this->assertEditable($task->event);

        if (EventTaskProgress::where('event_task_id', $task->getKey())->exists()) {
            throw EventException::because('Task sudah dikerjakan member dan tidak bisa dihapus.');
        }

        // Achievement yang menunjuk task ini ikut hilang lewat cascade; hapus barisnya
        // lewat syncCustom bila perlu mengganti.
        $task->delete();
    }

    // -------------------------------------------------------------- helpers

    private function assertEditable(Event $event): void
    {
        if (! $event->status->isEditable()) {
            throw EventException::because('Event yang sudah berjalan atau berakhir tidak bisa diubah.');
        }
    }

    /** Quiz/Challenge harus milik event ini dan komunitas yang sama. */
    private function resolveTaskable(Event $event, TaskType $type, int $id): Model
    {
        $class = $type === TaskType::Quiz ? \App\Models\Quiz::class : \App\Models\Challenge::class;
        $label = $type === TaskType::Quiz ? 'Kuis' : 'Challenge';

        $taskable = $class::find($id)
            ?? throw EventException::because("{$label} tidak ditemukan.");

        if ((int) $taskable->event_id !== (int) $event->getKey()) {
            throw EventException::because("{$label} ini belum dibuat dengan tujuan event ini. Buat lewat form dengan pilihan 'Untuk: Event'.");
        }
        // Tidak semua tabel punya community_id (mis. quizzes); cek hanya bila kolomnya ada.
        $owner = $taskable->getAttribute('community_id');
        if ($owner !== null && (int) $owner !== (int) $event->community_id) {
            throw EventException::because("{$label} ini milik komunitas lain.");
        }

        return $taskable;
    }

    private function assertPublishable(Event $event): void
    {
        if ($event->start_at->lte(now())) {
            throw EventException::because('Waktu mulai sudah lewat. Ubah start_at sebelum publish.');
        }
        if ($event->end_at->lte($event->start_at)) {
            throw EventException::because('end_at harus setelah start_at.');
        }

        $tasks = $event->tasks()->get();

        if ($tasks->where('is_required', true)->isEmpty()) {
            throw EventException::because('Event butuh minimal satu task wajib.');
        }

        $login = $tasks->firstWhere('type', TaskType::DailyLogin);
        if ($login && $event->start_at->diffInDays($event->end_at) + 1 < $login->required_days) {
            throw EventException::because(
                "Rentang event kurang dari {$login->required_days} hari, task daily login mustahil diselesaikan."
            );
        }

        if (! EventAchievement::where('event_id', $event->getKey())->where('is_completion', true)->exists()) {
            throw EventException::because("Achievement 'Selesaikan Event' belum ada.");
        }
    }
}
