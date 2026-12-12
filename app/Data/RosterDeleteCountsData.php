<?php

namespace App\Data;

use App\Models\Roster;
use App\Models\RosterItemClaim;
use Spatie\LaravelData\Data;

class RosterDeleteCountsData extends Data
{
    public function __construct(
        public int $items,
        public int $claims,
    ) {}

    /**
     * Count what deleting the list removes with it, for the delete confirmation (F-13).
     */
    public static function fromRoster(Roster $roster): self
    {
        return new self(
            items: $roster->items()->count(),
            claims: RosterItemClaim::query()->whereIn('roster_item_id', $roster->items()->select('id'))->count(),
        );
    }
}
