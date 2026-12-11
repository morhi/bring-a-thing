<?php

namespace App\Actions\Polls;

use App\Enums\PollResponseStatus;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveNote
{
    /**
     * Save or clear a person's note on one option (F-06).
     *
     * An empty note clears it, which is refused while the answer is maybe. The check runs under
     * the poll lock that every answer and note write takes. A fixed option refuses the note (F-09).
     *
     * @throws ValidationException
     */
    public function handle(PollOption $option, User $person, string $note): void
    {
        DB::transaction(function () use ($option, $person, $note) {
            Poll::query()->whereKey($option->poll_id)->lockForUpdate()->firstOrFail();

            if ($option->event()->exists()) {
                throw ValidationException::withMessages(['note' => __('ui.poll.answer.optionFixed')]);
            }

            if ($note !== '') {
                $option->notes()->updateOrCreate(['user_id' => $person->getKey()], ['note' => $note]);

                return;
            }

            if ($option->responses()->where('user_id', $person->getKey())->where('status', PollResponseStatus::Maybe)->exists()) {
                throw ValidationException::withMessages(['note' => __('ui.poll.note.requiredForMaybe')]);
            }

            $option->notes()->where('user_id', $person->getKey())->delete();
        });
    }
}
