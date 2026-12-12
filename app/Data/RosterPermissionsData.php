<?php

namespace App\Data;

use App\Models\Roster;
use App\Models\RosterItem;
use App\Models\User;
use Spatie\LaravelData\Data;

class RosterPermissionsData extends Data
{
    public function __construct(
        public bool $can_edit,
        public bool $can_delete,
        public bool $can_duplicate,
        public bool $can_add_items,
        public bool $can_edit_items,
        public bool $can_manage_claims,
        public bool $can_share,
        public bool $can_view_event,
    ) {}

    /**
     * Resolve which list actions the user may see (F-13 to F-15, F-17).
     *
     * can_edit_items mirrors RosterItemPolicy update and delete, which hold for every item of the list alike (F-14).
     * can_share shows the Share button, matching the sharing routes (F-19).
     * can_view_event makes the event of an event list the parent to link and return to (F-13).
     * Claiming needs no permission here: everyone who sees the list claims (F-15).
     */
    public static function forUser(Roster $roster, User $user): self
    {
        return new self(
            can_edit: $user->can('update', $roster),
            can_delete: $user->can('delete', $roster),
            can_duplicate: $user->can('duplicate', $roster),
            can_add_items: $user->can('create', [RosterItem::class, $roster]),
            can_edit_items: $roster->isManagedBy($user),
            can_manage_claims: $roster->isManagedBy($user),
            can_share: $user->can('update', $roster),
            can_view_event: $roster->event !== null && $user->can('view', $roster->event),
        );
    }
}
