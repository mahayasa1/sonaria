<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Concerns\ScopesEventToCommunity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventTaskRequest;
use App\Http\Requests\Event\UpdateEventTaskRequest;
use App\Models\Community;
use App\Models\Event;
use App\Models\EventTask;
use App\Services\EventService;
use App\Support\Event\EventPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** Ketua/Wakil menyusun task event. */
class EventTaskController extends Controller
{
    use ScopesEventToCommunity;

    public function __construct(private readonly EventService $events)
    {
    }

    public function store(StoreEventTaskRequest $request, Community $community, Event $event): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->eventIn($community, $event);

        $task = $this->events->addTask($event, $request->validated());

        return response()->json(['data' => EventPresenter::task($task, true)], 201);
    }

    public function update(UpdateEventTaskRequest $request, Community $community, Event $event, EventTask $task): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->taskIn($community, $event, $task);

        return response()->json([
            'data' => EventPresenter::task($this->events->updateTask($task, $request->validated()), true),
        ]);
    }

    public function destroy(Community $community, Event $event, EventTask $task): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->taskIn($community, $event, $task);

        $this->events->deleteTask($task);

        return response()->json(['message' => 'Task dihapus.']);
    }
}
