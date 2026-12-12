<?php

namespace App\Data;

use App\Models\Comment;
use App\Models\CustomField;
use App\Models\Roster;
use App\Models\RosterItem;
use App\Models\RosterItemClaim;
use App\Models\ThreadRead;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class RosterShowData extends Data
{
    /**
     * @param  array<int, RosterItemData>  $items
     * @param  array<int, CustomFieldData>  $custom_fields
     * @param  array<int, CommentData>  $comments
     * @param  array<int, ClaimTargetData>  $claim_targets
     * @param  array<int, AttendanceOptionData>  $attendance_options
     */
    public function __construct(
        public RosterData $roster,
        public array $items,
        public array $custom_fields,
        public array $comments,
        public int $unread_count,
        public array $claim_targets,
        public array $attendance_options,
        public bool $is_all_taken,
        public RosterPermissionsData $permissions,
        public bool $is_own_standalone,
    ) {}

    /**
     * Build the list page for the given user (F-13 to F-18, F-20).
     *
     * unread_count counts the list-level thread only: comments by others
     * since the viewer last opened it, all of them if never (F-20).
     * Items come sorted by their own date so the page can group them.
     * claim_targets lists the people a manager may claim for: on event
     * lists everyone the event admits (F-15), on group lists the members,
     * on standalone lists the owner and everyone holding a claim.
     * is_own_standalone marks the lists the page "Without groups" lists (F-29).
     */
    public static function forUser(Roster $roster, User $user): self
    {
        $roster->load([
            'owner',
            'group.members',
            'event.group',
            'customFields',
            'attendancePollOption.poll',
            'attendancePollOption.responses',
            'comments.user',
            'items' => fn ($query) => $query->with([
                'claims.user',
                'customFieldValues',
                'attendancePollOption.poll',
                'attendancePollOption.responses',
                'comments.user',
            ])->orderBy('date'),
        ]);

        $permissions = RosterPermissionsData::forUser($roster, $user);
        $items = $roster->items->map(fn (RosterItem $item) => RosterItemData::forUser($item, $user, $permissions->can_manage_claims));

        return new self(
            roster: RosterData::forUser($roster, $user),
            items: $items->all(),
            custom_fields: $roster->customFields->map(fn (CustomField $field) => CustomFieldData::fromField($field))->all(),
            comments: $roster->comments->map(fn (Comment $comment) => CommentData::forUser($comment, $user))->all(),
            unread_count: ThreadRead::unreadCount($roster, $user),
            claim_targets: $permissions->can_manage_claims ? self::claimTargets($roster)->all() : [],
            attendance_options: $permissions->can_add_items || $permissions->can_edit_items ? AttendanceOptionData::forGroup($roster->group, $user) : [],
            is_all_taken: $items->isNotEmpty() && $items->every(fn (RosterItemData $item) => $item->is_fully_claimed),
            permissions: $permissions,
            is_own_standalone: $roster->group_id === null && $roster->event_id === null && $roster->owner_id === $user->id,
        );
    }

    /**
     * The people a manager may claim for on this list (F-15).
     *
     * @return Collection<int, ClaimTargetData>
     */
    private static function claimTargets(Roster $roster): Collection
    {
        $people = match (true) {
            $roster->event_id !== null => $roster->event->insiders()->concat($roster->event->guests()),
            $roster->group_id !== null => $roster->group->members,
            default => $roster->items
                ->flatMap(fn (RosterItem $item) => $item->claims->map(fn (RosterItemClaim $claim) => $claim->user))
                ->push($roster->owner),
        };

        return $people
            ->filter()
            ->unique('id')
            ->map(fn (User $person) => new ClaimTargetData($person->id, $person->name))
            ->values();
    }
}
