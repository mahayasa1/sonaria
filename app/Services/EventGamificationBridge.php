<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Event;
use App\Models\EventDailyLogin;
use App\Models\EventTask;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SATU-SATUNYA tempat modul Event menyentuh GamificationService dan tabel
 * achievements/user_achievements. Sudah dihubungkan ke signature asli:
 *
 *   addXp(User, int $amount, ?int $categoryId, ?string $note)
 *   addPoint(User, int $amount, string $activity, ?string $referenceType, ?int $referenceId, ?string $description, ?int $categoryId)
 *   unlockAchievement(User, string $triggerKey)
 *
 * Konsekuensi desain GamificationService:
 *  - xp_logs adalah log snapshot level (tanpa kolom sumber), jadi jejak XP event
 *    ada di event_participants.total_xp; jejak point ada di point_logs lewat
 *    reference_type/reference_id.
 *  - Achievement diberikan lewat trigger_key, jadi tiap achievement event
 *    diberi trigger_key unik ("ev{id}_xxxxxx").
 *  - Popup XP/level/achievement di frontend datang dari RewardCollector yang
 *    sudah dipanggil di dalam GamificationService, jadi ikut otomatis.
 */
class EventGamificationBridge
{
    public function __construct(private readonly GamificationService $gamification)
    {
    }

    public function grantXp(int $userId, int $xp, string $sourceType, int $sourceId, int $eventId): void
    {
        $title = Event::whereKey($eventId)->value('title') ?? 'Event';

        $this->gamification->addXp(
            User::findOrFail($userId),
            $xp,
            null,
            'Event: '.$title.' ('.$this->label($sourceType).')',
        );
    }

    public function grantPoint(int $userId, int $point, string $sourceType, int $sourceId, int $eventId): void
    {
        $title = Event::whereKey($eventId)->value('title') ?? 'Event';

        $this->gamification->addPoint(
            User::findOrFail($userId),
            $point,
            $this->activity($sourceType),
            $this->referenceClass($sourceType),
            $sourceId,
            'Event: '.$title,
        );
    }

    /** Aman dipanggil berulang: GamificationService::unlockAchievement sudah cek "sudah punya". */
    public function unlockAchievement(int $userId, int $achievementId): void
    {
        $achievement = Achievement::where('achievements_id', $achievementId)->first();

        if (! $achievement || ! $achievement->trigger_key) {
            return;
        }

        $this->gamification->unlockAchievement(User::findOrFail($userId), $achievement->trigger_key);
    }

    public function hasAchievement(int $userId, int $achievementId): bool
    {
        return UserAchievement::where('user_id', $userId)
            ->where('achievement_id', $achievementId)
            ->exists();
    }

    /**
     * Buat baris achievements milik event. Kolom yang saya TAHU dari kodemu:
     * title, trigger_key, xp_reward, point_reward. event_id dari migration modul ini.
     * description hanya diisi bila kolomnya ada. Hadiah XP/point achievement = 0
     * (hadiah event hanya task + bonus selesai).
     */
    public function createAchievement(Event $event, array $data): int
    {
        $row = [
            'title' => $data['name'],
            'trigger_key' => 'ev'.$event->getKey().'_'.Str::lower(Str::random(8)),
            'xp_reward' => 0,
            'point_reward' => 0,
            'event_id' => $event->getKey(),
        ];

        if (Schema::hasColumn('achievements', 'description')) {
            $row['description'] = $data['description'] ?? null;
        }

        $achievement = new Achievement();
        $achievement->forceFill($row)->save();

        return (int) $achievement->getKey();
    }

    public function deleteAchievement(int $achievementId): void
    {
        Achievement::where('achievements_id', $achievementId)->delete();
    }

    private function referenceClass(string $sourceType): string
    {
        return match ($sourceType) {
            'event_task' => EventTask::class,
            'event_login' => EventDailyLogin::class,
            default => Event::class, // event_bonus
        };
    }

    private function activity(string $sourceType): string
    {
        return match ($sourceType) {
            'event_task' => 'Event Task Reward',
            'event_login' => 'Event Login Reward',
            default => 'Event Bonus',
        };
    }

    private function label(string $sourceType): string
    {
        return match ($sourceType) {
            'event_task' => 'task',
            'event_login' => 'login harian',
            default => 'bonus selesai',
        };
    }
}
