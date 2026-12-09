<?php

namespace App\Models;

use App\Support\Event\EventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $table = 'events';

    protected $primaryKey = 'events_id';

    protected $fillable = [
        'community_id',
        'created_by',
        'title',
        'description',
        'banner',
        'start_at',
        'end_at',
        'status',
        'bonus_xp',
        'bonus_point',
        'published_at',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'published_at' => 'datetime',
            'finalized_at' => 'datetime',
            'bonus_xp' => 'integer',
            'bonus_point' => 'integer',
        ];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class, 'community_id', 'communities_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'users_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class, 'event_id', 'events_id')->orderBy('sort_order');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EventParticipant::class, 'event_id', 'events_id');
    }

    public function eventAchievements(): HasMany
    {
        return $this->hasMany(EventAchievement::class, 'event_id', 'events_id');
    }

    /** Event yang terlihat oleh member biasa (bukan draft). */
    public function scopeVisibleToMembers($query)
    {
        return $query->where('status', '!=', EventStatus::Draft->value);
    }

    /** Task boleh dikerjakan: status Active dan di dalam rentang waktu. */
    public function isRunning(): bool
    {
        return $this->status === EventStatus::Active
            && now()->gte($this->start_at)
            && now()->lt($this->end_at);
    }

    public function isFinal(): bool
    {
        return $this->finalized_at !== null;
    }
}
