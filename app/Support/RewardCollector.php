<?php

namespace App\Support;

/**
 * Menampung semua reward (XP, naik level, badge, achievement, main quest tuntas)
 * yang terjadi selama SATU request, per user. Diisi oleh GamificationService,
 * dibaca oleh middleware AttachRewards untuk ditempelkan ke response JSON.
 * Didaftarkan sebagai scoped binding (lihat AppServiceProvider).
 */
class RewardCollector
{
    protected array $xp = [];
    protected array $badges = [];
    protected array $achievements = [];
    protected array $mainQuests = [];

    public function recordXp(int $userId, int $gained, ?string $source, array $before, array $after, bool $leveledUp): void
    {
        if (! isset($this->xp[$userId])) {
            $this->xp[$userId] = [
                'gained' => 0,
                'sources' => [],
                'before' => $before,   // snapshot level SEBELUM request ini
                'after' => $after,
                'leveled_up' => false,
            ];
        }

        $this->xp[$userId]['gained'] += $gained;
        $this->xp[$userId]['after'] = $after;
        $this->xp[$userId]['leveled_up'] = $this->xp[$userId]['leveled_up'] || $leveledUp;

        if ($source) {
            $this->xp[$userId]['sources'][] = $source;
        }
    }

    public function recordBadge(int $userId, string $name): void
    {
        $this->badges[$userId][] = ['name' => $name];
    }

    public function recordAchievement(int $userId, string $title): void
    {
        $this->achievements[$userId][] = ['title' => $title];
    }

    public function recordMainQuest(int $userId, string $title): void
    {
        $this->mainQuests[$userId][] = ['title' => $title];
    }

    /** Reward milik $userId, atau null kalau tidak ada. */
    public function forUser(int $userId): ?array
    {
        $out = array_filter([
            'xp' => $this->xp[$userId] ?? null,
            'badges' => $this->badges[$userId] ?? null,
            'achievements' => $this->achievements[$userId] ?? null,
            'main_quests' => $this->mainQuests[$userId] ?? null,
        ]);

        return $out ?: null;
    }
}
