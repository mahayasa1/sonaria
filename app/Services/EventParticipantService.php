<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;

/**
 * Semua member komunitas otomatis ikut event. Baris peserta dibuat saat member
 * pertama kali mengerjakan task atau membuka event (lazy), jadi member yang
 * bergabung ke komunitas setelah event dipublish tetap ikut.
 */
class EventParticipantService
{
    public function ensure(Event $event, int $userId): EventParticipant
    {
        return EventParticipant::createOrFirst(
            ['event_id' => $event->getKey(), 'user_id' => $userId],
            ['total_xp' => 0, 'total_point' => 0],
        );
    }
}
