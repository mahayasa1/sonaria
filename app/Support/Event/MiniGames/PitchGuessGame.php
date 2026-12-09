<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\MiniGameType;

/** Tebak Nada: dengar satu nada/interval, pilih nama nadanya. */
class PitchGuessGame extends AbstractChoiceGame
{
    public function type(): MiniGameType
    {
        return MiniGameType::Pitch;
    }
}
