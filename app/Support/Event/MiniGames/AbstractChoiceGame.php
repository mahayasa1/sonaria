<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\EventException;
use App\Support\Event\SeededRandom;

/**
 * Basis untuk game pilihan ganda berbasis audio (Tebak Instrumen, Tebak Nada,
 * Tebak Lagu). Ketiganya sama strukturnya; yang beda hanya label dan batas.
 *
 * config:
 *  questions[]        : { prompt, audio_url, options[2..6], answer (index), audio_seconds? }
 *  question_count     : jumlah soal yang diambil acak per sesi (default semua, maks 20)
 *  seconds_per_question: default 15
 */
abstract class AbstractChoiceGame implements MiniGame
{
    public function validateConfig(array $config): array
    {
        $questions = $config['questions'] ?? null;

        if (! is_array($questions) || count($questions) < 3) {
            throw EventException::because('Mini game minimal punya 3 soal.');
        }

        $maxAudio = (int) config('event.max_audio_seconds', 15);
        $clean = [];

        foreach (array_values($questions) as $i => $q) {
            $n = $i + 1;
            $options = array_values(array_filter((array) ($q['options'] ?? []), fn ($o) => is_string($o) && $o !== ''));
            $answer = $q['answer'] ?? null;

            if (count($options) < 2 || count($options) > 6) {
                throw EventException::because("Soal {$n}: jumlah pilihan harus 2 sampai 6.");
            }
            if (! is_int($answer) || $answer < 0 || $answer >= count($options)) {
                throw EventException::because("Soal {$n}: kunci jawaban tidak valid.");
            }
            if (empty($q['audio_url']) || ! is_string($q['audio_url'])) {
                throw EventException::because("Soal {$n}: audio wajib diisi.");
            }
            if (isset($q['audio_seconds']) && (int) $q['audio_seconds'] > $maxAudio) {
                throw EventException::because("Soal {$n}: potongan audio maksimal {$maxAudio} detik.");
            }

            $clean[] = [
                'prompt' => (string) ($q['prompt'] ?? 'Dengarkan lalu pilih jawabannya.'),
                'audio_url' => $q['audio_url'],
                'options' => $options,
                'answer' => $answer,
            ];
        }

        return [
            'questions' => $clean,
            'question_count' => min(max((int) ($config['question_count'] ?? count($clean)), 1), min(count($clean), 20)),
            'seconds_per_question' => min(max((int) ($config['seconds_per_question'] ?? 15), 5), 120),
        ];
    }

    public function start(array $config, int $seed): array
    {
        $rng = new SeededRandom($seed);
        $picked = array_slice($rng->shuffle($config['questions']), 0, $config['question_count']);

        $state = [];
        $public = [];

        foreach ($picked as $q) {
            // Acak urutan pilihan; pindahkan kunci jawaban mengikuti.
            $indexes = $rng->shuffle(array_keys($q['options']));
            $options = array_map(fn ($i) => $q['options'][$i], $indexes);
            $answer = array_search($q['answer'], $indexes, true);

            $state[] = ['answer' => $answer];
            $public[] = [
                'prompt' => $q['prompt'],
                'audio_url' => $q['audio_url'],
                'options' => $options,
            ];
        }

        $count = count($picked);

        return [
            'state' => ['answers' => array_column($state, 'answer')],
            'public' => [
                'questions' => $public,
                'seconds_per_question' => $config['seconds_per_question'],
            ],
            'duration' => $count * $config['seconds_per_question'] + 30,
            'min_seconds' => $count * 2,
        ];
    }

    /** answers = [indexJawabanSoal0, indexJawabanSoal1, ...] (null = tidak dijawab). */
    public function score(array $state, array $answers): int
    {
        $key = $state['answers'] ?? [];
        $total = count($key);

        if ($total === 0) {
            return 0;
        }

        $correct = 0;
        foreach ($key as $i => $right) {
            if (isset($answers[$i]) && (int) $answers[$i] === (int) $right) {
                $correct++;
            }
        }

        return (int) round($correct / $total * 100);
    }
}
