<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\MiniGameType;

/** Tebak Instrumen: dengar potongan suara, pilih instrumennya. */
class InstrumentGuessGame extends AbstractChoiceGame
{
    public function type(): MiniGameType
    {
        return MiniGameType::Instrument;
    }
}
