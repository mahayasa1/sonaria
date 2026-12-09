<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\EventException;
use App\Support\Event\MiniGameType;

/**
 * Ritme Tap: ketuk mengikuti pola.
 *
 * config:
 *  pattern_ms[]  : waktu tiap ketukan (ms dari awal), naik terurut, min. 3 ketukan
 *  tolerance_ms  : toleransi per ketukan (default config event.rhythm_tolerance_ms)
 *  audio_url     : (opsional) backing track
 *
 * answers = [ms ketukan 1, ms ketukan 2, ...] relatif terhadap awal putaran di klien.
 *
 * Catatan keamanan: timestamp datang dari klien, jadi game ini tidak bisa 100%
 * kebal. Mitigasinya: sesi satu kali pakai, batas waktu, waktu minimum submit
 * (tidak bisa selesai lebih cepat dari panjang pola), dan skor dipotong kalau
 * jumlah ketukan jauh melebihi pola.
 */
class RhythmTapGame implements MiniGame
{
    public function type(): MiniGameType
    {
        return MiniGameType::Rhythm;
    }

    public function validateConfig(array $config): array
    {
        $pattern = array_values(array_map('intval', (array) ($config['pattern_ms'] ?? [])));

        if (count($pattern) < 3 || count($pattern) > 64) {
            throw EventException::because('Pola ritme harus 3 sampai 64 ketukan.');
        }

        $sorted = $pattern;
        sort($sorted);
        if ($sorted !== $pattern || $pattern[0] < 0 || count(array_unique($pattern)) !== count($pattern)) {
            throw EventException::because('Pola ritme harus naik terurut, tanpa duplikat, dan tidak negatif.');
        }

        return [
            'pattern_ms' => $pattern,
            'tolerance_ms' => min(max((int) ($config['tolerance_ms'] ?? config('event.rhythm_tolerance_ms', 150)), 50), 400),
            'audio_url' => isset($config['audio_url']) ? (string) $config['audio_url'] : null,
        ];
    }

    public function start(array $config, int $seed): array
    {
        $last = (int) end($config['pattern_ms']);
        $lengthSeconds = (int) ceil($last / 1000);

        return [
            'state' => [
                'pattern_ms' => $config['pattern_ms'],
                'tolerance_ms' => $config['tolerance_ms'],
            ],
            'public' => [
                'pattern_ms' => $config['pattern_ms'],
                'tolerance_ms' => $config['tolerance_ms'],
                'audio_url' => $config['audio_url'] ?? null,
            ],
            'duration' => $lengthSeconds + 30,
            'min_seconds' => max($lengthSeconds, 1),
        ];
    }

    public function score(array $state, array $answers): int
    {
        $pattern = $state['pattern_ms'] ?? [];
        $tolerance = (int) ($state['tolerance_ms'] ?? 150);
        $total = count($pattern);

        $taps = array_values(array_filter(array_map('intval', $answers), fn ($t) => $t >= 0));
        sort($taps);

        // Terlalu banyak ketukan = kemungkinan spam.
        if ($total === 0 || count($taps) > $total * 3) {
            return 0;
        }

        $used = [];
        $hits = 0;

        foreach ($pattern as $beat) {
            $bestIndex = null;
            $bestDiff = PHP_INT_MAX;

            foreach ($taps as $i => $tap) {
                if (isset($used[$i])) {
                    continue;
                }
                $diff = abs($tap - $beat);
                if ($diff <= $tolerance && $diff < $bestDiff) {
                    $bestDiff = $diff;
                    $bestIndex = $i;
                }
            }

            if ($bestIndex !== null) {
                $used[$bestIndex] = true;
                $hits++;
            }
        }

        return (int) round($hits / max($total, count($taps)) * 100);
    }
}
