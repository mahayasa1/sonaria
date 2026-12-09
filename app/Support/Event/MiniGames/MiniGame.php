<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\MiniGameType;

/**
 * Kontrak mini game. Prinsip: klien hanya mengirim jawaban mentah, server yang
 * membuat soal (dari seed), menyimpan kunci jawaban, dan memberi skor 0-100.
 */
interface MiniGame
{
    public function type(): MiniGameType;

    /**
     * Validasi + normalisasi config yang diisi Ketua/Wakil.
     *
     * @return array<string,mixed>
     *
     * @throws \App\Support\Event\EventException
     */
    public function validateConfig(array $config): array;

    /**
     * Mulai satu sesi.
     *
     * @return array{state: array<string,mixed>, public: array<string,mixed>, duration: int, min_seconds: int}
     *   state       = disimpan di server (berisi kunci jawaban)
     *   public      = dikirim ke klien (tanpa kunci jawaban)
     *   duration    = detik sebelum sesi kedaluwarsa
     *   min_seconds = waktu minimum yang masuk akal sebelum boleh submit
     */
    public function start(array $config, int $seed): array;

    /** Skor 0-100 dari state server + jawaban mentah klien. */
    public function score(array $state, array $answers): int;
}
