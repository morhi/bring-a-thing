<?php

namespace App\Http\Controllers;

use App\Actions\Polls\FillOpenOptions;
use App\Actions\Polls\SaveAnswer;
use App\Actions\Polls\SaveNote;
use App\Enums\PollResponseStatus;
use App\Events\DashboardChanged;
use App\Events\PollResponseUpdated;
use App\Http\Requests\Polls\FillOpenPollOptionsRequest;
use App\Http\Requests\Polls\StorePollResponseForRequest;
use App\Http\Requests\Polls\StorePollResponseNoteRequest;
use App\Http\Requests\Polls\StorePollResponseRequest;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PollResponseController extends Controller
{
    /**
     * Create or update the current user's yes/no/maybe response to the option.
     */
    public function store(StorePollResponseRequest $request, Poll $poll, PollOption $option, SaveAnswer $saveAnswer): RedirectResponse
    {
        if ($option->poll_id !== $poll->getKey()) {
            throw new NotFoundHttpException;
        }

        $saveAnswer->handle($option, $request->user(), $request->enum('status', PollResponseStatus::class), $request->validated('note'), replaceNote: true);

        PollResponseUpdated::dispatch($poll->id, $option->id, $request->user()->id);
        DashboardChanged::dispatch($poll->group_id, [$request->user()->id]);

        return back()->with('success', __('ui.poll.answer.saved'));
    }

    /**
     * Set or clear the current user's note on the option, with or without an answer there (F-06).
     */
    public function note(StorePollResponseNoteRequest $request, Poll $poll, PollOption $option, SaveNote $saveNote): RedirectResponse
    {
        if ($option->poll_id !== $poll->getKey()) {
            throw new NotFoundHttpException;
        }

        $note = trim((string) $request->validated('note'));

        $saveNote->handle($option, $request->user(), $note);

        PollResponseUpdated::dispatch($poll->id, $option->id, $request->user()->id);

        return back()->with('success', __($note === '' ? 'ui.poll.note.removed' : 'ui.poll.note.saved'));
    }

    /**
     * Set an audience member's yes/no/maybe response to the option on their behalf ("Edit answers", F-06).
     */
    public function storeFor(StorePollResponseForRequest $request, Poll $poll, PollOption $option, User $member, SaveAnswer $saveAnswer): RedirectResponse
    {
        if ($option->poll_id !== $poll->getKey()) {
            throw new NotFoundHttpException;
        }

        $saveAnswer->handle($option, $member, $request->enum('status', PollResponseStatus::class), $request->validated('note'), replaceNote: false);

        PollResponseUpdated::dispatch($poll->id, $option->id, $member->id);
        DashboardChanged::dispatch($poll->group_id, [$member->id]);

        return back()->with('success', __('ui.poll.answer.savedFor', ['name' => $member->name ?? $member->email]));
    }

    /**
     * Answer every option the current user has not answered yet with one status (F-06).
     */
    public function fillOpen(FillOpenPollOptionsRequest $request, Poll $poll, FillOpenOptions $fillOpenOptions): RedirectResponse
    {
        $status = $request->enum('status', PollResponseStatus::class);
        $optionIds = $fillOpenOptions->handle($poll, $request->user(), $status, $request->validated('note'));

        if ($optionIds === []) {
            $onlyFixedLeft = $poll->options()->whereHas('event')
                ->whereDoesntHave('responses', fn (Builder $query) => $query->where('user_id', $request->user()->getKey()))
                ->exists();

            return back()->with('error', __($onlyFixedLeft ? 'ui.poll.answer.onlyFixedOpen' : 'ui.poll.answer.noneOpen'));
        }

        foreach ($optionIds as $optionId) {
            PollResponseUpdated::dispatch($poll->id, $optionId, $request->user()->id);
        }

        DashboardChanged::dispatch($poll->group_id, [$request->user()->id]);

        return back()->with('success', trans_choice('ui.poll.answer.filled', count($optionIds), [
            'n' => count($optionIds),
            'status' => __('ui.poll.answer.'.$status->value),
        ]));
    }
}
