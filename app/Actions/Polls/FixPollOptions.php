<?php

namespace App\Actions\Polls;

use App\Actions\Events\CreateEventFromPollOption;
use App\Models\Event;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FixPollOptions
{
    public function __construct(private CreateEventFromPollOption $createEvent) {}

    /**
     * Fix the selected options of a date finder poll and, unless $close is false, close it (F-09).
     *
     * The poll row lock is taken first, the same one every answer and note write takes, so no
     * answer lands between the check and the participation snapshot. A poll that is closed
     * already stays as it is: fixing never reopens it.
     *
     * Each option becomes an event with participation derived from its
     * responses; the option then counts as fixed through that event. Events
     * of a follow-up poll attach to the source event (F-12). titles names
     * events by option slug; options without one take the poll's title.
     *
     * @param  Collection<int, PollOption>  $options
     * @param  array<string, string|null>  $titles
     * @return Collection<int, Event>
     *
     * @throws ValidationException
     */
    public function handle(Poll $poll, Collection $options, array $titles = [], bool $close = true): Collection
    {
        return DB::transaction(function () use ($poll, $options, $titles, $close) {
            $locked = Poll::query()->whereKey($poll->getKey())->lockForUpdate()->firstOrFail();

            if ($options->contains(fn (PollOption $option) => $option->event()->exists())) {
                throw ValidationException::withMessages(['options' => 'An option is already fixed.']);
            }

            $events = $options->map(fn (PollOption $option) => $this->createEvent->handle($option->setRelation('poll', $poll), title: $titles[$option->slug] ?? null));

            if ($close && ! $locked->isClosed()) {
                $poll->close();
            }

            return $events;
        });
    }
}
