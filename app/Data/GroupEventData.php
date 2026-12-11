<?php

namespace App\Data;

use App\Enums\ParticipationStatus;
use App\Models\Event;
use App\Models\User;
use App\Support\WallClock;
use Spatie\LaravelData\Data;

class GroupEventData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $date,
        public ?string $starts_at,
        public ?string $location,
        public bool $is_past,
        public bool $is_from_poll,
        public ?string $parent_event_title,
        public ?string $parent_event_date,
        public ?string $parent_event_starts_at,
        public int $accepted_count,
        public int $pending_count,
        public ?ParticipationStatus $own_status,
    ) {}

    /**
     * Build an event row of the group page with the counts and the user's own status (F-10, F-11).
     *
     * The parent fields name the parent of a child event with its start, because
     * several parents can share a title; the caller passes null when the person
     * may not open the parent (F-12, F-26).
     */
    public static function forUser(Event $event, User $user, ?Event $parent = null): self
    {
        return new self(
            slug: $event->slug,
            title: $event->title,
            date: $event->date?->format('Y-m-d'),
            starts_at: WallClock::iso($event->starts_at),
            location: $event->location,
            is_past: $event->isPast(),
            is_from_poll: $event->origin_poll_option_id !== null,
            parent_event_title: $parent?->title,
            parent_event_date: $parent?->date?->format('Y-m-d'),
            parent_event_starts_at: WallClock::iso($parent?->starts_at),
            accepted_count: $event->participations->where('status', ParticipationStatus::Accepted)->count(),
            pending_count: $event->participations->where('status', ParticipationStatus::Pending)->count(),
            own_status: $event->statusOf($user),
        );
    }
}
