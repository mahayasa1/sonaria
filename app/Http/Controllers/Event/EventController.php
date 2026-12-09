<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Concerns\ScopesEventToCommunity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\SyncEventAchievementsRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Community;
use App\Models\Event;
use App\Services\EventAchievementService;
use App\Services\EventLeaderboardService;
use App\Services\EventService;
use App\Support\Event\EventGuard;
use App\Support\Event\EventPresenter;
use App\Support\Event\EventStatus;
use App\Support\Event\MiniGames\MiniGameRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** API JSON modul Event (Ketua/Wakil mengelola, member membaca). */
class EventController extends Controller
{
    use ScopesEventToCommunity;

    public function __construct(
        private readonly EventService $events,
        private readonly EventAchievementService $achievements,
        private readonly EventLeaderboardService $leaderboard,
    ) {
    }

    public function index(Request $request, Community $community): JsonResponse
    {
        EventGuard::assertMember($community, $request->user()->users_id);

        $query = Event::where('community_id', $community->getKey())->latest('start_at');

        if (! $this->canManageEvents($community)) {
            $query->visibleToMembers();
        }

        return response()->json([
            'data' => $query->get()->map(fn (Event $e) => EventPresenter::event($e, false, $request->user()->users_id)),
        ]);
    }

    public function show(Request $request, Community $community, Event $event): JsonResponse
    {
        $this->eventIn($community, $event);
        $userId = (int) $request->user()->users_id;
        EventGuard::assertMember($community, $userId);

        $manager = $this->canManageEvents($community);
        abort_if($event->status === EventStatus::Draft && ! $manager, 404);

        return response()->json([
            'data' => EventPresenter::event($event, $manager, $userId),
            'achievements' => EventPresenter::achievements($event),
            'leaderboard' => $this->leaderboard->top($event, 10),
            'me' => $this->leaderboard->mine($event, $userId),
        ]);
    }

    public function store(StoreEventRequest $request, Community $community): JsonResponse
    {
        Gate::authorize('manage', $community);

        $event = $this->events->create($community, (int) $request->user()->users_id, $request->validated());

        return response()->json(['data' => EventPresenter::event($event, true)], 201);
    }

    public function update(UpdateEventRequest $request, Community $community, Event $event): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->eventIn($community, $event);

        $event = $this->events->update($event, $request->validated());

        return response()->json(['data' => EventPresenter::event($event, true)]);
    }

    public function publish(Community $community, Event $event): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->eventIn($community, $event);

        return response()->json(['data' => EventPresenter::event($this->events->publish($event), true)]);
    }

    public function cancel(Community $community, Event $event): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->eventIn($community, $event);

        return response()->json(['data' => EventPresenter::event($this->events->cancel($event), true)]);
    }

    public function close(Community $community, Event $event): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->eventIn($community, $event);

        return response()->json(['data' => EventPresenter::event($this->events->close($event), true)]);
    }

    public function syncAchievements(SyncEventAchievementsRequest $request, Community $community, Event $event): JsonResponse
    {
        Gate::authorize('manage', $community);
        $this->eventIn($community, $event);

        $this->achievements->syncCustom($event, $request->validated('achievements'));

        return response()->json(['achievements' => EventPresenter::achievements($event)]);
    }

    public function leaderboard(Request $request, Community $community, Event $event): JsonResponse
    {
        $this->eventIn($community, $event);
        $userId = (int) $request->user()->users_id;
        EventGuard::assertMember($community, $userId);
        abort_if($event->status === EventStatus::Draft && ! $this->canManageEvents($community), 404);

        return response()->json([
            'final' => $event->isFinal(),
            'note' => $event->isFinal() ? null : 'Peringkat sementara, masih ada review berjalan.',
            'data' => $this->leaderboard->top($event, 100),
            'me' => $this->leaderboard->mine($event, $userId),
        ]);
    }

    public function minigames(Community $community, MiniGameRegistry $registry): JsonResponse
    {
        Gate::authorize('manage', $community);

        return response()->json(['data' => $registry->catalog()]);
    }
}
