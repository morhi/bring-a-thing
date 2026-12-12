<?php

namespace App\Data;

use App\Models\Event;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Data;

class WithoutGroupData extends Data
{
    /**
     * @param  array<int, DashboardListData>  $lists
     * @param  array<int, DashboardPollData>  $polls
     * @param  array<int, DashboardEventData>  $events
     */
    public function __construct(
        public array $lists,
        public array $polls,
        public array $events,
    ) {}

    /**
     * Build the virtual group "Without groups" of a person (F-29).
     *
     * Holds the person's own standalone lists, polls and events. Past and
     * closed items stay on the page, since it is the only way back to them
     * outside a group; open polls and upcoming events come first, upcoming
     * events soonest first and past ones latest first. Follow-up
     * polls and child events live on their event page. Items reached through
     * invite links are not the person's own, so they never show here (F-26,
     * F-27).
     */
    public static function forUser(User $user): self
    {
        $lists = DashboardListData::ordered(self::lists($user))->get();

        $polls = self::polls($user)
            ->orderByRaw('closed_at is not null')
            ->orderBy('id')
            ->get();

        [$past, $upcoming] = self::events($user)->chronological()->get()->partition(fn (Event $event) => $event->isPast());

        return new self(
            lists: DashboardListData::rowsFor($lists, $user),
            polls: DashboardPollData::rowsFor($polls, $user),
            events: DashboardEventData::rowsFor($upcoming->concat($past->reverse())->values(), $user),
        );
    }

    /**
     * The counts for the dashboard card, or null without an own standalone list, poll or event (F-22, F-29).
     *
     * The counts cover active lists, open polls and upcoming events, like
     * those of a group card. The card stays while only past or closed items
     * are left, since the page is the only way back to them.
     */
    public static function countsFor(User $user): ?DashboardWithoutGroupData
    {
        if (! self::lists($user)->exists() && ! self::polls($user)->exists() && ! self::events($user)->exists()) {
            return null;
        }

        return new DashboardWithoutGroupData(
            lists_count: self::lists($user)->active()->count(),
            polls_count: self::polls($user)->whereNull('closed_at')->count(),
            events_count: self::events($user)->upcoming()->count(),
        );
    }

    /**
     * The person's own lists without group and event (F-13, F-29).
     *
     * @return Builder<Roster>
     */
    private static function lists(User $user): Builder
    {
        return Roster::query()
            ->whereNull('group_id')
            ->whereNull('event_id')
            ->where('owner_id', $user->getKey());
    }

    /**
     * The person's own standalone polls, without follow-up polls (F-06, F-29).
     *
     * @return Builder<Poll>
     */
    private static function polls(User $user): Builder
    {
        return Poll::query()
            ->whereNull('group_id')
            ->whereNull('event_id')
            ->where('organizer_id', $user->getKey());
    }

    /**
     * The person's own standalone events, without child events (F-10, F-29).
     *
     * @return Builder<Event>
     */
    private static function events(User $user): Builder
    {
        return Event::query()
            ->whereNull('group_id')
            ->whereNull('parent_event_id')
            ->where('organizer_id', $user->getKey());
    }
}
