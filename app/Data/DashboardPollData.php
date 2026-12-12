<?php

namespace App\Data;

use App\Enums\DashboardPollStatus;
use App\Models\Poll;
use App\Support\WallClock;
use Spatie\LaravelData\Data;

class DashboardPollData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public DashboardPollStatus $status,
        public ?string $group_name,
        public int $answered,
        public int $total,
        public bool $is_closed,
        public ?string $answer_deadline,
        public ?EventLinkData $source_event,
    ) {}

    /**
     * Build a poll row with the person's own answer status (F-22, F-29).
     *
     * Expects the group, the person's own responses on the options and their events to be
     * loaded, and the source event limited to what the person may open, so a row never names a
     * hidden one (F-12). While the poll is open only unfixed options count, since fixed ones are locked (F-09). A poll without options counts as not answered; group_name is
     * null for a standalone poll. answer_deadline is a UTC instant, shown in the viewer's zone (F-08).
     */
    public static function fromPoll(Poll $poll): self
    {
        $options = $poll->closed_at === null ? $poll->options->reject(fn ($option) => $option->isFixed()) : $poll->options;
        $total = $options->count();
        $answered = $options->filter(fn ($option) => $option->responses->isNotEmpty())->count();

        return new self(
            slug: $poll->slug,
            title: $poll->title,
            status: self::status($answered, $total),
            group_name: $poll->group?->name,
            answered: $answered,
            total: $total,
            is_closed: $poll->closed_at !== null,
            answer_deadline: WallClock::iso($poll->answer_deadline),
            source_event: $poll->event ? new EventLinkData($poll->event->slug, $poll->event->title) : null,
        );
    }

    /**
     * Map the answered option count to the own status.
     */
    private static function status(int $answered, int $total): DashboardPollStatus
    {
        if ($answered === 0) {
            return DashboardPollStatus::Unanswered;
        }

        if ($answered < $total) {
            return DashboardPollStatus::Partial;
        }

        return DashboardPollStatus::Answered;
    }
}
