<?php

namespace App\Data;

use App\Enums\ParticipationStatus;
use App\Models\Event;
use App\Models\User;
use App\Support\WallClock;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Spatie\LaravelData\Data;

class DashboardEventData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $group_slug,
        public ?string $group_name,
        public ?string $date,
        public ?string $starts_at,
        public ?string $location,
        public bool $is_past,
        public bool $is_from_poll,
        public ?EventSummaryData $parent_event,
        public int $accepted_count,
        public int $pending_count,
        public ?ParticipationStatus $own_status,
    ) {}

    /**
     * Build the event rows every page shows, in the given order (F-10, F-22).
     *
     * A row names its parent only when the viewer may open it (F-12, F-26);
     * the parents load in one query.
     *
     * @param  EloquentCollection<int, Event>  $events
     * @return array<int, self>
     */
    public static function rowsFor(EloquentCollection $events, User $viewer): array
    {
        $events->loadMissing('group', 'participations');
        $parentIds = $events->pluck('parent_event_id')->filter()->unique()->values()->all();
        $parents = $parentIds === [] ? collect() : Event::query()->visibleTo($viewer)->whereKey($parentIds)->get()->keyBy('id');

        return $events->toBase()
            ->map(fn (Event $event) => self::fromEvent($event, $viewer, $parents->get($event->parent_event_id)))
            ->values()
            ->all();
    }

    /**
     * Build one event row with the counts and the viewer's own status (F-10, F-11).
     *
     * Group slug and name are null for a standalone event (F-29). The caller
     * passes a null parent when the viewer may not open it.
     */
    private static function fromEvent(Event $event, User $viewer, ?Event $parent): self
    {
        return new self(
            slug: $event->slug,
            title: $event->title,
            group_slug: $event->group?->slug,
            group_name: $event->group?->name,
            date: $event->date?->format('Y-m-d'),
            starts_at: WallClock::iso($event->starts_at),
            location: $event->location,
            is_past: $event->isPast(),
            is_from_poll: $event->origin_poll_option_id !== null,
            parent_event: $parent ? EventSummaryData::fromEvent($parent) : null,
            accepted_count: $event->participations->where('status', ParticipationStatus::Accepted)->count(),
            pending_count: $event->participations->where('status', ParticipationStatus::Pending)->count(),
            own_status: $event->statusOf($viewer),
        );
    }
}
