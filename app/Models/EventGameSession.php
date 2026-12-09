<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventGameSession extends Model
{
    protected $table = 'event_game_sessions';

    protected $primaryKey = 'event_game_sessions_id';

    protected $fillable = [
        'event_task_id',
        'user_id',
        'seed',
        'state',
        'min_seconds',
        'started_at',
        'expires_at',
        'submitted_at',
        'score',
    ];

    /** state berisi kunci jawaban: jangan pernah ikut ke respons API. */
    protected $hidden = ['state', 'seed'];

    protected function casts(): array
    {
        return [
            'state' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'integer',
            'min_seconds' => 'integer',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(EventTask::class, 'event_task_id', 'event_tasks_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'users_id');
    }

    public function isOpen(): bool
    {
        return $this->submitted_at === null && now()->lte($this->expires_at);
    }
}
