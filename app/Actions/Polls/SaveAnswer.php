<?php

namespace App\Actions\Polls;

use App\Enums\PollResponseStatus;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAnswer
{
    /**
     * Save a person's answer to one option, together with the note sent along (F-06).
     *
     * Without $replaceNote a saved note stays, so an editor never overwrites a person's own words.
     * A maybe needs a note, new or already saved. The check runs under the poll lock that every
     * answer and note write takes, so no parallel request can remove the note in between.
     * A fixed option refuses the answer, rechecked under the same lock (F-09).
     *
     * @throws ValidationException
     */
    public function handle(PollOption $option, User $person, PollResponseStatus $status, ?string $note, bool $replaceNote): void
    {
        DB::transaction(function () use ($option, $person, $status, $note, $replaceNote) {
            Poll::query()->whereKey($option->poll_id)->lockForUpdate()->firstOrFail();

            if ($option->event()->exists()) {
                throw ValidationException::withMessages(['status' => __('ui.poll.answer.optionFixed')]);
            }

            if ($status === PollResponseStatus::Maybe && $note === null && ! $option->hasNoteFrom($person)) {
                throw ValidationException::withMessages(['note' => __('ui.poll.answer.noteRequired')]);
            }

            $option->responses()->updateOrCreate(['user_id' => $person->getKey()], ['status' => $status]);

            if ($note === null) {
                return;
            }

            $saved = $option->notes()->firstOrCreate(['user_id' => $person->getKey()], ['note' => $note]);

            if ($replaceNote) {
                $saved->update(['note' => $note]);
            }
        });
    }
}
