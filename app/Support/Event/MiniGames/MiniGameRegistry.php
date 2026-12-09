<?php

namespace App\Support\Event\MiniGames;

use App\Support\Event\EventException;
use App\Support\Event\MiniGameType;

class MiniGameRegistry
{
    /** @var array<string,MiniGame> */
    private array $games = [];

    /** @param iterable<MiniGame> $games */
    public function __construct(iterable $games)
    {
        foreach ($games as $game) {
            $this->games[$game->type()->value] = $game;
        }
    }

    public function get(MiniGameType|string $type): MiniGame
    {
        $key = $type instanceof MiniGameType ? $type->value : $type;

        return $this->games[$key]
            ?? throw EventException::because("Jenis mini game '{$key}' tidak dikenal.");
    }

    /** @return list<array{type:string,label:string}> */
    public function catalog(): array
    {
        return array_values(array_map(
            fn (MiniGame $g) => ['type' => $g->type()->value, 'label' => $g->type()->label()],
            $this->games
        ));
    }
}
