<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;



/**
 * Pasang di model Quiz dan Challenge (yang punya kolom event_id).
 *
 * Halaman Main Quest / Challenge biasa memakai ->forCommunity() supaya item
 * khusus event tidak ikut tampil. Halaman event memakai ->forEvent($id).
 */
trait ExcludesEventItems
{
    public function scopeForCommunity(Builder $query): Builder
    {
        return $query->whereNull($query->getModel()->qualifyColumn('event_id'));
    }

    public function scopeForEvent(Builder $query, int $eventId): Builder
    {
        return $query->where($query->getModel()->qualifyColumn('event_id'), $eventId);
    }

    public function isEventItem(): bool
    {
        return $this->getAttribute('event_id') !== null;
    }
}
