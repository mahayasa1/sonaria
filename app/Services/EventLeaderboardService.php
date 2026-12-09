<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;

/**
 * Leaderboard event terpisah dari leaderboard global. Urutan: total point,
 * lalu total XP. Peserta dengan skor sama berbagi peringkat yang sama.
 */
class EventLeaderboardService
{
    /** @return list<array{rank:int,user_id:int,name:?string,total_xp:int,total_point:int,completed:bool}> */
    public function top(Event $event, int $limit = 50): array
    {
        $rows = EventParticipant::with('user')
            ->where('event_id', $event->getKey())
            ->where(fn ($q) => $q->where('total_point', '>', 0)->orWhere('total_xp', '>', 0))
            ->orderByDesc('total_point')
            ->orderByDesc('total_xp')
            ->orderBy('event_participants_id')
            ->limit($limit)
            ->get();

        $result = [];
        $rank = 0;
        $prev = null;

        foreach ($rows as $i => $row) {
            $key = $row->total_point.'|'.$row->total_xp;
            if ($key !== $prev) {
                $rank = $i + 1;
                $prev = $key;
            }

            $result[] = [
                'rank' => $rank,
                'user_id' => (int) $row->user_id,
                'name' => $row->user?->name,
                'total_xp' => $row->total_xp,
                'total_point' => $row->total_point,
                'completed' => $row->completed_at !== null,
            ];
        }

        return $result;
    }

    /** @return array{rank:?int,total_xp:int,total_point:int,completed:bool} */
    public function mine(Event $event, int $userId): array
    {
        $me = EventParticipant::where('event_id', $event->getKey())->where('user_id', $userId)->first();

        if (! $me || ($me->total_point === 0 && $me->total_xp === 0)) {
            return ['rank' => null, 'total_xp' => 0, 'total_point' => 0, 'completed' => false];
        }

        $ahead = EventParticipant::where('event_id', $event->getKey())
            ->where(function ($q) use ($me) {
                $q->where('total_point', '>', $me->total_point)
                    ->orWhere(fn ($q2) => $q2->where('total_point', $me->total_point)->where('total_xp', '>', $me->total_xp));
            })
            ->count();

        return [
            'rank' => $ahead + 1,
            'total_xp' => $me->total_xp,
            'total_point' => $me->total_point,
            'completed' => $me->completed_at !== null,
        ];
    }
}
