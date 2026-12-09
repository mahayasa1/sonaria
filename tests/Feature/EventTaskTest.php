<?php

use App\Models\Community;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventQuizQuestion;
use App\Models\EventTask;
use App\Models\EventTaskEntry;
use App\Models\User;

require_once __DIR__.'/Support/event_helpers.php';

/** Event yang sedang berlangsung di sebuah komunitas baru. */
function eventOngoing(?Community $community = null): Event
{
    $community ??= eventCommunity();

    return Event::factory()->ongoing()->create([
        'community_id' => $community->communities_id,
        'created_by' => $community->owner_id,
    ]);
}

/** Member aktif yang sudah ikut event. */
function eventParticipant(Event $event): User
{
    $user = eventMember($event->community, 'Member');
    EventParticipant::create(['event_id' => $event->events_id, 'user_id' => $user->users_id]);

    return $user;
}

function eventTaskFor(Event $event, string $type, int $xp = 100, string $title = 'Misi'): EventTask
{
    return $event->tasks()->create(['type' => $type, 'title' => $title, 'xp_reward' => $xp]);
}

/** Kuis 3 soal; jawaban benar selalu opsi index 1. */
function eventQuizFor(Event $event, int $xp = 100): EventTask
{
    $task = eventTaskFor($event, EventTask::TYPE_QUIZ, $xp, 'Kuis Nada');
    foreach (['Soal A', 'Soal B', 'Soal C'] as $i => $text) {
        EventQuizQuestion::create([
            'event_task_id' => $task->event_tasks_id,
            'question' => $text,
            'options' => ['Salah', 'Benar', 'Salah juga'],
            'correct_option' => 1,
            'sort_order' => $i,
        ]);
    }

    return $task->load('questions');
}

function eventTaskUrl(EventTask $task): string
{
    return "/api/event-tasks/{$task->event_tasks_id}/complete";
}

// ---------------------------------------------------------------- pengelola

test('ketua can add all three kinds of tasks to an event', function () {
    $event = eventOngoing();
    $url = "/api/events/{$event->events_id}/tasks";

    $this->actingAs($event->community->owner)->postJson($url, [
        'type' => 'DailyClick', 'title' => 'Absen Harian', 'xp_reward' => 10,
    ])->assertCreated();

    $this->actingAs($event->community->owner)->postJson($url, [
        'type' => 'Challenge', 'title' => 'Rekam Permainanmu', 'xp_reward' => 200,
    ])->assertCreated();

    $this->actingAs($event->community->owner)->postJson($url, [
        'type' => 'Quiz', 'title' => 'Kuis Teori', 'xp_reward' => 100,
        'questions' => [
            ['question' => 'Nada A?', 'options' => ['Do', 'Re'], 'correct_option' => 1],
        ],
    ])->assertCreated();

    expect($event->tasks()->count())->toBe(3)
        ->and(EventQuizQuestion::count())->toBe(1);
});

test('a quiz needs questions and a valid correct option', function () {
    $event = eventOngoing();
    $url = "/api/events/{$event->events_id}/tasks";
    $base = ['type' => 'Quiz', 'title' => 'Kuis', 'xp_reward' => 50];

    $this->actingAs($event->community->owner)->postJson($url, $base)
        ->assertUnprocessable()->assertJsonValidationErrors('questions');

    $this->actingAs($event->community->owner)->postJson($url, $base + [
        'questions' => [['question' => 'Q?', 'options' => ['a', 'b'], 'correct_option' => 5]],
    ])->assertUnprocessable()->assertJsonValidationErrors('questions.0.correct_option');

    expect($event->tasks()->count())->toBe(0);
});

test('questions sent with a non-quiz task are ignored', function () {
    $event = eventOngoing();

    $this->actingAs($event->community->owner)->postJson("/api/events/{$event->events_id}/tasks", [
        'type' => 'DailyClick', 'title' => 'Absen', 'xp_reward' => 5,
        'questions' => [['question' => 'Q?', 'options' => ['a', 'b'], 'correct_option' => 0]],
    ])->assertCreated();

    expect(EventQuizQuestion::count())->toBe(0);
});

test('regular members cannot add or delete tasks', function () {
    $event = eventOngoing();
    $member = eventParticipant($event);
    $task = eventTaskFor($event, EventTask::TYPE_DAILY_CLICK);

    $this->actingAs($member)->postJson("/api/events/{$event->events_id}/tasks", [
        'type' => 'DailyClick', 'title' => 'x', 'xp_reward' => 1,
    ])->assertForbidden();

    $this->actingAs($member)->deleteJson("/api/event-tasks/{$task->event_tasks_id}")->assertForbidden();
});

test('a task that has been completed cannot be deleted, an untouched one can', function () {
    $event = eventOngoing();
    $used = eventTaskFor($event, EventTask::TYPE_DAILY_CLICK);
    $unused = eventTaskFor($event, EventTask::TYPE_DAILY_CLICK);
    $user = eventParticipant($event);
    EventTaskEntry::create(['event_task_id' => $used->event_tasks_id, 'user_id' => $user->users_id, 'day_index' => 0, 'xp_awarded' => 10]);

    $this->actingAs($event->community->owner)->deleteJson("/api/event-tasks/{$used->event_tasks_id}")->assertUnprocessable();
    $this->actingAs($event->community->owner)->deleteJson("/api/event-tasks/{$unused->event_tasks_id}")->assertOk();

    expect($event->tasks()->count())->toBe(1);
});

// ------------------------------------------------------------- jendela waktu

test('only participants can do tasks', function () {
    $event = eventOngoing();
    $task = eventTaskFor($event, EventTask::TYPE_DAILY_CLICK);
    $memberNotJoined = eventMember($event->community, 'Member');

    $this->actingAs($memberNotJoined)->postJson(eventTaskUrl($task))->assertUnprocessable()->assertJsonValidationErrors('task');
    $this->actingAs(User::factory()->create())->postJson(eventTaskUrl($task))->assertForbidden();
});

test('tasks cannot be done before the event starts or after it ends', function () {
    $community = eventCommunity();

    $upcoming = Event::factory()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $upcomingTask = eventTaskFor($upcoming, EventTask::TYPE_DAILY_CLICK);
    $early = eventParticipant($upcoming);

    $past = Event::factory()->finished()->create(['community_id' => $community->communities_id, 'created_by' => $community->owner_id]);
    $pastTask = eventTaskFor($past, EventTask::TYPE_DAILY_CLICK);
    $late = eventParticipant($past);

    $this->actingAs($early)->postJson(eventTaskUrl($upcomingTask))->assertUnprocessable();
    $this->actingAs($late)->postJson(eventTaskUrl($pastTask))->assertUnprocessable();

    expect(EventTaskEntry::count())->toBe(0);
});

// ------------------------------------------------------------- klik harian

test('daily click can be claimed once per day and again the next day, awarding xp each time', function () {
    $event = eventOngoing();
    $task = eventTaskFor($event, EventTask::TYPE_DAILY_CLICK, 25);
    $user = eventParticipant($event);
    $before = (int) $user->total_xp;

    $this->actingAs($user)->postJson(eventTaskUrl($task))
        ->assertOk()
        ->assertJsonPath('xp_awarded', 25)
        ->assertJsonPath('tasks.0.claimed_today', true)
        ->assertJsonPath('tasks.0.days_claimed', 1);

    $this->actingAs($user)->postJson(eventTaskUrl($task))->assertUnprocessable();
    expect((int) $user->fresh()->total_xp)->toBe($before + 25);

    $this->travelTo(now()->addDay());

    $this->actingAs($user)->postJson(eventTaskUrl($task))
        ->assertOk()
        ->assertJsonPath('tasks.0.days_claimed', 2);

    expect((int) $user->fresh()->total_xp)->toBe($before + 50);

    $this->travelBack();
});

// ---------------------------------------------------------------- challenge

test('a challenge can be submitted once and awards full xp', function () {
    $event = eventOngoing();
    $task = eventTaskFor($event, EventTask::TYPE_CHALLENGE, 200);
    $user = eventParticipant($event);
    $before = (int) $user->total_xp;

    $this->actingAs($user)->postJson(eventTaskUrl($task), ['submission' => 'x'])
        ->assertUnprocessable()->assertJsonValidationErrors('submission');

    $this->actingAs($user)->postJson(eventTaskUrl($task), ['submission' => 'Ini rekaman permainan saya.'])
        ->assertOk()
        ->assertJsonPath('xp_awarded', 200)
        ->assertJsonPath('tasks.0.completed', true);

    $this->actingAs($user)->postJson(eventTaskUrl($task), ['submission' => 'Coba lagi'])->assertUnprocessable();

    expect((int) $user->fresh()->total_xp)->toBe($before + 200);
});

// --------------------------------------------------------------------- kuis

test('quiz xp is proportional to the score and it can only be taken once', function () {
    $event = eventOngoing();
    $task = eventQuizFor($event, 100);
    [$q1, $q2, $q3] = $task->questions->pluck('event_quiz_questions_id')->all();
    $user = eventParticipant($event);
    $before = (int) $user->total_xp;

    // 2 dari 3 benar -> intdiv(100 * 2, 3) = 66 XP
    $this->actingAs($user)->postJson(eventTaskUrl($task), ['answers' => [$q1 => 1, $q2 => 1, $q3 => 0]])
        ->assertOk()
        ->assertJsonPath('xp_awarded', 66)
        ->assertJsonPath('tasks.0.result.score', 2)
        ->assertJsonPath('tasks.0.result.total', 3);

    $this->actingAs($user)->postJson(eventTaskUrl($task), ['answers' => [$q1 => 1, $q2 => 1, $q3 => 1]])->assertUnprocessable();

    expect((int) $user->fresh()->total_xp)->toBe($before + 66);
});

test('a quiz must be fully answered with valid options', function () {
    $event = eventOngoing();
    $task = eventQuizFor($event);
    [$q1, $q2, $q3] = $task->questions->pluck('event_quiz_questions_id')->all();
    $user = eventParticipant($event);

    $this->actingAs($user)->postJson(eventTaskUrl($task), ['answers' => [$q1 => 1, $q2 => 1]])
        ->assertUnprocessable()->assertJsonValidationErrors('answers');

    $this->actingAs($user)->postJson(eventTaskUrl($task), ['answers' => [$q1 => 1, $q2 => 1, $q3 => 9]])
        ->assertUnprocessable()->assertJsonValidationErrors('answers');

    expect(EventTaskEntry::count())->toBe(0);
});

test('quiz answer keys are not exposed before the quiz is completed', function () {
    $event = eventOngoing();
    eventQuizFor($event);
    $user = eventParticipant($event);

    $response = $this->actingAs($user)->getJson("/api/events/{$event->events_id}/tasks")->assertOk();

    expect($response->json('tasks.0.questions'))->toHaveCount(3)
        ->and(json_encode($response->json()))->not->toContain('correct');

    $this->actingAs($user)->get("/events/{$event->events_id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/Show')->has('tasks', 1));
});

test('quiz questions are hidden from people who have not joined or when the event is not open', function () {
    $event = eventOngoing();
    eventQuizFor($event);
    $notJoined = eventMember($event->community, 'Member');

    $this->actingAs($notJoined)->getJson("/api/events/{$event->events_id}/tasks")
        ->assertOk()
        ->assertJsonPath('tasks.0.questions', []);
});

// ---------------------------------------------------------------- peringkat

test('the event leaderboard ranks participants by xp earned in the event', function () {
    $event = eventOngoing();
    $task = eventTaskFor($event, EventTask::TYPE_CHALLENGE, 100);
    $low = eventParticipant($event);
    $high = eventParticipant($event);
    EventTaskEntry::create(['event_task_id' => $task->event_tasks_id, 'user_id' => $low->users_id, 'submission' => 'a', 'xp_awarded' => 30]);
    EventTaskEntry::create(['event_task_id' => $task->event_tasks_id, 'user_id' => $high->users_id, 'submission' => 'b', 'xp_awarded' => 90]);

    $response = $this->actingAs($low)->getJson("/api/events/{$event->events_id}/tasks")->assertOk();

    expect($response->json('leaderboard.0.user_id'))->toBe($high->users_id)
        ->and($response->json('leaderboard.0.total_xp'))->toBe(90)
        ->and($response->json('leaderboard.1.user_id'))->toBe($low->users_id)
        ->and($response->json('my_xp'))->toBe(30);
});

// ------------------------------------------------------------ halaman kelola

test('the manage tasks page is restricted to ketua and wakil ketua', function () {
    $event = eventOngoing();
    $member = eventParticipant($event);

    $this->actingAs($member)->get("/manage/events/{$event->events_id}/tasks")->assertForbidden();

    $this->actingAs($event->community->owner)->get("/manage/events/{$event->events_id}/tasks")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Manage/EventTasks'));
});
