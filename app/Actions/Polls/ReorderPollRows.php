<?php

namespace App\Actions\Polls;

use App\Models\Poll;
use App\Models\PollRow;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReorderPollRows
{
    /**
     * Save the shared row order after some rows changed places (F-06).
     *
     * The given people only trade the slots they already hold, so rows the
     * editor did not move, hidden ones and the pinned own row, keep theirs.
     *
     * @param  array<int, int>  $personIds  rows of the poll in their new order, possibly a subset
     */
    public function handle(Poll $poll, array $personIds): void
    {
        DB::transaction(function () use ($poll, $personIds) {
            // Two editors dropping at once must not merge into the same old order
            $current = Poll::query()->whereKey($poll->getKey())->lockForUpdate()->firstOrFail();
            $people = $current->rowPeople();

            // Someone may have withdrawn since the request was validated and must not get a slot back
            $queue = $moved = array_values(array_intersect($personIds, $people->modelKeys()));
            $rows = $people->map(function (User $person, int $position) use ($poll, $moved, &$queue) {
                return [
                    'poll_id' => $poll->getKey(),
                    'user_id' => in_array($person->getKey(), $moved, true) ? array_shift($queue) : $person->getKey(),
                    'position' => $position,
                ];
            });

            PollRow::query()->upsert($rows->all(), ['poll_id', 'user_id'], ['position']);
        });
    }
}
