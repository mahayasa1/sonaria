<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventParticipant extends Model
{
    protected $table = 'event_participants';

    protected $primaryKey = 'event_participants_id';

    protected $fillable = [
        'event_id',
        'user_id',
        'total_xp',
        'total_point',
        'completed_at',
        'bonus_claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_xp' => 'integer',
            'total_point' => 'integer',
            'completed_at' => 'datetime',
            'bonus_claimed_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'events_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'users_id');
    }
}
