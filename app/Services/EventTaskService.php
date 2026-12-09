<?php

namespace App\Services;

use App\Models\Community;
use App\Models\Event;
use App\Models\EventTask;
use App\Models\EventTaskProgress;
use App\Support\Event\EventException;
use App\Support\Event\EventGuard;
use App\Support\Event\ProgressStatus;
use App\Support\Event\TaskType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Titik masuk dari controller lama (QuizAttemptController, ChallengeSubmissionController)
 * dan dari halaman event. Controller lama cukup memanggil method di sini saat
 * kuis/challenge-nya punya event_id.
 */
class EventTaskService
{
    public function __construct(
        private readonly EventRewardService $rewards,
        private readonly EventParticipantService $participants,
    ) {
    }

    /** Task event untuk Quiz/Challenge tertentu. */
    public function taskFor(Model $taskable): EventTask
    {
        return EventTask::where('taskable_type', $taskable::class)
            ->where('taskable_id', $taskable->getKey())
            ->first()
            ?? throw EventException::because('Item ini belum didaftarkan sebagai task event.');
    }

    // ----------------------------------------------------------------- quiz

    /**
     * Dipanggil QuizAttemptController::submit SETELAH attempt divalidasi
     * (milik user login, belum selesai) dan skornya dihitung.
     * Untuk kuis event, jangan beri XP Main Quest.
     *
     * @return array{rewarded:bool, passed:bool}
     */
    public function handleQuizResult(Model $quiz, int $userId, int $score, bool $passed): array
    {
        $task = $this->taskFor($quiz);
        $this->assertType($task, TaskType::Quiz);

        return DB::transaction(function () use ($task, $userId, $score, $passed) {
            $event = Event::findOrFail($task->event_id);
            EventGuard::assertRunning($event);
            $this->participants->ensure($event, $userId);

            $progress = $this->progress($task, $userId);

            if ($progress->isRewarded()) {
                return ['rewarded' => false, 'passed' => true];
            }
            if ($progress->attempts >= $task->max_attempts) {
                throw EventException::because('Jatah percobaan kuis event habis.');
            }

            $progress->update([
                'attempts' => $progress->attempts + 1,
                'score' => max((int) $progress->score, $score),
            ]);

            $rewarded = $passed && $this->rewards->awardTask($task, $userId, $score);

            return ['rewarded' => $rewarded, 'passed' => $passed];
        });
    }

    /** Dipanggil sebelum attempt kuis event dimulai (QuizAttemptController::start). */
    public function assertQuizStartable(Model $quiz, int $userId): void
    {
        $task = $this->taskFor($quiz);
        $event = Event::findOrFail($task->event_id);

        EventGuard::assertRunning($event);

        $progress = EventTaskProgress::where('event_task_id', $task->getKey())->where('user_id', $userId)->first();
        if ($progress?->isRewarded()) {
            throw EventException::because('Kuis event ini sudah kamu selesaikan.');
        }
        if ($progress && $progress->attempts >= $task->max_attempts) {
            throw EventException::because('Jatah percobaan kuis event habis.');
        }
    }

    // ------------------------------------------------------------ challenge

    /**
     * Dipanggil ChallengeSubmissionController::store untuk challenge event.
     * Progress jadi Pending; hadiah baru dibayar saat Approved.
     */
    public function handleChallengeSubmitted(Model $challenge, int $userId): EventTaskProgress
    {
        $task = $this->taskFor($challenge);
        $this->assertType($task, TaskType::Challenge);

        return DB::transaction(function () use ($task, $userId) {
            $event = Event::findOrFail($task->event_id);
            EventGuard::assertRunning($event);
            $this->participants->ensure($event, $userId);

            $progress = $this->progress($task, $userId);

            if ($progress->isRewarded()) {
                throw EventException::because('Challenge event ini sudah selesai.');
            }
            if ($progress->status === ProgressStatus::Pending) {
                throw EventException::because('Submission sebelumnya masih menunggu review.');
            }
            if ($progress->attempts >= $task->max_attempts) {
                throw EventException::because('Jatah pengiriman challenge habis.');
            }

            $progress->update([
                'status' => ProgressStatus::Pending->value,
                'attempts' => $progress->attempts + 1,
                'submitted_at' => now(),
            ]);

            return $progress;
        });
    }

    /**
     * Dipanggil saat Ketua/Wakil/Staff mereview submission challenge event
     * (ChallengeSubmissionController::review dan ManageWebController::reviewChallenge).
     * Boleh sampai end_at + 3 hari selama submission dikirim sebelum end_at.
     *
     * @return bool true bila hadiah baru dibayar
     */
    public function handleChallengeReview(Model $challenge, int $submitterId, int $reviewerId, bool $approved): bool
    {
        if ($submitterId === $reviewerId) {
            throw EventException::because('Kamu tidak boleh mereview submission milikmu sendiri.');
        }

        $task = $this->taskFor($challenge);
        $this->assertType($task, TaskType::Challenge);

        return DB::transaction(function () use ($task, $submitterId, $reviewerId, $approved) {
            $progress = EventTaskProgress::where('event_task_id', $task->getKey())
                ->where('user_id', $submitterId)
                ->lockForUpdate()
                ->first();

            if (! $progress || $progress->status !== ProgressStatus::Pending) {
                throw EventException::because('Tidak ada submission yang menunggu review.');
            }

            $event = Event::findOrFail($task->event_id);
            // Dilempar di sini = status tidak berubah diam-diam (transaction rollback).
            \App\Support\Event\EventGuard::assertChallengeReviewable($event, $progress->submitted_at);

            $progress->update([
                'status' => ($approved ? ProgressStatus::Approved : ProgressStatus::Rejected)->value,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            if (! $approved) {
                return false;
            }

            return $this->rewards->awardTask($task, $submitterId, null, $progress->submitted_at);
        });
    }

    // ---------------------------------------------------------- daily login

    /** @return array{claimed:bool, days:int, required:int, completed:bool} */
    public function claimDailyLogin(EventTask $task, Community $community, int $userId): array
    {
        $this->assertType($task, TaskType::DailyLogin);
        EventGuard::assertMember($community, $userId);

        return $this->rewards->awardLoginDay($task, $userId, EventGuard::today());
    }

    // -------------------------------------------------------------- helpers

    private function assertType(EventTask $task, TaskType $type): void
    {
        if ($task->type !== $type) {
            throw EventException::because('Jenis task tidak sesuai.');
        }
    }

    private function progress(EventTask $task, int $userId): EventTaskProgress
    {
        $progress = EventTaskProgress::createOrFirst(
            ['event_task_id' => $task->getKey(), 'user_id' => $userId],
            ['status' => ProgressStatus::InProgress->value, 'attempts' => 0],
        );

        return EventTaskProgress::whereKey($progress->getKey())->lockForUpdate()->firstOrFail();
    }
}
