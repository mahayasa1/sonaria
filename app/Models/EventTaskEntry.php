<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTaskEntry extends Model
{
    use HasFactory;

    protected $table = 'event_task_entries';
    protected $primaryKey = 'event_task_entries_id';

    protected $fillable = [
        'event_task_id',
        'user_id',
        'day_index',
        'answers',
        'score',
        'submission',
        'xp_awarded',
    ];

    protected $casts = [
        'answers' => 'array',
        'day_index' => 'integer',
        'score' => 'integer',
        'xp_awarded' => 'integer',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(EventTask::class, 'event_task_id', 'event_tasks_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'users_id');
    }
}
