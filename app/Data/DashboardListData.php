<?php

namespace App\Data;

use App\Models\Event;
use App\Models\Roster;
use App\Models\RosterItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Spatie\LaravelData\Data;

class DashboardListData extends Data
{
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $date,
        public int $claimed_count,
        public int $item_count,
        public bool $is_shared,
        public bool $is_past,
        public ?string $group_name,
        public ?string $event_title,
        public ?string $event_slug,
    ) {}

    /**
     * Build the list rows every page shows, in the given order (F-13, F-22).
     *
     * A row names its event only when the viewer may open it, which an owner
     * of the list may not; the check runs once for all lists.
     *
     * @param  EloquentCollection<int, Roster>  $rosters
     * @return array<int, self>
     */
    public static function rowsFor(EloquentCollection $rosters, User $viewer): array
    {
        $rosters->loadMissing('items.claims', 'group', 'event');
        $eventIds = $rosters->pluck('event_id')->filter()->unique()->values()->all();
        $openable = $eventIds === [] ? collect() : Event::query()->visibleTo($viewer)->whereKey($eventIds)->pluck('id');

        return $rosters->toBase()
            ->map(fn (Roster $roster) => self::fromRoster($roster, $openable->contains($roster->event_id)))
            ->values()
            ->all();
    }

    /**
     * Build one list row with its claim progress and placement (F-22, F-28, F-29).
     *
     * An item counts as claimed once its quantity is covered, or at the first
     * claim without one. An event list without its own date shows the event's
     * date.
     */
    private static function fromRoster(Roster $roster, bool $namesEvent): self
    {
        return new self(
            slug: $roster->slug,
            title: $roster->title,
            date: ($roster->date ?? $roster->event?->localDate())?->format('Y-m-d'),
            claimed_count: $roster->items->filter(fn (RosterItem $item) => self::isClaimed($item))->count(),
            item_count: $roster->items->count(),
            is_shared: $roster->share_token !== null,
            is_past: $roster->isPast() || ($roster->event?->isPast() ?? false),
            group_name: $roster->group?->name,
            event_title: $namesEvent ? $roster->event?->title : null,
            event_slug: $namesEvent ? $roster->event?->slug : null,
        );
    }

    /**
     * Order lists by date with undated ones last, newest first within a day.
     *
     * @param  Builder<Roster>  $query
     * @return Builder<Roster>
     */
    public static function ordered(Builder $query): Builder
    {
        return $query
            ->orderByRaw('date is null')
            ->orderBy('date')
            ->latest('id');
    }

    /**
     * Whether the item's claims cover it.
     */
    private static function isClaimed(RosterItem $item): bool
    {
        if ($item->quantity === null) {
            return $item->claims->isNotEmpty();
        }

        return $item->remainingQuantity() <= 0;
    }
}
