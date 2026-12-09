<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventQuizQuestion extends Model
{
    use HasFactory;

    protected $table = 'event_quiz_questions';
    protected $primaryKey = 'event_quiz_questions_id';

    protected $fillable = [
        'event_task_id',
        'question',
        'options',
        'correct_option',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'correct_option' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Kunci jawaban tidak ikut ter-serialize secara tidak sengaja.
     * Hanya halaman pengelola yang secara eksplisit memunculkannya.
     */
    protected $hidden = ['correct_option'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(EventTask::class, 'event_task_id', 'event_tasks_id');
    }
}
