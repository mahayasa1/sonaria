<?php

namespace App\Models;

use App\Support\Event\ProgressStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTaskProgress extends Model
{
    protected $table = 'event_task_progress';

    protected $primaryKey = 'event_task_progress_id';

    protected $fillable = [
        'event_task_id',
        'user_id',
        'status',
        'score',
        'attempts',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'reward_claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProgressStatus::class,
            'score' => 'integer',
            'attempts' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'reward_claimed_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'users_id');
    }

    public function isRewarded(): bool
    {
        return $this->reward_claimed_at !== null;
    }
}
