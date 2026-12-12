<?php

namespace App\Data;

use App\Enums\GroupRole;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\Data;

class GroupShowData extends Data
{
    /**
     * @param  array<int, GroupMemberData>  $members
     * @param  array<int, DashboardPollData>  $polls
     * @param  array<int, DashboardEventData>  $events
     * @param  array<int, DashboardListData>  $lists
     * @param  array<int, InviteFriendData>  $friends
     */
    public function __construct(
        public string $slug,
        public string $name,
        public bool $is_guest,
        public ?GroupRole $own_role,
        public array $members,
        public array $polls,
        public array $events,
        public array $lists,
        public GroupPermissionsData $permissions,
        public ?GroupInviteLinkData $invite_link,
        public array $friends,
        public int $pending_request_count,
    ) {}

    /**
     * Build the group page for a member (F-03, F-04, F-06, F-10, F-13).
     *
     * Polls: open first, newest first, follow-up polls included (F-12). Events: upcoming by start, then past with the most
     * recent first. Lists: group lists and the lists of the group's events,
     * active ones before past ones.
     * Invite link, friend suggestions and other members' emails only reach
     * owners and admins. pending_request_count badges the settings button for
     * whoever resolves membership requests, and is 0 for everyone else (F-03).
     */
    public static function forUser(Group $group, User $user): self
    {
        $group->load([
            'members',
            'polls' => function (HasMany $polls) use ($user) {
                /** @var HasMany<Poll, Group> $polls */
                return $polls->visibleTo($user)->latest();
            },
            'events',
        ]);
        $lists = Roster::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('group_id', $group->getKey())->whereNull('event_id'))
                ->orWhereIn('event_id', $group->events->modelKeys()))
            ->visibleTo($user);

        $canInvite = $user->can('invite', $group);

        return new self(
            slug: $group->slug,
            name: $group->name,
            is_guest: false,
            own_role: $group->members->firstWhere('id', $user->getKey())->pivot->role,
            members: GroupMemberData::listOf($group->members, $user),
            polls: self::pollRows($group, $group->polls, $user),
            events: self::eventRows($group->events, $user),
            lists: self::listRows($lists, $user),
            permissions: GroupPermissionsData::forUser($group, $user),
            invite_link: $user->can('manageInviteLink', $group) ? GroupInviteLinkData::fromGroup($group) : null,
            friends: $canInvite ? InviteFriendData::listFor($user) : [],
            pending_request_count: $user->can('resolveMembershipRequest', $group) ? $group->membershipRequests()->count() : 0,
        );
    }

    /**
     * Build the restricted group page for a link guest (F-26, F-27).
     *
     * Holds only the polls and events a grant reaches and the lists of
     * those events (F-13). Members, settings,
     * invite link, friends and create actions stay out of the props, so a
     * hidden item or person never reaches the browser. The members are
     * still loaded, since poll counts need the audience.
     */
    public static function forGuest(Group $group, User $user): self
    {
        $group->load('members');
        $polls = Poll::query()->whereBelongsTo($group)->reachableThroughGrants($user)->latest()->get();
        $events = Event::query()->whereBelongsTo($group)->reachableThroughGrants($user)->get();
        $lists = Roster::query()->whereIn('event_id', $events->modelKeys())->visibleTo($user);

        return new self(
            slug: $group->slug,
            name: $group->name,
            is_guest: true,
            own_role: null,
            members: [],
            polls: self::pollRows($group, $polls, $user),
            events: self::eventRows($events, $user),
            lists: self::listRows($lists, $user),
            permissions: GroupPermissionsData::forGuest($group, $user),
            invite_link: null,
            friends: [],
            pending_request_count: 0,
        );
    }

    /**
     * Order the poll rows: open first, newest first within each part.
     *
     * Every poll gets the loaded group, so its members load only once.
     *
     * @param  Collection<int, Poll>  $polls
     * @return array<int, DashboardPollData>
     */
    private static function pollRows(Group $group, Collection $polls, User $user): array
    {
        $polls->each(fn (Poll $poll) => $poll->setRelation('group', $group));

        return DashboardPollData::rowsFor($polls->sortBy(fn (Poll $poll) => $poll->isClosed() ? 1 : 0)->values(), $user);
    }

    /**
     * Order the event rows: upcoming by start, then past with the most recent first.
     *
     * @param  Collection<int, Event>  $events
     * @return array<int, DashboardEventData>
     */
    private static function eventRows(Collection $events, User $user): array
    {
        [$past, $upcoming] = $events->partition(fn (Event $event) => $event->isPast());
        $startOf = fn (Event $event) => $event->startsAt()->getTimestamp();

        return DashboardEventData::rowsFor($upcoming->sortBy($startOf)->concat($past->sortByDesc($startOf))->values(), $user);
    }

    /**
     * Order the list rows by date, with the past lists last.
     *
     * @param  Builder<Roster>  $query
     * @return array<int, DashboardListData>
     */
    private static function listRows(Builder $query, User $user): array
    {
        [$past, $active] = collect(DashboardListData::rowsFor(DashboardListData::ordered($query)->get(), $user))
            ->partition(fn (DashboardListData $list) => $list->is_past);

        return $active->concat($past)->values()->all();
    }
}
