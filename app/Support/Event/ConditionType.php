<?php

namespace App\Support\Event;

enum ConditionType: string
{
    case Completion = 'completion';
    case LoginDays = 'login_days';
    case TaskDone = 'task_done';
    case GameScore = 'game_score';
    case TotalPoint = 'total_point';

    /** Syarat yang wajib menunjuk ke satu task. */
    public function needsTask(): bool
    {
        return in_array($this, [self::TaskDone, self::GameScore], true);
    }
}
