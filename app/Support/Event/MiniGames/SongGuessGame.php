<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\MiniGameType;

/**
 * Tebak Lagu: dengar potongan intro, pilih judulnya.
 * Potongan audio dibatasi config('event.max_audio_seconds') (default 15 detik);
 * hak cipta audio menjadi tanggung jawab komunitas yang mengunggah.
 */
class SongGuessGame extends AbstractChoiceGame
{
    public function type(): MiniGameType
    {
        return MiniGameType::Song;
    }
}
