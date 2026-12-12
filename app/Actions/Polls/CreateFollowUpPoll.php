<?php

namespace App\Actions\Polls;

use App\Enums\PollGranularity;
use App\Enums\PollType;
use App\Models\Event;
use App\Models\Poll;
use App\Models\User;
use App\Support\WallClock;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CreateFollowUpPoll
{
    public function __construct(private CreatePollOptions $createOptions) {}

    /**
     * Create a date finder or attendance poll within the event (F-12).
     *
     * The poll belongs to the event's group, or stays standalone with a
     * standalone event (F-29), and keeps the event as its source, which
     * opens it to everyone who may open the event and attaches dates fixed
     * from it to the event as child events (F-09, F-12).
     *
     * @param  array{title: string, description?: string|null, type: PollType, granularity: PollGranularity, answer_deadline?: CarbonInterface|null, auto_close?: bool}  $attributes
     * @param  array<int, array{date: string, starts_at?: string|null, ends_at?: string|null, label?: string|null}>  $options
     */
    public function handle(Event $event, User $organizer, array $attributes, bool $usesExplicitOptions, array $options, ?string $startsOn, ?string $endsOn): Poll
    {
        return DB::transaction(function () use ($event, $organizer, $attributes, $usesExplicitOptions, $options, $startsOn, $endsOn) {
            $poll = Poll::query()->make([
                'title' => $attributes['title'],
                'description' => $attributes['description'] ?? null,
            ]);
            $poll->type = $attributes['type'];
            $poll->granularity = $attributes['granularity'];
            $poll->organizer_id = $organizer->getKey();
            $poll->group_id = $event->group_id;
            $poll->event_id = $event->getKey();
            $poll->setAnswerDeadline($attributes['answer_deadline'] ?? null, $attributes['auto_close'] ?? false);
            $poll->save();

            $this->createOptions->handle($poll, $usesExplicitOptions, $options, $startsOn, $endsOn, WallClock::zoneOf($organizer));

            return $poll;
        });
    }
}
