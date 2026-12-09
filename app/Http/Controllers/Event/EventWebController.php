<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Concerns\ScopesEventToCommunity;
use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Event;
use App\Services\EventLeaderboardService;
use App\Support\Event\EventGuard;
use App\Support\Event\EventPresenter;
use App\Support\Event\EventStatus;
use App\Support\Event\MiniGames\MiniGameRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Inertia. Nama komponen React di bawah adalah asumsi; samakan dengan
 * file di resources/js/pages milikmu.
 */
class EventWebController extends Controller
{
    use ScopesEventToCommunity;

    public function __construct(private readonly EventLeaderboardService $leaderboard)
    {
    }

    /** Daftar event untuk member. */
    public function index(Request $request, Community $community): Response
    {
        $userId = (int) $request->user()->users_id;
        EventGuard::assertMember($community, $userId);

        $events = Event::where('community_id', $community->getKey())
            ->visibleToMembers()
            ->latest('start_at')
            ->get()
            ->map(fn (Event $e) => EventPresenter::event($e, false, $userId));

        return Inertia::render('Event/Index', [
            'community' => ['id' => $community->getKey(), 'name' => $community->name],
            'events' => $events,
        ]);
    }

    /** Detail event: task, progres milikku, dan leaderboard. Setelah Ended, hanya leaderboard + ringkasan. */
    public function show(Request $request, Community $community, Event $event): Response
    {
        $this->eventIn($community, $event);
        $userId = (int) $request->user()->users_id;
        EventGuard::assertMember($community, $userId);

        $manager = $this->canManageEvents($community);
        abort_if($event->status === EventStatus::Draft && ! $manager, 404);

        $locked = $event->status !== EventStatus::Active;
        $payload = EventPresenter::event($event, false, $userId);

        // Event terkunci: task tidak dikirim sebagai item yang bisa dibuka,
        // hanya ringkasan hasil milik user.
        if ($locked && in_array($event->status, [EventStatus::Ended], true)) {
            $payload['tasks'] = collect($payload['tasks'])
                ->map(fn ($t) => array_intersect_key($t, array_flip(['id', 'type', 'title', 'my_progress'])))
                ->all();
        }

        return Inertia::render('Event/Show', [
            'community' => ['id' => $community->getKey(), 'name' => $community->name],
            'event' => $payload,
            'achievements' => EventPresenter::achievements($event),
            'leaderboard' => $this->leaderboard->top($event, 50),
            'leaderboardFinal' => $event->isFinal(),
            'me' => $this->leaderboard->mine($event, $userId),
        ]);
    }

    /** Daftar event untuk Ketua/Wakil. */
    public function manage(Request $request, Community $community): Response
    {
        Gate::authorize('manage', $community);

        return Inertia::render('Manage/Events', [
            'community' => ['id' => $community->getKey(), 'name' => $community->name],
            'events' => Event::where('community_id', $community->getKey())
                ->latest('start_at')
                ->get()
                ->map(fn (Event $e) => EventPresenter::event($e, true)),
        ]);
    }

    /** Form buat/ubah event beserta task dan achievement-nya. */
    public function form(Request $request, Community $community, ?Event $event = null): Response
    {
        Gate::authorize('manage', $community);

        if ($event) {
            $this->eventIn($community, $event);
        }

        return Inertia::render('Manage/EventCreate', [
            'community' => ['id' => $community->getKey(), 'name' => $community->name],
            'event' => $event ? EventPresenter::event($event, true) : null,
            'achievements' => $event ? EventPresenter::achievements($event) : [],
            'minigames' => app(MiniGameRegistry::class)->catalog(),
        ]);
    }
}
