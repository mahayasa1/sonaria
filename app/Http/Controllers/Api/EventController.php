<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function __construct(protected NotificationService $notifications) {}

    /**
     * Daftar event komunitas. Semua member aktif boleh melihat.
     * Filter opsional: ?scope=upcoming (belum selesai) atau ?scope=past.
     */
    public function index(Request $request, Community $community): JsonResponse
    {
        $this->authorize('participate', $community);

        $query = $community->events()->withParticipation($request->user());

        $query = match ($request->query('scope')) {
            'upcoming' => $query->notFinished()->orderBy('start_at'),
            'past' => $query->finished()->orderByDesc('start_at'),
            default => $query->orderBy('start_at'),
        };

        return response()->json($query->paginate(12));
    }

    public function show(Request $request, Event $event): JsonResponse
    {
        $this->authorize('participate', $event->community);

        return response()->json($this->present($event, $request->user()));
    }

    /**
     * Buat event baru. Hanya Ketua/Wakil Ketua (policy "manage").
     * Semua member aktif lain diberi notifikasi.
     */
    public function store(Request $request, Community $community): JsonResponse
    {
        $this->authorize('manage', $community);

        $data = $this->validated($request, creating: true);

        $event = $community->events()->create([
            ...$data,
            'created_by' => $request->user()->users_id,
        ]);

        $this->notifications->sendToCommunityMembers(
            $community,
            NotificationService::TYPE_SYSTEM,
            'Event baru: '.$event->title,
            sprintf('%s mengadakan event "%s". Cek jadwalnya di halaman Event dan ikuti sekarang!', $community->community_name, $event->title),
            $event,
            $request->user()->users_id,
        );

        return response()->json($this->present($event, $request->user()), 201);
    }

    /**
     * Ubah event. Hanya Ketua/Wakil Ketua, dan hanya selama belum selesai.
     * Peserta yang sudah terdaftar diberi tahu bahwa detail event berubah.
     */
    public function update(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manage', $event->community);
        $this->ensureNotFinished($event);

        $data = $this->validated($request, creating: false);

        if (isset($data['max_participants'])) {
            $joined = $event->participants()->count();
            if ($data['max_participants'] < $joined) {
                throw ValidationException::withMessages([
                    'max_participants' => ["Kuota tidak boleh kurang dari jumlah peserta saat ini ({$joined})."],
                ]);
            }
        }

        $event->update($data);

        $this->notifyParticipants(
            $event,
            $request->user(),
            'Event diperbarui: '.$event->title,
            sprintf('Detail event "%s" diperbarui. Cek jadwal terbaru di halaman Event.', $event->title),
        );

        return response()->json($this->present($event, $request->user()));
    }

    /**
     * Hapus event beserta daftar pesertanya. Hanya Ketua/Wakil Ketua.
     */
    public function destroy(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manage', $event->community);

        $this->notifyParticipants(
            $event,
            $request->user(),
            'Event dibatalkan: '.$event->title,
            sprintf('Event "%s" telah dibatalkan oleh pengelola komunitas.', $event->title),
        );

        $event->delete();

        return response()->json(['message' => 'Event dihapus.']);
    }

    /**
     * Ikut event. Semua member aktif komunitas boleh, selama event belum
     * selesai dan kuota belum penuh. Idempotent: ikut dua kali tidak membuat
     * data ganda. Event di-lock supaya dua orang yang klik bersamaan pada
     * kuota terakhir tidak sama-sama lolos.
     */
    public function join(Request $request, Event $event): JsonResponse
    {
        $this->authorize('participate', $event->community);
        $this->ensureNotFinished($event);

        $user = $request->user();

        DB::transaction(function () use ($event, $user) {
            $locked = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();

            $alreadyJoined = $locked->participants()->where('user_id', $user->users_id)->exists();
            if ($alreadyJoined) {
                return;
            }

            if ($locked->max_participants !== null
                && $locked->participants()->count() >= $locked->max_participants) {
                throw ValidationException::withMessages([
                    'event' => ['Kuota event ini sudah penuh.'],
                ]);
            }

            EventParticipant::create([
                'event_id' => $locked->getKey(),
                'user_id' => $user->users_id,
            ]);
        });

        return response()->json($this->present($event, $user));
    }

    /**
     * Batal ikut. Tidak bisa dilakukan setelah event selesai supaya riwayat
     * kehadiran tetap utuh.
     */
    public function leave(Request $request, Event $event): JsonResponse
    {
        $this->authorize('participate', $event->community);
        $this->ensureNotFinished($event);

        $event->participants()->where('user_id', $request->user()->users_id)->delete();

        return response()->json($this->present($event, $request->user()));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_at' => ['required', 'date', ...($creating ? ['after:now'] : [])],
            'end_at' => ['required', 'date', 'after:start_at'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        // Klien mengirim waktu ISO (dengan offset zona waktu browser);
        // simpan dalam zona waktu aplikasi supaya konsisten di database.
        foreach (['start_at', 'end_at'] as $field) {
            $data[$field] = Carbon::parse($data[$field])->timezone(config('app.timezone'));
        }

        // Isi event (misi) harus bisa dikerjakan dalam satu minggu.
        if ($data['end_at']->timestamp - $data['start_at']->timestamp > Event::MAX_DURATION_DAYS * 86400) {
            throw ValidationException::withMessages([
                'end_at' => ['Event maksimal berlangsung '.Event::MAX_DURATION_DAYS.' hari.'],
            ]);
        }

        return $data;
    }

    protected function ensureNotFinished(Event $event): void
    {
        if ($event->isFinished()) {
            throw ValidationException::withMessages([
                'event' => ['Event ini sudah selesai.'],
            ]);
        }
    }

    protected function notifyParticipants(Event $event, User $actor, string $title, string $message): void
    {
        $event->participants()
            ->where('user_id', '!=', $actor->users_id)
            ->pluck('user_id')
            ->each(fn ($userId) => $this->notifications->send(
                (int) $userId,
                NotificationService::TYPE_SYSTEM,
                $title,
                $message,
                $event,
            ));
    }

    /**
     * Event + jumlah peserta + status "sudah ikut" milik $user, plus
     * pembuat event dan daftar peserta.
     */
    protected function present(Event $event, User $user): Event
    {
        return Event::withParticipation($user)
            ->with(['creator:users_id,name', 'attendees:users_id,name'])
            ->findOrFail($event->getKey());
    }
}
