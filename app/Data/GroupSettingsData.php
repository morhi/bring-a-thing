<?php

namespace App\Data;

use App\Models\Group;
use App\Models\GroupMembershipRequest;
use App\Models\Roster;
use App\Models\User;
use Spatie\LaravelData\Data;

class GroupSettingsData extends Data
{
    /**
     * @param  array<int, GroupMemberData>  $members
     * @param  array<int, InviteFriendData>  $friends
     * @param  array<int, GroupMembershipRequestData>  $membership_requests
     */
    public function __construct(
        public string $slug,
        public string $name,
        public bool $members_can_set_status,
        public array $members,
        public GroupSettingsPermissionsData $permissions,
        public array $friends,
        public array $membership_requests,
        public int $poll_count,
        public int $event_count,
        public int $list_count,
        public ?GroupInviteLinkData $invite_link,
    ) {}

    /**
     * Build the group settings page for an owner or admin (F-03).
     *
     * Pending membership requests reach the owner only, who resolves them (F-03).
     * The counts feed the delete confirmation, which names what goes with the group.
     * invite_link feeds the "Share" button of the members box (F-04).
     */
    public static function forUser(Group $group, User $user): self
    {
        $group->load('members')->loadCount(['polls', 'events']);

        return new self(
            slug: $group->slug,
            name: $group->name,
            members_can_set_status: $group->members_can_set_status,
            members: GroupMemberData::listOf($group->members),
            permissions: GroupSettingsPermissionsData::forUser($group, $user),
            friends: InviteFriendData::listFor($user),
            membership_requests: self::requestRows($group, $user),
            poll_count: (int) $group->polls_count,
            event_count: (int) $group->events_count,
            list_count: self::listCount($group),
            invite_link: $user->can('manageInviteLink', $group) ? GroupInviteLinkData::fromGroup($group) : null,
        );
    }

    /**
     * Count the group lists and the lists of the group's events, which go with the group (F-03).
     */
    private static function listCount(Group $group): int
    {
        return Roster::query()
            ->where('group_id', $group->getKey())
            ->orWhereIn('event_id', $group->events()->select('id'))
            ->count();
    }

    /**
     * List the pending requests, oldest first, for the owner.
     *
     * @return array<int, GroupMembershipRequestData>
     */
    private static function requestRows(Group $group, User $user): array
    {
        if (! $user->can('resolveMembershipRequest', $group)) {
            return [];
        }

        return $group->membershipRequests()->with('user')->oldest()->get()
            ->map(fn (GroupMembershipRequest $request) => GroupMembershipRequestData::fromRequest($request))
            ->all();
    }
}
