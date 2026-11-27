<?php

namespace App\Actions\Groups;

use App\Actions\Events\DeleteEvent;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use Illuminate\Support\Facades\DB;

class DeleteGroup
{
    public function __construct(private readonly DeleteEvent $deleteEvent) {}

    /**
     * Delete the group with all its events, polls and lists (F-03).
     *
     * They are deleted one by one because a database cascade skips the model
     * hooks that remove their polymorphic records.
     */
    public function handle(Group $group): void
    {
        DB::transaction(function () use ($group) {
            // Child events go with their parent, so only top-level events start a deletion.
            $group->events()->whereNull('parent_event_id')->get()->each(fn (Event $event) => $this->deleteEvent->handle($event));
            $group->polls()->get()->each(fn (Poll $poll) => $poll->delete());
            $group->rosters()->get()->each(fn (Roster $roster) => $roster->delete());
            $group->delete();
        });
    }
}
