<?php

namespace App\Data;

use App\Models\Event;
use App\Models\Group;
use App\Models\User;
use Spatie\LaravelData\Data;

class EventFormData extends Data
{
    /**
     * @param  array<int, RosterParentData>|null  $groups  Set on the page opened outside a group: the groups to pick from.
     */
    public function __construct(
        public ?string $group_slug,
        public ?string $group_name,
        public ?EventData $event,
        public ?int $parent_event_id = null,
        public ?string $parent_event_title = null,
        public ?array $groups = null,
        public bool $can_delete = false,
        public ?EventDeleteCountsData $delete_counts = null,
        public ?string $parent_event_slug = null,
        public bool $from_all = false,
        public bool $from_without_group = false,
    ) {}

    /**
     * Build the "New event" page, or the same page in edit mode when an event is given (F-10).
     *
     * The delete action lives on the edit page: can_delete and delete_counts
     * (everything the deletion removes) reach whoever may delete the event.
     * A standalone event has no group (F-29): group_slug and group_name are null.
     */
    public static function forGroup(?Group $group, ?Event $event = null, ?Event $parent = null, ?User $user = null): self
    {
        $canDelete = $event !== null && $user?->can('delete', $event) === true;

        return new self(
            group_slug: $group?->slug,
            group_name: $group?->name,
            event: $event && $user ? EventData::fromEvent($event, $user) : null,
            parent_event_id: $parent?->id,
            parent_event_title: $parent?->title,
            parent_event_slug: $parent?->slug,
            can_delete: $canDelete,
            delete_counts: $canDelete ? EventDeleteCountsData::fromEvent($event) : null,
        );
    }

    /**
     * Build the "New event" page opened outside a group, offering every group of the user (F-10, F-29).
     *
     * Creating is allowed in every group the user is a member of, the same
     * set as the group page's create buttons, or standalone without a group;
     * the form posts to events.store-any with an optional group_id.
     * from_all returns back and cancel to "All events" (F-10).
     * from_without_group does the same for "Without groups" (F-29).
     */
    public static function forCreate(User $user, bool $fromAll = false, bool $fromWithoutGroup = false): self
    {
        return new self(
            group_slug: '',
            group_name: '',
            event: null,
            groups: RosterParentData::forGroups($user),
            from_all: $fromAll,
            from_without_group: $fromWithoutGroup,
        );
    }
}
