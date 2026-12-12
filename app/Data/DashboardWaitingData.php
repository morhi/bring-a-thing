<?php

namespace App\Data;

use App\Enums\DashboardWaitingKind;
use App\Enums\ParticipationStatus;
use App\Enums\PollType;
use App\Models\Event;
use App\Models\Poll;
use App\Support\WallClock;
use Spatie\LaravelData\Data;

class DashboardWaitingData extends Data
{
    public function __construct(
        public DashboardWaitingKind $kind,
        public string $slug,
        public string $title,
        public ?PollType $poll_type,
        public ?bool $uses_time_slots,
        public ?string $group_slug,
        public ?string $group_name,
        public ?int $answered,
        public ?int $total,
        public ?string $date,
        public ?string $starts_at,
        public ?int $accepted_count,
        public ?EventSummaryData $source_event,
        public ?EventSummaryData $parent_event,
    ) {}

    /**
     * Build the row of an open poll the person has not answered completely (F-06, F-12).
     *
     * Expects group and event to be loaded. The poll's row decides the own
     * progress and whether the person may see the source event.
     */
    public static function fromPoll(Poll $poll, DashboardPollData $row): self
    {
        return new self(
            kind: DashboardWaitingKind::Poll,
            slug: $poll->slug,
            title: $poll->title,
            poll_type: $poll->type,
            uses_time_slots: $row->uses_time_slots,
            group_slug: $poll->group?->slug,
            group_name: $poll->group?->name,
            answered: $row->answered,
            total: $row->total,
            date: null,
            starts_at: null,
            accepted_count: null,
            source_event: $row->source_event && $poll->event ? EventSummaryData::fromEvent($poll->event) : null,
            parent_event: null,
        );
    }

    /**
     * Build the row of an upcoming event the person has not answered yet (F-11).
     *
     * Expects group, the parent event and the participations to be loaded.
     */
    public static function fromEvent(Event $event): self
    {
        return new self(
            kind: DashboardWaitingKind::Event,
            slug: $event->slug,
            title: $event->title,
            poll_type: null,
            uses_time_slots: null,
            group_slug: $event->group?->slug,
            group_name: $event->group?->name,
            answered: null,
            total: null,
            date: $event->date?->format('Y-m-d'),
            starts_at: WallClock::iso($event->starts_at),
            accepted_count: $event->participations->where('status', ParticipationStatus::Accepted)->count(),
            source_event: null,
            parent_event: $event->parentEvent ? EventSummaryData::fromEvent($event->parentEvent) : null,
        );
    }
}
