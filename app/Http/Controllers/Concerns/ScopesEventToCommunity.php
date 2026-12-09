<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Community;
use App\Models\Event;
use App\Models\EventTask;
use Illuminate\Support\Facades\Gate;

trait ScopesEventToCommunity
{
    /** Event harus milik komunitas di URL; kalau tidak, 404 (bukan 403, supaya id tidak bisa ditebak). */
    protected function eventIn(Community $community, Event $event): Event
    {
        abort_unless((int) $event->community_id === (int) $community->getKey(), 404);

        return $event;
    }

    protected function taskIn(Community $community, Event $event, EventTask $task): EventTask
    {
        $this->eventIn($community, $event);
        abort_unless((int) $task->event_id === (int) $event->getKey(), 404);

        return $task;
    }

    protected function canManageEvents(Community $community): bool
    {
        return Gate::allows('manage', $community);
    }
}
