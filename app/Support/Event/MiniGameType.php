<?php

namespace App\Support\Event;

enum MiniGameType: string
{
    case Instrument = 'instrument'; // Tebak Instrumen
    case Pitch = 'pitch';           // Tebak Nada
    case Rhythm = 'rhythm';         // Ritme Tap
    case Melody = 'melody';         // Melodi Memori
    case Song = 'song';             // Tebak Lagu

    public function label(): string
    {
        return match ($this) {
            self::Instrument => 'Tebak Instrumen',
            self::Pitch => 'Tebak Nada',
            self::Rhythm => 'Ritme Tap',
            self::Melody => 'Melodi Memori',
            self::Song => 'Tebak Lagu',
        };
    }
}
