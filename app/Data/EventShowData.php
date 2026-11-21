<?php

namespace App\Data;

use App\Enums\ParticipationStatus;
use App\Models\Comment;
use App\Models\Event;
use App\Models\EventParticipation;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\RosterItemClaim;
use App\Models\ThreadRead;
use App\Models\User;
use Spatie\LaravelData\Data;

class EventShowData extends Data
{
    /**
     * @param  array<int, ParticipationData>  $participants
     * @param  array<int, EventClaimData>  $own_claims
     * @param  array<int, GroupListData>  $lists
     * @param  array<int, GroupPollData>  $follow_up_polls
     * @param  array<int, GroupEventData>  $child_events
     * @param  array<int, CommentData>  $comments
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
     * after the group members. invite_link is only set for managers (F-26).
     */
    public static function forUser(Event $event, User $user): self
    {
        $event->loadMissing('group.members', 'organizer', 'originPollOption.poll', 'parentEvent', 'participations.user', 'childEvents.participations', 'rosters.items.claims', 'polls.options.responses', 'polls.withdrawals', 'comments.user');

        $statuses = $event->participations->keyBy('user_id');
        $insiders = $event->insiders();
        $participants = $insiders
            ->map(fn (User $member) => new ParticipationData($member->id, $member->name, $statuses->get($member->id)?->status))
            ->concat($event->participations
                ->reject(fn (EventParticipation $participation) => $insiders->contains('id', $participation->user_id))
                ->map(fn (EventParticipation $participation) => new ParticipationData($participation->user_id, $participation->user?->name, $participation->status)))
            ->concat($event->guests()
                ->reject(fn (User $guest) => $statuses->has($guest->id))
                ->map(fn (User $guest) => new ParticipationData($guest->id, $guest->name, null)))
            ->values();

        $followUpPolls = $event->polls
            ->each(fn (Poll $poll) => $poll->setRelation('event', $event)->setRelation('group', $event->group))
            ->filter(fn (Poll $poll) => $poll->isOpenTo($user));

        $permissions = EventPermissionsData::forUser($event, $user);

        return new self(
            event: EventData::fromEvent($event),
            own_status: $event->statusOf($user),
            accepted_count: $event->participations->where('status', ParticipationStatus::Accepted)->count(),
            pending_count: $event->participations->where('status', ParticipationStatus::Pending)->count(),
            declined_count: $event->participations->where('status', ParticipationStatus::Declined)->count(),
            participants: $participants->all(),
            own_claims: $event->claimsOf($user)->map(fn (RosterItemClaim $claim) => EventClaimData::fromClaim($claim))->all(),
            lists: $event->rosters->map(fn (Roster $roster) => GroupListData::fromRoster($roster))->all(),
            follow_up_polls: $followUpPolls->sortBy(fn (Poll $poll) => $poll->isClosed() ? 1 : 0)->map(fn (Poll $poll) => GroupPollData::fromPoll($poll))->values()->all(),
            child_events: $event->childEvents->sortBy(fn (Event $child) => $child->startsAt()->getTimestamp())->map(fn (Event $child) => GroupEventData::forUser($child, $user))->values()->all(),
            comments: $event->comments->map(fn (Comment $comment) => CommentData::forUser($comment->setRelation('commentable', $event), $user))->all(),
            unread_count: ThreadRead::unreadCount($event, $user),
            permissions: $permissions,
            invite_link: $permissions->can_manage_invite_link ? EntityInviteLinkData::fromEntity($event) : null,
        );
    }
}
