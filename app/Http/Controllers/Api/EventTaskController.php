<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTask;
use App\Services\EventTaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventTaskController extends Controller
{
    public function __construct(protected EventTaskService $tasks) {}

    /**
     * Misi event untuk user yang login (status pengerjaan, XP, peringkat).
     */
    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('participate', $event->community);

        return response()->json($this->snapshot($event, $request));
    }

    /**
     * Tambah misi ke event. Hanya Ketua/Wakil Ketua, selama event belum selesai.
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manage', $event->community);

        if ($event->end_at === null) {
            throw ValidationException::withMessages(['event' => ['Atur waktu selesai event dulu sebelum menambah misi.']]);
        }
        if ($event->isFinished()) {
            throw ValidationException::withMessages(['event' => ['Event ini sudah selesai.']]);
        }
        if ($event->tasks()->count() >= EventTaskService::MAX_TASKS_PER_EVENT) {
            throw ValidationException::withMessages(['event' => ['Maksimal '.EventTaskService::MAX_TASKS_PER_EVENT.' misi per event.']]);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(EventTask::TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:1000'],
            'questions' => ['exclude_unless:type,'.EventTask::TYPE_QUIZ, 'required', 'array', 'min:1', 'max:20'],
            'questions.*.question' => ['required', 'string', 'max:500'],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:6'],
            'questions.*.options.*' => ['required', 'string', 'max:200'],
            'questions.*.correct_option' => ['required', 'integer', 'min:0'],
        ]);

        // Soal hanya relevan untuk Kuis; abaikan kalau tipe lain ikut mengirimnya.
        $questions = $data['type'] === EventTask::TYPE_QUIZ ? array_values($data['questions'] ?? []) : [];

        foreach ($questions as $i => $question) {
            if ($question['correct_option'] >= count($question['options'])) {
                throw ValidationException::withMessages([
                    "questions.{$i}.correct_option" => ['Pilih jawaban benar di antara opsi yang ada.'],
                ]);
            }
        }

        $task = DB::transaction(function () use ($event, $data, $questions) {
            $task = $event->tasks()->create([
                'type' => $data['type'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'xp_reward' => $data['xp_reward'],
                'sort_order' => (int) $event->tasks()->max('sort_order') + 1,
            ]);

            foreach ($questions as $i => $question) {
                $task->questions()->create([
                    'question' => $question['question'],
                    'options' => array_values($question['options']),
                    'correct_option' => $question['correct_option'],
                    'sort_order' => $i,
                ]);
            }

            return $task;
        });

        return response()->json($task->load('questions'), 201);
    }

    /**
     * Hapus misi. Ditolak kalau sudah ada yang mengerjakan, supaya XP dan
     * riwayat peserta tidak "hilang" dari peringkat event.
     */
    public function destroy(EventTask $task): JsonResponse
    {
        $this->authorize('manage', $task->event->community);

        if ($task->entries()->exists()) {
            throw ValidationException::withMessages(['task' => ['Misi ini sudah dikerjakan peserta dan tidak bisa dihapus.']]);
        }

        $task->delete();

        return response()->json(['message' => 'Misi dihapus.']);
    }

    /**
     * Kerjakan misi: Kuis (answers), Challenge (submission), atau klaim Klik Harian.
     */
    public function complete(Request $request, EventTask $task): JsonResponse
    {
        $event = $task->event;
        $this->authorize('participate', $event->community);

        $input = $request->validate([
            'answers' => ['nullable', 'array'],
            'submission' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = $this->tasks->complete($task, $request->user(), $input);

        return response()->json([
            ...$result,
            ...$this->snapshot($event, $request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function snapshot(Event $event, Request $request): array
    {
        $user = $request->user();

        return [
            'window' => $this->tasks->windowState($event),
            'total_days' => $this->tasks->totalDays($event),
            'tasks' => $this->tasks->present($event, $user),
            'my_xp' => $this->tasks->totalXpFor($event, $user),
            'leaderboard' => $this->tasks->leaderboard($event),
        ];
    }
}
