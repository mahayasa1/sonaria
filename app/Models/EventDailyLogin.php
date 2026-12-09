<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventDailyLogin extends Model
{
    protected $table = 'event_daily_logins';

    protected $primaryKey = 'event_daily_logins_id';

    protected $fillable = [
        'event_id',
        'event_task_id',
        'user_id',
        'login_date',
        'reward_claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'login_date' => 'date',
            'reward_claimed_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'events_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(EventTask::class, 'event_task_id', 'event_tasks_id');
    }
}
