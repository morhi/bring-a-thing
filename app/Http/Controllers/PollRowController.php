<?php

namespace App\Http\Controllers;

use App\Actions\Polls\ReorderPollRows;
use App\Events\PollChanged;
use App\Http\Requests\Polls\ReorderPollRowsRequest;
use App\Http\Requests\Polls\SetPollDoneRequest;
use App\Models\Poll;
use Illuminate\Http\RedirectResponse;

class PollRowController extends Controller
{
    /**
     * Save the row order every viewer of the poll sees (F-06).
     */
    public function reorder(ReorderPollRowsRequest $request, Poll $poll, ReorderPollRows $reorderPollRows): RedirectResponse
    {
        $reorderPollRows->handle(
            $poll,
            $request->integer('person'),
            $request->integer('target'),
            $request->input('place') === 'after',
            $request->shownIds(),
        );

        PollChanged::dispatch($poll->id);

        return back(fallback: route('polls.show', $poll))->with('success', __('ui.poll.rows.reordered'));
    }

    /**
     * Mark the own row as done; only the person sees this state, so nobody else needs a reload (F-06).
     */
    public function markDone(SetPollDoneRequest $request, Poll $poll): RedirectResponse
    {
        $poll->rows()->updateOrCreate(['user_id' => $request->user()->getKey()], ['done_at' => now()]);

        return back(fallback: route('polls.show', $poll))->with('success', __('ui.poll.done.marked'));
    }

    /**
     * Reopen the own row for answering (F-06).
     */
    public function reopenDone(SetPollDoneRequest $request, Poll $poll): RedirectResponse
    {
        $poll->rows()->where('user_id', $request->user()->getKey())->update(['done_at' => null]);

        return back(fallback: route('polls.show', $poll))->with('success', __('ui.poll.done.reopened'));
    }
}
