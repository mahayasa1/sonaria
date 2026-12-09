<?php

namespace App\Support\Event;

enum EventStatus: string
{
    case Draft = 'Draft';
    case Scheduled = 'Scheduled';
    case Active = 'Active';
    case Ended = 'Ended';
    case Cancelled = 'Cancelled';

    /** Event masih boleh diubah isinya oleh Ketua/Wakil. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Scheduled], true);
    }
}
