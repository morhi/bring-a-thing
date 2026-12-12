<?php

namespace App\Data;

use App\Models\Poll;
use Spatie\LaravelData\Data;

class PollDeleteCountsData extends Data
{
    public function __construct(
        public int $fixed_events,
    ) {}

    /**
     * Count what stays when the poll is deleted, for the delete confirmation (F-08).
     *
     * Counts every event fixed from it, also those the viewer cannot see.
     */
    public static function fromPoll(Poll $poll): self
    {
        return new self(fixed_events: $poll->fixedEvents()->count());
    }
}
