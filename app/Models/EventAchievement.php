<?php

namespace App\Models;

use App\Support\Event\ConditionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventAchievement extends Model
{
    protected $table = 'event_achievements';

    protected $primaryKey = 'event_achievements_id';

    protected $fillable = [
        'event_id',
        'achievement_id',
        'condition_type',
        'condition_value',
        'event_task_id',
        'is_completion',
    ];

    protected function casts(): array
    {
        return [
            'condition_type' => ConditionType::class,
            'condition_value' => 'integer',
            'is_completion' => 'boolean',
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
