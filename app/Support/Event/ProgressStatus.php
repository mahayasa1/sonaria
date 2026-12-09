<?php

namespace App\Support\Event;

enum ProgressStatus: string
{
    case InProgress = 'InProgress';
    case Pending = 'Pending';
    case Approved = 'Approved';
    case Rejected = 'Rejected';
    case Completed = 'Completed';
    case Expired = 'Expired';
}
