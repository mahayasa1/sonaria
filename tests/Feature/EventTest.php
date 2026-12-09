<?php

use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\CommunityRole;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\MusicCategory;
use App\Models\Notification;
use App\Models\User;

require_once __DIR__.'/Support/event_helpers.php';

test('ketua can create an event and other members are notified', function () {
    $community = eventCommunity();
    $ketua = $community->owner;
    $member = eventMember($community, 'Member');

    $this->actingAs($ketua)
        ->postJson("/api/communities/{$community->communities_id}/events", eventPayload())
        ->assertCreated()
        ->assertJsonPath('title', 'Jam Session Akbar')
        ->assertJsonPath('created_by', $ketua->users_id);

    expect(Event::count())->toBe(1)
        ->and(Notification::where('user_id', $member->users_id)->count())->toBe(1)
        ->and(Notification::where('user_id', $ketua->users_id)->count())->toBe(0);
});

test('wakil ketua can create an event', function () {
    $community = eventCommunity();
    $wakil = eventMember($community, 'Wakil Ketua');

    $this->actingAs($wakil)
        ->postJson("/api/communities/{$community->communities_id}/events", eventPayload())
        ->assertCreated();
});

test('member and staff cannot create an event', function (string $roleName) {
    $community = eventCommunity();
    $user = eventMember($community, $roleName);

    $this->actingAs($user)
        ->postJson("/api/communities/{$community->communities_id}/events", eventPayload())
        ->assertForbidden();

    expect(Event::count())->toBe(0);
})->with(['Member', 'Staff']);

test('an event cannot be created in the past or end before it starts', function () {
    $community = eventCommunity();

    $this->actingAs($community->owner)
        ->postJson("/api/communities/{$community->communities_id}/events", eventPayload([
            'start_at' => now()->subDay()->toIso8601String(),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('start_at');

    $this->actingAs($community->owner)
        ->postJson("/api/communities/{$community->communities_id}/events", eventPayload([
            'end_at' => now()->addDay()->toIso8601String(),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_at');
});

test('any active member can join an event once', function () {
    $community = eventCommunity();
    $event = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $member = eventMember($community, 'Member');

    $this->actingAs($member)->postJson("/api/events/{$event->events_id}/join")
        ->assertOk()
        ->assertJsonPath('joined_by_me', true)
        ->assertJsonPath('participants_count', 1);

    $this->actingAs($member)->postJson("/api/events/{$event->events_id}/join")->assertOk();

    expect(EventParticipant::where('event_id', $event->events_id)->count())->toBe(1);
});

test('joining is refused once the quota is full', function () {
    $community = eventCommunity();
    $event = Event::factory()->withCapacity(1)->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);

    $first = eventMember($community, 'Member');
    $second = eventMember($community, 'Member');

    $this->actingAs($first)->postJson("/api/events/{$event->events_id}/join")->assertOk();
    $this->actingAs($second)->postJson("/api/events/{$event->events_id}/join")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('event');

    expect($event->participants()->count())->toBe(1);
});

test('joining or leaving a finished event is refused', function () {
    $community = eventCommunity();
    $event = Event::factory()->finished()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $member = eventMember($community, 'Member');

    $this->actingAs($member)->postJson("/api/events/{$event->events_id}/join")->assertUnprocessable();
    $this->actingAs($member)->postJson("/api/events/{$event->events_id}/leave")->assertUnprocessable();
});

test('a member can leave an event they joined', function () {
    $community = eventCommunity();
    $event = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $member = eventMember($community, 'Member');
    EventParticipant::create(['event_id' => $event->events_id, 'user_id' => $member->users_id]);

    $this->actingAs($member)->postJson("/api/events/{$event->events_id}/leave")
        ->assertOk()
        ->assertJsonPath('joined_by_me', false)
        ->assertJsonPath('participants_count', 0);
});

test('people outside the community cannot see or join its events', function () {
    $community = eventCommunity();
    $event = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->getJson("/api/events/{$event->events_id}")->assertForbidden();
    $this->actingAs($outsider)->getJson("/api/communities/{$community->communities_id}/events")->assertForbidden();
    $this->actingAs($outsider)->postJson("/api/events/{$event->events_id}/join")->assertForbidden();
});

test('ketua can update an event but cannot set the quota below current participants', function () {
    $community = eventCommunity();
    $event = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $participants = User::factory()->count(2)->create();
    foreach ($participants as $participant) {
        eventMember($community, 'Member', $participant);
        EventParticipant::create(['event_id' => $event->events_id, 'user_id' => $participant->users_id]);
    }

    $this->actingAs($community->owner)
        ->putJson("/api/events/{$event->events_id}", eventPayload(['max_participants' => 1]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('max_participants');

    $this->actingAs($community->owner)
        ->putJson("/api/events/{$event->events_id}", eventPayload(['title' => 'Judul Baru', 'max_participants' => 5]))
        ->assertOk()
        ->assertJsonPath('title', 'Judul Baru');

    expect(Notification::whereIn('user_id', $participants->pluck('users_id'))->count())->toBe(2);
});

test('a regular member cannot update or delete an event', function () {
    $community = eventCommunity();
    $event = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $member = eventMember($community, 'Member');

    $this->actingAs($member)->putJson("/api/events/{$event->events_id}", eventPayload())->assertForbidden();
    $this->actingAs($member)->deleteJson("/api/events/{$event->events_id}")->assertForbidden();

    expect(Event::count())->toBe(1);
});

test('deleting an event removes its participants and notifies them', function () {
    $community = eventCommunity();
    $event = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $member = eventMember($community, 'Member');
    EventParticipant::create(['event_id' => $event->events_id, 'user_id' => $member->users_id]);

    $this->actingAs(eventMember($community, 'Wakil Ketua'))
        ->deleteJson("/api/events/{$event->events_id}")
        ->assertOk();

    expect(Event::count())->toBe(0)
        ->and(EventParticipant::count())->toBe(0)
        ->and(Notification::where('user_id', $member->users_id)->count())->toBe(1);
});

test('the events page renders for a member and the manage page is restricted', function () {
    $community = eventCommunity();
    $member = eventMember($community, 'Member');
    Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);

    $this->actingAs($member)->get('/events')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/Index')->has('upcomingEvents', 1));

    $this->actingAs($member)->get('/manage/events')->assertForbidden();

    $this->actingAs($community->owner)->get('/manage/events')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Manage/Events'));
});

test('an event must have an end time and last at most 7 days', function () {
    $community = eventCommunity();
    $url = "/api/communities/{$community->communities_id}/events";

    $this->actingAs($community->owner)
        ->postJson($url, eventPayload(['end_at' => null]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_at');

    $this->actingAs($community->owner)
        ->postJson($url, eventPayload([
            'start_at' => now()->addDay()->toIso8601String(),
            'end_at' => now()->addDays(9)->toIso8601String(),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_at');

    $this->actingAs($community->owner)
        ->postJson($url, eventPayload([
            'start_at' => now()->addDay()->toIso8601String(),
            'end_at' => now()->addDays(8)->toIso8601String(),
        ]))
        ->assertCreated();
});
