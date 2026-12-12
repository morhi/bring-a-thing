<?php

namespace App\Data;

use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\User;
use Spatie\LaravelData\Data;

class PollFormData extends Data
{
    /**
     * The time a new slot gets when no other slot exists yet (F-06).
     */
    public const DEFAULT_SLOT_START = '19:30';

    public const DEFAULT_SLOT_END = '22:00';

    /**
     * @param  array<int, RosterParentData>|null  $groups  Set on the page opened outside a group: the groups to pick from.
     */
    public function __construct(
        public ?string $group_slug,
        public ?string $group_name,
        public ?EventSummaryData $source_event,
        public ?PollData $poll,
        public string $today,
        public string $default_slot_start,
        public string $default_slot_end,
        public ?array $groups = null,
        public bool $from_all = false,
        public bool $from_without_group = false,
        public ?PollDeleteCountsData $delete_counts = null,
    ) {}

    /**
     * Build the "New poll" page, or the same page in edit mode when a poll is given (F-06, F-08).
     *
     * In edit mode type and granularity are fixed (F-06), and each option
     * carries is_schedule_locked and can_remove for its row. For a
     * follow-up poll source_event names the event (F-12). today is the
     * server date, before which the option calendar takes no options.
     * A standalone poll has no group: group_slug and group_name are null (F-29).
     */
    public static function forGroup(?Group $group, ?Poll $poll = null, ?User $user = null): self
    {
        $data = $poll && $user ? PollData::fromPoll($poll, $user) : null;

        return new self(
            ...self::calendarDefaults(),
            group_slug: $group?->slug,
            group_name: $group?->name,
            source_event: $data?->source_event,
            poll: $data,
            delete_counts: $data && $user->can('delete', $poll) ? PollDeleteCountsData::fromPoll($poll) : null,
        );
    }

    /**
     * Build the "New poll" page opened outside a group, offering every group of the user (F-06, F-29).
     *
     * Creating is allowed in every group the user is a member of, the same
     * set as the group page's create buttons, or standalone without a group;
     * the form posts to polls.store-any with an optional group_id.
     * from_all returns back and cancel to "All polls" (F-31).
     * from_without_group does the same for "Without groups" (F-29).
     */
    public static function forCreate(User $user, bool $fromAll = false, bool $fromWithoutGroup = false): self
    {
        return new self(
            ...self::calendarDefaults(),
            group_slug: '',
            group_name: '',
            source_event: null,
            poll: null,
            groups: RosterParentData::forGroups($user),
            from_all: $fromAll,
            from_without_group: $fromWithoutGroup,
        );
    }

    /**
     * Build the "New follow-up poll" page within the event (F-12).
     *
     * The form posts to events.polls.store.
     */
    public static function forEvent(Event $event): self
    {
        return new self(
            ...self::calendarDefaults(),
            group_slug: $event->group?->slug,
            group_name: $event->group?->name,
            source_event: EventSummaryData::fromEvent($event),
            poll: null,
        );
    }

    /**
     * The option calendar's server date and default slot time.
     *
     * @return array{today: string, default_slot_start: string, default_slot_end: string}
     */
    private static function calendarDefaults(): array
    {
        return [
            'today' => now()->toDateString(),
            'default_slot_start' => self::DEFAULT_SLOT_START,
            'default_slot_end' => self::DEFAULT_SLOT_END,
        ];
    }
}
