<?php

namespace App\Data;

use App\Enums\ParticipationStatus;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\RosterItemClaim;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class DashboardData extends Data
{
    /**
     * @param  array<int, DashboardWaitingData>  $waiting
     * @param  array<int, DashboardEventData>  $upcoming
     * @param  array<int, DashboardClaimData>  $claims
     * @param  array<int, DashboardPollData>  $polls
     * @param  array<int, DashboardListData>  $lists
     * @param  array<int, DashboardGroupData>  $groups
     */
    public function __construct(
        public array $waiting,
        public array $upcoming,
        public array $claims,
        public array $polls,
        public array $lists,
        public array $groups,
        public ?DashboardWithoutGroupData $withoutGroup,
    ) {}

    /**
     * Build the dashboard of a person (F-22).
     *
     * Everything is scoped to the person's groups and visibility rules, and
     * each part loads its relations up front, so the query count does not
     * grow with the data. Past events and lists are left out. Groups hold
     * member groups and guest groups by name; the virtual group "Without
     * groups" only shows with an own groupless list, poll or event (F-29).
     */
    public static function forUser(User $user): self
    {
        $groups = $user->groups()
            ->withCount([
                'members',
                'polls as open_polls_count' => function (Builder $query) use ($user) {
                    /** @var Builder<Poll> $query */
                    return $query->whereNull('closed_at')->visibleTo($user);
                },
                'events as upcoming_events_count' => function (Builder $query) {
                    /** @var Builder<Event> $query */
                    return $query->upcoming();
                },
            ])
            ->get();
        $groupIds = $groups->modelKeys();
        $guestGroups = self::guestGroups($user, $groupIds);
        $listCounts = self::activeListCounts($user, $groupIds, $guestGroups->modelKeys());

        $openPolls = self::openPolls($user);
        $polls = DashboardPollData::rowsFor($openPolls, $user);
        // A waiting tile shows the same progress and source event as the poll row
        $pollRows = collect($polls)->keyBy('slug');
        $waiting = [
            ...self::pollsToAnswer($openPolls, $user)->map(fn (Poll $poll) => DashboardWaitingData::fromPoll($poll, $pollRows->get($poll->slug)))->all(),
            ...self::eventsWith($user, $groupIds, ParticipationStatus::Pending)->map(fn (Event $event) => DashboardWaitingData::fromEvent($event))->all(),
        ];
        $upcoming = DashboardEventData::rowsFor(self::eventsWith($user, $groupIds, ParticipationStatus::Accepted), $user);
        $claims = self::upcomingClaims($user, $groupIds)->map(fn (RosterItemClaim $claim) => DashboardClaimData::fromClaim($claim))->all();
        $lists = DashboardListData::rowsFor(self::activeLists($user), $user);
        $groupCards = $groups->toBase()
            ->map(fn (Group $group) => DashboardGroupData::fromGroup($group, $listCounts->get($group->getKey(), 0)))
            ->concat($guestGroups->map(fn (Group $group) => DashboardGroupData::forGuest($group, $listCounts->get($group->getKey(), 0))))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return new self(
            waiting: $waiting,
            upcoming: $upcoming,
            claims: $claims,
            polls: $polls,
            lists: $lists,
            groups: $groupCards,
            withoutGroup: WithoutGroupData::countsFor($user),
        );
    }

    /**
     * The groups the person reaches only through invite links, with their counts (F-22, F-26, F-27).
     *
     * Member groups are left out, so membership wins over a grant inside
     * the group. Poll and event counts only cover items a grant reaches.
     *
     * @param  array<int, int>  $memberGroupIds
     * @return \Illuminate\Database\Eloquent\Collection<int, Group>
     */
    private static function guestGroups(User $user, array $memberGroupIds)
    {
        return Group::query()
            ->whereKeyNot($memberGroupIds)
            ->reachableThroughGrants($user)
            ->withCount([
                'polls as open_polls_count' => function (Builder $query) use ($user) {
                    /** @var Builder<Poll> $query */
                    return $query->whereNull('closed_at')->reachableThroughGrants($user);
                },
                'events as upcoming_events_count' => function (Builder $query) use ($user) {
                    /** @var Builder<Event> $query */
                    return $query->upcoming()->reachableThroughGrants($user);
                },
            ])
            ->get();
    }

    /**
     * The number of active lists per group card that the person may open (F-13, F-22).
     *
     * A group's lists are its group lists and the lists of its events, since
     * event lists carry no group of their own. Member and guest cards count
     * the same way, so a list keeps its count when a guest joins; a guest
     * only reaches the lists of events a grant opens.
     *
     * @param  array<int, int>  $memberGroupIds
     * @param  array<int, int>  $guestGroupIds
     * @return Collection<int, int>
     */
    private static function activeListCounts(User $user, array $memberGroupIds, array $guestGroupIds): Collection
    {
        if ($memberGroupIds === [] && $guestGroupIds === []) {
            return collect();
        }

        return Roster::query()
            ->active()
            ->visibleTo($user)
            ->where(fn (Builder $query) => $query
                ->whereIn('group_id', $memberGroupIds)
                ->orWhereIn('event_id', Event::query()->select('id')->whereIn('group_id', $memberGroupIds))
                ->orWhereIn('event_id', Event::query()->select('id')->whereIn('group_id', $guestGroupIds)->reachableThroughGrants($user)))
            ->addSelect(['event_group_id' => Event::query()->select('group_id')->whereColumn('events.id', 'rosters.event_id')])
            ->get()
            ->countBy(fn (Roster $roster): int => $roster->group_id ?? (int) $roster->event_group_id);
    }

    /**
     * The open polls the person may see (F-06, F-12, F-22).
     *
     * Follow-up polls pass through Poll::visibleTo() like every other poll,
     * whatever the person's participation in the source event. The scope
     * also adds polls reached through a grant (F-26, F-27).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Poll>
     */
    private static function openPolls(User $user)
    {
        return Poll::query()
            ->whereNull('closed_at')
            ->visibleTo($user)
            ->orderBy('id')
            ->get();
    }

    /**
     * The open polls the person has not answered for every unfixed option (F-06, F-09, F-12).
     *
     * Expects the options with their responses and events to be loaded.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Poll>  $openPolls
     * @return \Illuminate\Database\Eloquent\Collection<int, Poll>
     */
    private static function pollsToAnswer($openPolls, User $user)
    {
        return $openPolls
            ->filter(fn (Poll $poll) => $poll->options->contains(fn ($option) => ! $option->isFixed() && ! $option->responses->contains('user_id', $user->getKey())))
            ->values();
    }

    /**
     * The upcoming events of the person's groups where they have the given status (F-10, F-11).
     *
     * Includes own standalone events (F-29) and events reached through a
     * grant (F-26, F-27). A sub-event only counts while pending, because it
     * needs an answer then. Loads the participations, which fill the counts.
     *
     * @param  array<int, int>  $groupIds
     * @return \Illuminate\Database\Eloquent\Collection<int, Event>
     */
    private static function eventsWith(User $user, array $groupIds, ParticipationStatus $status)
    {
        return Event::query()
            ->upcoming()
            ->when($status !== ParticipationStatus::Pending, fn (Builder $query) => $query->whereNull('parent_event_id'))
            ->where(fn (Builder $query) => $query
                ->whereIn('group_id', $groupIds)
                ->orWhere(fn (Builder $query) => $query->standaloneOrganizedBy($user))
                ->orWhere(fn (Builder $query) => $query->reachableThroughGrants($user)))
            ->whereHas('participations', fn (Builder $query) => $query
                ->where('user_id', $user->getKey())
                ->where('status', $status))
            ->with([
                'group',
                // A grant may reach a sub-event only, so the parent is named only to those who may open it
                'parentEvent' => fn ($query) => $query->visibleTo($user),
                'participations',
            ])
            ->chronological()
            ->get();
    }

    /**
     * The person's claims on lists that are not past and that they still see (F-15, F-22).
     *
     * An event list needs an event the person may open and that has not
     * started; a group list needs membership; a standalone list shows
     * through the claim itself. A list or item without a date stays.
     *
     * @param  array<int, int>  $groupIds
     * @return Collection<int, RosterItemClaim>
     */
    private static function upcomingClaims(User $user, array $groupIds)
    {
        $today = Carbon::today();
        $claims = RosterItemClaim::query()
            ->where('user_id', $user->getKey())
            ->with('rosterItem.roster.event')
            ->get();

        // One query for all event lists, so the claim count adds no query per list
        $eventRosterIds = $claims->map(fn (RosterItemClaim $claim) => $claim->rosterItem->roster)->whereNotNull('event_id')->pluck('id')->unique();
        $visibleEventRosterIds = $eventRosterIds->isEmpty() ? collect() : Roster::query()->visibleTo($user)->whereKey($eventRosterIds->all())->pluck('id');

        return $claims
            ->filter(function (RosterItemClaim $claim) use ($groupIds, $today, $visibleEventRosterIds) {
                $roster = $claim->rosterItem->roster;
                $date = $claim->rosterItem->date ?? $roster->date;

                if ($roster->event_id !== null) {
                    return $visibleEventRosterIds->contains($roster->id) && ! $roster->event->isPast();
                }

                if ($roster->group_id !== null && ! in_array($roster->group_id, $groupIds, true)) {
                    return false;
                }

                return $date === null || $date->gte($today);
            })
            ->sortBy(fn (RosterItemClaim $claim) => ($claim->rosterItem->date ?? $claim->rosterItem->roster->date ?? $claim->rosterItem->roster->event?->localDate())?->format('Y-m-d') ?? '9999-12-31')
            ->values();
    }

    /**
     * The active lists the person may open, in groups, events and standalone (F-13, F-22).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Roster>
     */
    private static function activeLists(User $user)
    {
        return DashboardListData::ordered(Roster::query()->visibleTo($user)->active())->get();
    }
}
