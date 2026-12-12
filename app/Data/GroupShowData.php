<?php

namespace App\Data;

use App\Enums\GroupRole;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\Data;

class GroupShowData extends Data
{
    private const array POLL_RELATIONS = ['event.originPollOption', 'event.parentEvent.originPollOption', 'options.responses', 'options.event', 'withdrawals'];

    /**
     * @param  array<int, GroupMemberData>  $members
     * @param  array<int, GroupPollData>  $polls
     * @param  array<int, GroupEventData>  $events
     * @param  array<int, GroupListData>  $lists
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
     * recent first. Lists: group lists only, event lists live in the event.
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
                return $polls->visibleTo($user)->with(self::POLL_RELATIONS)->latest();
            },
            'events' => fn (HasMany $events) => $events->with('participations'),
            'rosters' => fn (HasMany $rosters) => $rosters->whereNull('event_id')->with('items.claims')->latest(),
        ]);

        $canInvite = $user->can('invite', $group);

        return new self(
            slug: $group->slug,
            name: $group->name,
            is_guest: false,
            own_role: $group->members->firstWhere('id', $user->getKey())->pivot->role,
            members: GroupMemberData::listOf($group->members, $user),
            polls: self::pollRows($group, $group->polls),
            events: self::eventRows($group->events, $user),
            lists: $group->rosters->map(fn (Roster $roster) => GroupListData::fromRoster($roster))->all(),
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
        $polls = Poll::query()->whereBelongsTo($group)->reachableThroughGrants($user)->with(self::POLL_RELATIONS)->latest()->get();
        $events = Event::query()->whereBelongsTo($group)->reachableThroughGrants($user)->with('participations')->get();
        $lists = Roster::query()->whereIn('event_id', $events->modelKeys())->visibleTo($user)->with('items.claims')->latest()->get();

        return new self(
            slug: $group->slug,
            name: $group->name,
            is_guest: true,
            own_role: null,
            members: [],
            polls: self::pollRows($group, $polls),
            events: self::eventRows($events, $user),
            lists: $lists->map(fn (Roster $roster) => GroupListData::fromRoster($roster))->all(),
            permissions: GroupPermissionsData::forGuest($group, $user),
            invite_link: null,
            friends: [],
            pending_request_count: 0,
        );
    }

    /**
     * Order the poll rows: open first, newest first within each part.
     *
     * The audience of every poll needs its guests, so the grants of all
     * polls and their source events load in one query.
     *
     * @param  Collection<int, Poll>  $polls
     * @return array<int, GroupPollData>
     */
    private static function pollRows(Group $group, Collection $polls): array
    {
        $polls->each(fn (Poll $poll) => $poll->setRelation('group', $group)->event?->setRelation('group', $group));
        $sourceEvents = $polls->pluck('event')->filter();
        Poll::preloadGrantHolders($polls);
        Event::preloadGrantHolders($sourceEvents);

        return $polls
            ->sortBy(fn (Poll $poll) => $poll->isClosed() ? 1 : 0)
            ->map(fn (Poll $poll) => GroupPollData::fromPoll($poll))
            ->values()
            ->all();
    }

    /**
     * Order the event rows: upcoming by start, then past with the most recent first.
     *
     * The parent comes from the listed events only, so a link guest
     * never learns the title of a parent they cannot open (F-26) and no
     * extra query runs.
     *
     * @param  Collection<int, Event>  $events
     * @return array<int, GroupEventData>
     */
    private static function eventRows(Collection $events, User $user): array
    {
        [$past, $upcoming] = $events->partition(fn (Event $event) => $event->isPast());
        $listed = $events->keyBy('id');
        $startOf = fn (Event $event) => $event->startsAt()->getTimestamp();

        return $upcoming->sortBy($startOf)
            ->concat($past->sortByDesc($startOf))
            ->map(fn (Event $event) => GroupEventData::forUser($event, $user, $listed->get($event->parent_event_id)))
            ->values()
            ->all();
    }
}
