<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\EventException;
use App\Support\Event\MiniGameType;
use App\Support\Event\SeededRandom;

/**
 * Melodi Memori (ala Simon): ulangi urutan nada yang makin panjang.
 *
 * config:
 *  notes[]       : nada yang tersedia, 3-9 (default C D E F G)
 *  rounds        : jumlah ronde 3-12 (default 6)
 *  start_length  : panjang urutan ronde pertama 1-4 (default 2)
 *
 * Urutan dibuat dari seed di server. Ronde ke-r memakai (start_length + r - 1)
 * nada pertama. answers = [[ronde1...], [ronde2...], ...]. Skor = ronde yang
 * benar berturut-turut sebelum kesalahan pertama / total ronde.
 *
 * Catatan: urutan harus ikut ke klien supaya bisa dimainkan, jadi pemain yang
 * menulis skrip bisa menjawab benar. Itu batas bawaan game memori; sesi satu
 * kali pakai + waktu minimum membatasi dampaknya.
 */
class MelodyMemoryGame implements MiniGame
{
    public function type(): MiniGameType
    {
        return MiniGameType::Melody;
    }

    public function validateConfig(array $config): array
    {
        $notes = array_values(array_unique(array_filter(
            (array) ($config['notes'] ?? ['C', 'D', 'E', 'F', 'G']),
            fn ($n) => is_string($n) && $n !== ''
        )));

        if (count($notes) < 3 || count($notes) > 9) {
            throw EventException::because('Melodi Memori butuh 3 sampai 9 nada.');
        }

        return [
            'notes' => $notes,
            'rounds' => min(max((int) ($config['rounds'] ?? 6), 3), 12),
            'start_length' => min(max((int) ($config['start_length'] ?? 2), 1), 4),
        ];
    }

    public function start(array $config, int $seed): array
    {
        $rng = new SeededRandom($seed);
        $length = $config['start_length'] + $config['rounds'] - 1;

        $sequence = [];
        for ($i = 0; $i < $length; $i++) {
            $sequence[] = $config['notes'][$rng->int(0, count($config['notes']) - 1)];
        }

        return [
            'state' => [
                'sequence' => $sequence,
                'rounds' => $config['rounds'],
                'start_length' => $config['start_length'],
            ],
            'public' => [
                'notes' => $config['notes'],
                'rounds' => $config['rounds'],
                'start_length' => $config['start_length'],
                'sequence' => $sequence,
            ],
            'duration' => $config['rounds'] * 30 + 60,
            'min_seconds' => $config['rounds'] * 2,
        ];
    }

    public function score(array $state, array $answers): int
    {
        $sequence = $state['sequence'] ?? [];
        $rounds = (int) ($state['rounds'] ?? 0);
        $start = (int) ($state['start_length'] ?? 2);

        if ($rounds === 0) {
            return 0;
        }

        $passed = 0;
        for ($r = 0; $r < $rounds; $r++) {
            $expected = array_slice($sequence, 0, $start + $r);
            $given = array_values((array) ($answers[$r] ?? []));

            if ($given !== $expected) {
                break;
            }
            $passed++;
        }

        return (int) round($passed / $rounds * 100);
    }
}
