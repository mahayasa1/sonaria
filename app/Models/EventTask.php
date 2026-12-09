<?php

namespace App\Models;

use App\Support\Event\MiniGameType;
use App\Support\Event\TaskType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EventTask extends Model
{
    protected $table = 'event_tasks';

    protected $primaryKey = 'event_tasks_id';

    protected $fillable = [
        'event_id',
        'type',
        'taskable_type',
        'taskable_id',
        'minigame_type',
        'config',
        'title',
        'xp_reward',
        'point_reward',
        'is_required',
        'sort_order',
        'max_attempts',
        'required_days',
    ];

    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'minigame_type' => MiniGameType::class,
            'config' => 'array',
            'is_required' => 'boolean',
            'xp_reward' => 'integer',
            'point_reward' => 'integer',
            'sort_order' => 'integer',
            'max_attempts' => 'integer',
            'required_days' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'events_id');
    }

    public function taskable(): MorphTo
    {
        // ownerKey sengaja kosong: Quiz (quizzes_id) dan Challenge (challenges_id)
        // punya primary key berbeda, Laravel memakai key milik model masing-masing.
        return $this->morphTo('taskable', 'taskable_type', 'taskable_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(EventTaskProgress::class, 'event_task_id', 'event_tasks_id');
    }

    public function gameSessions(): HasMany
    {
        return $this->hasMany(EventGameSession::class, 'event_task_id', 'event_tasks_id');
    }
}
