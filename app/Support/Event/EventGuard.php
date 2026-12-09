<?php

namespace App\Support\Event;

use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Event;
use Carbon\CarbonInterface;

/**
 * Semua aturan "boleh / tidak boleh" yang terkait waktu dan keanggotaan.
 * Dipakai service sebelum menyentuh data, supaya aturannya hanya ada di satu tempat.
 */
final class EventGuard
{
    /** Member aktif komunitas atau pemilik komunitas. */
    public static function assertMember(Community $community, int $userId): void
    {
        if ((int) $community->owner_id === $userId) {
            return;
        }

        $isMember = CommunityMember::where('community_id', $community->getKey())
            ->where('user_id', $userId)
            ->where('status', 'Active')
            ->exists();

        if (! $isMember) {
            throw EventException::because('Kamu bukan member aktif komunitas ini.');
        }
    }

    /** Task non-challenge hanya boleh dikerjakan saat event berjalan. */
    public static function assertRunning(Event $event): void
    {
        if ($event->status === EventStatus::Cancelled) {
            throw EventException::because('Event ini dibatalkan.');
        }

        if (! $event->isRunning()) {
            throw EventException::because('Event tidak sedang berjalan. Task terkunci.');
        }
    }

    /**
     * Challenge: dikirim saat event berjalan (sebelum end_at), boleh direview
     * sampai end_at + review_grace_days.
     */
    public static function assertChallengeReviewable(Event $event, ?CarbonInterface $submittedAt): void
    {
        if ($event->status === EventStatus::Cancelled) {
            throw EventException::because('Event ini dibatalkan.');
        }

        if ($submittedAt === null || $submittedAt->gt($event->end_at)) {
            throw EventException::because('Submission dikirim setelah event berakhir, tidak mendapat hadiah.');
        }

        $deadline = $event->end_at->copy()->addDays((int) config('event.review_grace_days', 3));

        if (now()->gt($deadline)) {
            throw EventException::because('Batas review event sudah lewat.');
        }
    }

    /** Tanggal "hari ini" untuk daily login, memakai zona waktu event. */
    public static function today(): \Carbon\Carbon
    {
        return now(config('event.timezone') ?: config('app.timezone'))->startOfDay();
    }
}
