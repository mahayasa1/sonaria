<?php

namespace App\Support\Event;

enum TaskType: string
{
    case Quiz = 'Quiz';
    case Challenge = 'Challenge';
    case MiniGame = 'MiniGame';
    case DailyLogin = 'DailyLogin';
}
