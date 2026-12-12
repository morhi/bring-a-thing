<?php

namespace App\Data;

use App\Enums\DashboardPollStatus;
use App\Enums\PollGranularity;
use App\Enums\PollType;
use App\Models\Event;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollResponse;
use App\Models\User;
use App\Support\WallClock;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Spatie\LaravelData\Data;

class DashboardPollData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public PollType $type,
        public bool $uses_time_slots,
        public ?DashboardPollStatus $status,
        public ?string $group_name,
        public int $answered,
        public int $total,
        public int $answered_count,
        public int $audience_count,
        public bool $is_closed,
        public bool $is_fixed,
        public ?string $answer_deadline,
        public bool $deadline_passed,
        public ?EventLinkData $source_event,
    ) {}

    /**
     * Build the poll rows every page shows, in the given order (F-06, F-12, F-22).
     *
     * The audience of a poll needs its guests, so the relations and the grants
     * of all polls and their source events load up front. A row names its
     * source event only when the viewer may open it (F-12, F-26).
     *
     * @param  EloquentCollection<int, Poll>  $polls
     * @return array<int, self>
     */
    public static function rowsFor(EloquentCollection $polls, User $viewer): array
    {
        $polls->loadMissing([
            'group.members',
            'organizer',
            'event.organizer',
            'event.group.members',
            'event.originPollOption',
            'event.parentEvent.originPollOption',
            'options.responses',
            'options.event',
            'withdrawals',
        ]);
        /** @var EloquentCollection<int, Event> $events */
        $events = new EloquentCollection($polls->pluck('event')->filter()->unique('id')->values()->all());
        Poll::preloadGrantHolders($polls);
        Event::preloadGrantHolders($events);
        $openable = $events->isEmpty() ? collect() : Event::query()->visibleTo($viewer)->whereKey($events->modelKeys())->pluck('id');

        return $polls->toBase()
            ->map(fn (Poll $poll) => self::fromPoll($poll, $viewer, $openable->contains($poll->event_id)))
            ->values()
            ->all();
    }

    /**
     * Build one poll row with the viewer's own progress and the people who answered (F-06 to F-09, F-22).
     *
     * While the poll is open only unfixed options count for the own progress,
     * since fixed ones are locked (F-09). With no option to count, total is 0
     * and there is no own status; answered_count counts audience members with
     * at least one answer. group_name is null for a standalone poll. answer_deadline is a
     * UTC instant, shown in the viewer's zone (F-08).
     */
    private static function fromPoll(Poll $poll, User $viewer, bool $namesEvent): self
    {
        $options = $poll->closed_at === null ? $poll->options->reject(fn (PollOption $option) => $option->isFixed()) : $poll->options;
        $total = $options->count();
        $answered = $options->filter(fn (PollOption $option) => $option->responses->contains('user_id', $viewer->getKey()))->count();
        $audienceIds = $poll->audience()->map(fn (User $member) => $member->getKey());
        $respondentIds = $poll->options
            ->flatMap(fn (PollOption $option) => $option->responses->map(fn (PollResponse $response) => $response->user_id))
            ->unique();

        return new self(
            slug: $poll->slug,
            title: $poll->title,
            type: $poll->type,
            uses_time_slots: $poll->granularity === PollGranularity::Hour,
            status: self::status($answered, $total),
            group_name: $poll->group?->name,
            answered: $answered,
            total: $total,
            answered_count: $respondentIds->intersect($audienceIds)->count(),
            audience_count: $audienceIds->count(),
            is_closed: $poll->isClosed(),
            is_fixed: $poll->options->contains(fn (PollOption $option) => $option->isFixed()),
            answer_deadline: WallClock::iso($poll->answer_deadline),
            deadline_passed: $poll->hasPassedDeadline(),
            source_event: $namesEvent && $poll->event ? new EventLinkData($poll->event->slug, $poll->event->title) : null,
        );
    }

    /**
     * Map the answered option count to the own status, or none when there is nothing to answer.
     */
    private static function status(int $answered, int $total): ?DashboardPollStatus
    {
        if ($total === 0) {
            return null;
        }

        if ($answered === 0) {
            return DashboardPollStatus::Unanswered;
        }

        if ($answered < $total) {
            return DashboardPollStatus::Partial;
        }

        return DashboardPollStatus::Answered;
    }
}
