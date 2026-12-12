<?php

namespace App\Data;

use App\Actions\Access\ResolveTopmostAncestor;
use App\Models\Event;
use App\Models\Roster;
use App\Models\User;
use Spatie\LaravelData\Data;

class EventPermissionsData extends Data
{
    public function __construct(
        public bool $can_edit,
        public bool $can_respond,
        public bool $can_set_status_for_others,
        public bool $can_remove_participants,
        public bool $can_create_follow_up_poll,
        public bool $can_create_sub_event,
        public bool $can_create_list,
        public bool $can_manage_invite_link,
        public bool $can_view_group,
        public bool $can_view_parent,
        public bool $can_withdraw,
        public bool $can_manage_roles,
    ) {}

    /**
     * Resolve which event actions the user may see (F-10, F-11, F-12).
     *
     * can_set_status_for_others decides whether "Manage" appears on the
     * participation block. Accepted participants and managers create
     * follow-up polls, and only on events without a parent event.
     * can_create_list follows the list policy: participants and managers (F-13).
     * can_manage_invite_link shows the Share button to managers (F-26).
     * can_view_group is also true for guests who reach the event through a
     * grant; they open the restricted group page (F-26, F-27).
     * can_view_parent makes the parent of a sub-event the target of back link and redirects (F-10).
     * can_withdraw shows "Withdraw" (F-11).
     * can_manage_roles lets the viewer set other people's roles; it follows the topmost ancestor (F-35).
     */
    public static function forUser(Event $event, User $user): self
    {
        return new self(
            can_edit: $user->can('update', $event),
            can_respond: $user->can('respond', $event),
            can_set_status_for_others: $user->can('setStatusForOthers', $event),
            can_remove_participants: $user->can('removeParticipant', $event),
            can_create_follow_up_poll: $user->can('createFollowUpPoll', $event),
            can_create_sub_event: $user->can('createSubEvent', $event),
            can_create_list: $user->can('createForEvent', [Roster::class, $event]),
            can_manage_invite_link: $user->can('manageInviteLink', $event),
            can_view_group: $event->group !== null && $user->can('view', $event->group),
            can_view_parent: $event->parentEvent !== null && $user->can('view', $event->parentEvent),
            can_withdraw: $user->can('withdraw', $event),
            can_manage_roles: $user->can('update', app(ResolveTopmostAncestor::class)->handle($event)),
        );
    }
}
