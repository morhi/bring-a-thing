<?php

namespace App\Actions\Polls;

use App\Enums\PollResponseStatus;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FillOpenOptions
{
    /**
     * Answer every option the person has not answered yet with the given status (F-06).
     *
     * Fixed options are skipped (F-09). Existing answers stay, so the person can mark the exceptions first and fill the rest afterwards.
     * A note goes on every filled option that has none; existing notes stay. A maybe without
     * a note is refused if any of these options has none.
     *
     * @return list<int> Ids of the options that were answered
     *
     * @throws ValidationException
     */
    public function handle(Poll $poll, User $person, PollResponseStatus $status, ?string $note = null): array
    {
        return DB::transaction(function () use ($poll, $person, $status, $note) {
            Poll::query()->whereKey($poll->getKey())->lockForUpdate()->firstOrFail();

            $openOptions = $poll->options()
                ->whereDoesntHave('event')
                ->whereDoesntHave('responses', fn (Builder $query) => $query->where('user_id', $person->getKey()))
                ->lockForUpdate()
                ->get();

            if ($status === PollResponseStatus::Maybe && $note === null && $openOptions->contains(fn (PollOption $option) => ! $option->hasNoteFrom($person))) {
                throw ValidationException::withMessages(['note' => __('ui.poll.answer.noteRequired')]);
            }

            $optionIds = [];

            foreach ($openOptions as $option) {
                $option->responses()->firstOrCreate(
                    ['user_id' => $person->getKey()],
                    ['status' => $status],
                );

                if ($note !== null) {
                    $option->notes()->firstOrCreate(['user_id' => $person->getKey()], ['note' => $note]);
                }

                $optionIds[] = $option->id;
            }

            return $optionIds;
        });
    }
}
