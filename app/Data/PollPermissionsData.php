<?php

namespace App\Data;

use App\Actions\Access\ResolveTopmostAncestor;
use App\Models\Poll;
use App\Models\User;
use Spatie\LaravelData\Data;

class PollPermissionsData extends Data
{
    public function __construct(
        public bool $can_edit,
        public bool $can_delete,
        public bool $can_respond,
        public bool $can_fix,
        public bool $can_close,
        public bool $can_reopen,
        public bool $can_manage_invite_link,
        public bool $can_view_group,
        public bool $can_view_source_event,
        public bool $can_withdraw,
        public bool $can_edit_answers,
        public bool $can_reorder,
        public bool $can_manage_roles,
    ) {}

    /**
     * Resolve which poll actions the user may see (F-06 to F-09).
     *
     * Attendance polls never offer fixing (F-07). A date finder poll closes
     * by fixing dates; plain closing is only offered once it has a fixed
     * option, for example after reopening. Fixing stays possible on a
     * poll closed by its deadline (F-08). can_manage_invite_link shows
     * the invite link card to editors (F-27); can_view_group is also true
     * for guests who reach the poll through a grant, who open the
     * restricted group page (F-26, F-27). can_view_source_event makes the source
     * event of a follow-up poll the parent to link and return to (F-12).
     * can_withdraw shows "Withdraw" (F-08).
     * can_edit_answers offers "Edit answers" in the table (F-06).
     * can_reorder shows the drag handles, also on a closed poll (F-06).
     * can_manage_roles lets the viewer set other people's roles; it follows the topmost ancestor (F-35).
     */
    public static function forUser(Poll $poll, User $user): self
    {
        $canEdit = $user->can('update', $poll);
        $isOpen = ! $poll->isClosed();

        return new self(
            can_edit: $canEdit,
            can_delete: $user->can('delete', $poll),
            can_respond: $isOpen && $user->can('respond', $poll),
            can_fix: $poll->allowsFixing() && $user->can('fix', $poll),
            can_close: $isOpen && $canEdit && $poll->canCloseWithoutFixing(),
            can_reopen: ! $isOpen && $canEdit,
            can_manage_invite_link: $user->can('manageInviteLink', $poll),
            can_view_group: $poll->group !== null && $user->can('view', $poll->group),
            can_view_source_event: $poll->event !== null && $user->can('view', $poll->event),
            can_withdraw: $user->can('withdraw', $poll),
            can_edit_answers: $user->can('editAnswers', $poll),
            can_reorder: $canEdit,
            can_manage_roles: $user->can('update', app(ResolveTopmostAncestor::class)->handle($poll)),
        );
    }
}
