<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Concerns\ScopesEventToCommunity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\SubmitGameRequest;
use App\Models\Community;
use App\Models\Event;
use App\Models\EventGameSession;
use App\Models\EventTask;
use App\Services\EventGameService;
use App\Services\EventTaskService;
use App\Support\Event\EventException;
use App\Support\Event\EventGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Aksi member di dalam event: klaim login harian dan mini game.
 * Kuis dan challenge tetap lewat controller lama, yang memanggil EventTaskService.
 */
class EventActivityController extends Controller
{
    use ScopesEventToCommunity;

    public function __construct(
        private readonly EventTaskService $tasks,
        private readonly EventGameService $games,
    ) {
    }

    public function claimLogin(Request $request, Community $community, Event $event, EventTask $task): JsonResponse
    {
        $this->taskIn($community, $event, $task);

        return response()->json([
            'data' => $this->tasks->claimDailyLogin($task, $community, (int) $request->user()->users_id),
        ]);
    }

    public function startGame(Request $request, Community $community, Event $event, EventTask $task): JsonResponse
    {
        $this->taskIn($community, $event, $task);
        $userId = (int) $request->user()->users_id;
        EventGuard::assertMember($community, $userId);

        return response()->json(['data' => $this->games->start($task, $userId)]);
    }

    public function submitGame(SubmitGameRequest $request, Community $community, Event $event, EventTask $task, EventGameSession $session): JsonResponse
    {
        $this->taskIn($community, $event, $task);
        $userId = (int) $request->user()->users_id;
        EventGuard::assertMember($community, $userId);

        if ((int) $session->event_task_id !== (int) $task->getKey()) {
            throw EventException::because('Sesi tidak cocok dengan task ini.');
        }

        return response()->json([
            'data' => $this->games->submit($session, $userId, $request->validated('answers')),
        ]);
    }
}
