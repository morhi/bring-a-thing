<?php

namespace App\Data;

use App\Actions\Access\ResolveTopmostAncestor;
use App\Enums\ParticipationStatus;
use App\Models\Comment;
use App\Models\Event;
use App\Models\PersonRole;
use App\Models\Poll;
use App\Models\RosterItemClaim;
use App\Models\ThreadRead;
use App\Models\User;
use Spatie\LaravelData\Data;

class EventShowData extends Data
{
    /**
     * @param  array<int, ParticipationData>  $participants
     * @param  array<int, EventClaimData>  $own_claims
     * @param  array<int, DashboardListData>  $lists
     * @param  array<int, DashboardPollData>  $follow_up_polls
     * @param  array<int, DashboardEventData>  $child_events
     * @param  array<int, CommentData>  $comments
     * @param  array<int, InviteFriendData>  $friends
     */
    public function __construct(
        public EventData $event,
        public ?ParticipationStatus $own_status,
        public int $accepted_count,
        public int $pending_count,
        public int $declined_count,
        public array $participants,
        public array $own_claims,
        public array $lists,
        public array $follow_up_polls,
        public array $child_events,
        public array $comments,
        public int $unread_count,
        public EventPermissionsData $permissions,
        public ?EntityInviteLinkData $invite_link,
        public int $role_max_length,
        public bool $is_own_standalone,
        public array $friends,
    ) {}

    /**
     * Build the event page for the given member (F-10, F-11).
     *
     * participants lists every group member, with a null status for those
     * without participation, plus former members who keep a status (F-04);
     * a standalone event lists its organizer instead of members (F-29).
     * Lists, follow-up polls and child events show to everyone who may open
     * the event, whatever their participation (F-11 to F-13); a follow-up
     * poll the person withdrew from stays hidden (F-08).
     * own_claims feeds the decline confirmation. comments is the event's
     * own thread, which everyone who sees the event may read (F-20);
     * unread_count is the number of comments by others since the viewer last
     * opened it, all of them if never (F-20).
     * Guests with a grant on the event (F-26, F-27) join the participants
     * after the group members. invite_link is only set for managers (F-26),
     * who also get their friends as suggestions for mailing it.
     * is_own_standalone marks the events the page "Without groups" lists (F-29).
     * Every participant carries the role saved on the topmost ancestor (F-35).
     */
    public static function forUser(Event $event, User $user): self
    {
        $event->loadMissing('group.members', 'organizer', 'originPollOption.poll', 'parentEvent', 'participations.user', 'childEvents.participations', 'rosters.items.claims', 'polls.options.responses', 'polls.withdrawals', 'comments.user');

        $statuses = $event->participations->keyBy('user_id');
        $roles = app(ResolveTopmostAncestor::class)->handle($event)->personRoles()->pluck('role', 'user_id');
        $participants = $event->rowPeople()->toBase()
            ->map(fn (User $person) => new ParticipationData($person->id, $person->name, $statuses->get($person->id)?->status, $roles->get($person->id)));

        $followUpPolls = $event->polls
            ->each(fn (Poll $poll) => $poll->setRelation('event', $event)->setRelation('group', $event->group))
            ->filter(fn (Poll $poll) => $poll->isOpenTo($user));

        $permissions = EventPermissionsData::forUser($event, $user);

        return new self(
            event: EventData::fromEvent($event, $user),
            own_status: $event->statusOf($user),
            accepted_count: $event->participations->where('status', ParticipationStatus::Accepted)->count(),
            pending_count: $event->participations->where('status', ParticipationStatus::Pending)->count(),
            declined_count: $event->participations->where('status', ParticipationStatus::Declined)->count(),
            participants: $participants->all(),
            own_claims: $event->claimsOf($user)->map(fn (RosterItemClaim $claim) => EventClaimData::fromClaim($claim))->all(),
            lists: DashboardListData::rowsFor($event->rosters, $user),
            follow_up_polls: DashboardPollData::rowsFor($followUpPolls->sortBy(fn (Poll $poll) => $poll->isClosed() ? 1 : 0)->values(), $user),
            child_events: DashboardEventData::rowsFor($event->childEvents->sortBy(fn (Event $child) => $child->startsAt()->getTimestamp())->values(), $user),
            comments: $event->comments->map(fn (Comment $comment) => CommentData::forUser($comment->setRelation('commentable', $event), $user))->all(),
            unread_count: ThreadRead::unreadCount($event, $user),
            permissions: $permissions,
            invite_link: $permissions->can_manage_invite_link ? EntityInviteLinkData::fromEntity($event) : null,
            role_max_length: PersonRole::MAX_LENGTH,
            is_own_standalone: $event->group_id === null && $event->parent_event_id === null && $event->organizer_id === $user->id,
            friends: $permissions->can_manage_invite_link ? InviteFriendData::listFor($user) : [],
        );
    }
}
