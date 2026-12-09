<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\ResolvesActiveCommunity;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventWebController extends Controller
{
    use ResolvesActiveCommunity;

    /**
     * Mirror App\Http\Controllers\Api\EventController::index: event yang
     * akan datang (terdekat dulu) dan yang sudah selesai (terbaru dulu).
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $membership = $this->activeMembership($user);

        if (! $membership) {
            return redirect()->route('communities.index')
                ->with('error', 'Gabung ke sebuah komunitas dulu untuk melihat Event.');
        }

        $community = $membership->community;

        return Inertia::render('Events/Index', [
            'community' => $community,
            'upcomingEvents' => $community->events()
                ->withParticipation($user)
                ->notFinished()
                ->orderBy('start_at')
                ->get(),
            'pastEvents' => $community->events()
                ->withParticipation($user)
                ->finished()
                ->orderByDesc('start_at')
                ->limit(20)
                ->get(),
            'canManage' => $user->can('manage', $community),
            'communityRole' => $membership->role->role_name,
        ]);
    }

    public function show(Request $request, Event $event, EventTaskService $tasks): Response
    {
        $user = $request->user();
        $this->authorize('participate', $event->community);

        $event = Event::withParticipation($user)
            ->with(['community', 'creator:users_id,name', 'attendees:users_id,name'])
            ->findOrFail($event->getKey());

        return Inertia::render('Events/Show', [
            'event' => $event,
            'canManage' => $user->can('manage', $event->community),
            'communityRole' => $this->activeMembership($user)?->role?->role_name,
            'eventWindow' => $tasks->windowState($event),
            'totalDays' => $tasks->totalDays($event),
            'tasks' => $tasks->present($event, $user),
            'myXp' => $tasks->totalXpFor($event, $user),
            'leaderboard' => $tasks->leaderboard($event),
        ]);
    }
}
