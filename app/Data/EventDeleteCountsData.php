<?php

namespace App\Data;

use App\Models\Event;
use Spatie\LaravelData\Data;

class EventDeleteCountsData extends Data
{
    public function __construct(
        public int $lists,
        public int $follow_up_polls,
        public int $child_events,
    ) {}

    /**
     * Count what deleting the event removes with it, for the delete confirmation (F-10).
     *
     * Counts everything attached, also what the viewer cannot see themselves,
     * including the lists and polls of the child events, which are deleted too.
     */
    public static function fromEvent(Event $event): self
    {
        $event->loadMissing('childEvents.rosters', 'childEvents.polls');
        $deleted = collect([$event, ...$event->childEvents]);

        return new self(
            lists: $deleted->sum(fn (Event $deletedEvent) => $deletedEvent->rosters->count()),
            follow_up_polls: $deleted->sum(fn (Event $deletedEvent) => $deletedEvent->polls->count()),
            child_events: $event->childEvents->count(),
        );
    }
}
