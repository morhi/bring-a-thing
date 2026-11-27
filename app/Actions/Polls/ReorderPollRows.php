<?php

namespace App\Actions\Polls;

use App\Models\Poll;
use App\Models\PollRow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderPollRows
{
    /**
     * Apply one row move to the shared row order (F-06).
     *
     * The move is applied to the order as it is now, so a drop from a stale page keeps what others moved meanwhile.
     * The shown rows only trade the slots they already hold, so hidden rows and the pinned own row keep theirs.
     *
     * @param  array<int, int>  $shownIds  rows that can move on the editor's page, including both moved and target; their order is ignored
     *
     * @throws ValidationException when one of the rows is no longer on the poll
     */
    public function handle(Poll $poll, int $personId, int $targetId, bool $placeAfter, array $shownIds): void
    {
        DB::transaction(function () use ($poll, $personId, $targetId, $placeAfter, $shownIds) {
            // Moves and withdrawals must not work on the same old order
            $current = Poll::query()->whereKey($poll->getKey())->lockForUpdate()->firstOrFail();
            $order = $current->rowPeople()->modelKeys();

            // Someone may have withdrawn while the editor was still dragging and must not get a slot back
            if (array_diff($shownIds, $order) !== []) {
                throw ValidationException::withMessages(['rows' => __('ui.poll.rows.stale')]);
            }

            $slots = array_values(array_intersect($order, $shownIds));
            $queue = array_values(array_diff($slots, [$personId]));
            array_splice($queue, array_search($targetId, $queue, true) + (int) $placeAfter, 0, [$personId]);

            $rows = array_map(function (int $id, int $position) use ($poll, $slots, &$queue) {
                return [
                    'poll_id' => $poll->getKey(),
                    'user_id' => in_array($id, $slots, true) ? array_shift($queue) : $id,
                    'position' => $position,
                ];
            }, $order, array_keys($order));

            PollRow::query()->upsert($rows, ['poll_id', 'user_id'], ['position']);
        });
    }
}
