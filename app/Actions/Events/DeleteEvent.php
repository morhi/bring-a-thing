<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Models\Poll;
use App\Models\Roster;
use Illuminate\Support\Facades\DB;

class DeleteEvent
{
    /**
     * Delete the event together with its lists, follow-up polls and child events (F-10).
     *
     * Child events go first with everything attached to them. Lists, polls and
     * events are deleted as models, so their hooks remove the polymorphic
     * records that have no foreign key; items, claims, options, responses and
     * participations follow through their cascading foreign keys.
     */
    public function handle(Event $event): void
    {
        DB::transaction(function () use ($event) {
            foreach ($event->childEvents as $childEvent) {
                $this->handle($childEvent);
            }

            $event->rosters->each(fn (Roster $roster) => $roster->delete());
            $event->polls->each(fn (Poll $poll) => $poll->delete());
            $event->delete();
        });
    }
}
