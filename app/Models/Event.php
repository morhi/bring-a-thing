<?php

namespace App\Models;

use App\Enums\ParticipationStatus;
use App\Models\Concerns\HasEntityInviteLink;
use App\Models\Concerns\HasPersonRoles;
use App\Models\Concerns\HasSlug;
use App\Support\WallClock;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property int|null $group_id
 * @property int $organizer_id
 * @property string $title
 * @property string|null $description
 * @property string|null $location
 * @property Carbon|null $date
 * @property Carbon|null $starts_at
 * @property Carbon|null $end_date
 * @property Carbon|null $ends_at
 * @property int|null $origin_poll_option_id
 * @property int|null $parent_event_id
 * @property string|null $invite_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description', 'location', 'date', 'starts_at', 'end_date', 'ends_at'])]
#[Hidden(['invite_token'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasEntityInviteLink, HasFactory, HasPersonRoles, HasSlug;

    public const int TITLE_MAX_LENGTH = 255;

    /**
     * The guests resolved once per instance, since audience checks run per response.
     *
     * @var EloquentCollection<int, User>|null
     */
    protected ?EloquentCollection $resolvedGuests = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'starts_at' => 'datetime',
            'end_date' => 'date',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * The group this event belongs to; null for a standalone event.
     *
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * The user who created the event directly or fixed it from a poll.
     *
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * The poll option this event was fixed from (F-09), if any.
     *
     * @return BelongsTo<PollOption, $this>
     */
    public function originPollOption(): BelongsTo
    {
        return $this->belongsTo(PollOption::class, 'origin_poll_option_id');
    }

    /**
     * The source event of a follow-up poll this event was fixed from (F-12), if any.
     *
     * @return BelongsTo<Event, $this>
     */
    public function parentEvent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_event_id');
    }

    /**
     * The events fixed from this event's follow-up polls (one level only).
     *
     * @return HasMany<Event, $this>
     */
    public function childEvents(): HasMany
    {
        return $this->hasMany(self::class, 'parent_event_id')->chronological();
    }

    /**
     * Every participation status recorded for this event.
     *
     * @return HasMany<EventParticipation, $this>
     */
    public function participations(): HasMany
    {
        return $this->hasMany(EventParticipation::class);
    }

    /**
     * The lists attached to this event.
     *
     * @return HasMany<Roster, $this>
     */
    public function rosters(): HasMany
    {
        return $this->hasMany(Roster::class);
    }

    /**
     * The follow-up polls created within this event (F-12).
     *
     * @return HasMany<Poll, $this>
     */
    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }

    /**
     * The per-person read marks of the thread (F-20).
     *
     * @return MorphMany<ThreadRead, $this>
     */
    public function threadReads(): MorphMany
    {
        return $this->morphMany(ThreadRead::class, 'thread');
    }

    /**
     * Remove the event's comments and read marks with it: they are polymorphic and have no foreign key (F-20).
     */
    protected static function booted(): void
    {
        static::deleting(function (Event $event): void {
            $event->comments()->delete();
            $event->threadReads()->delete();
        });
    }

    /**
     * The event's own comment thread, oldest first (F-20).
     *
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    /**
     * The moment the event starts: its UTC instant, or midnight of its date when it has no time.
     */
    public function startsAt(): CarbonInterface
    {
        if ($this->starts_at === null) {
            return $this->date->copy()->startOfDay();
        }

        return $this->starts_at->copy();
    }

    /**
     * The day the event starts on in the given zone; a date without a time is the same day everywhere (section 9).
     */
    public function localDate(string $zone = WallClock::DEFAULT_ZONE): CarbonInterface
    {
        if ($this->starts_at === null) {
            return $this->date->copy()->startOfDay();
        }

        return $this->starts_at->copy()->setTimezone($zone)->startOfDay();
    }

    /**
     * Whether the event's start has passed (F-10).
     *
     * An event without a time stays current for its whole day, so people
     * can still accept or decline on the day itself.
     */
    public function isPast(): bool
    {
        if ($this->starts_at === null) {
            return $this->date->copy()->endOfDay()->isPast();
        }

        return $this->starts_at->isPast();
    }

    /**
     * Limit the query to events that have not started, mirroring isPast() (F-22).
     *
     * An event without a time stays current for its whole day.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->whereDate('date', '>=', now()->toDateString()))
            ->orWhere('starts_at', '>', now()));
    }

    /**
     * Order the query by start, an all-day event at the start of its date (F-10).
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function chronological(Builder $query, string $direction = 'asc'): void
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        $query->orderByRaw('coalesce(events.starts_at, events.date) '.$direction);
    }

    /**
     * The given user's participation status, or null when they have none.
     */
    public function statusOf(User $user): ?ParticipationStatus
    {
        return $this->participations->firstWhere('user_id', $user->getKey())?->status;
    }

    /**
     * Whether the user takes part with "accepted" or "pending" and may therefore create lists on the event (F-11, F-13).
     */
    public function hasParticipant(User $user): bool
    {
        return in_array($this->statusOf($user), [ParticipationStatus::Accepted, ParticipationStatus::Pending], true);
    }

    /**
     * Whether the user takes part with "accepted" and may therefore create follow-up polls (F-11, F-12).
     */
    public function hasAccepted(User $user): bool
    {
        return $this->statusOf($user) === ParticipationStatus::Accepted;
    }

    /**
     * The grant holders outside the group, or beside the organizer of a standalone event, who reach this event through an invite link (F-26, F-27).
     *
     * @return EloquentCollection<int, User>
     */
    public function guests(): EloquentCollection
    {
        if ($this->resolvedGuests !== null) {
            return $this->resolvedGuests;
        }

        $insiders = $this->insiders();

        return $this->resolvedGuests = $this->grantHolders()
            ->reject(fn (User $holder) => $insiders->contains('id', $holder->getKey()))
            ->values();
    }

    /**
     * Everyone on the participant lists, in list order (F-10, F-35).
     *
     * That is the insiders, former members who keep a status (F-04) and guests without one.
     *
     * @return EloquentCollection<int, User>
     */
    public function rowPeople(): EloquentCollection
    {
        $this->loadMissing('participations.user');

        return new EloquentCollection($this->insiders()
            ->toBase()
            ->concat($this->participations->map(fn (EventParticipation $participation) => $participation->user)->filter())
            ->concat($this->guests())
            ->unique('id')
            ->values()
            ->all());
    }

    /**
     * The people inside the event's circle without a grant: the group members, or the organizer of a standalone event (F-29).
     *
     * @return EloquentCollection<int, User>
     */
    public function insiders(): EloquentCollection
    {
        if ($this->group_id !== null) {
            $this->loadMissing('group.members');

            return $this->group->members;
        }

        $this->loadMissing('organizer');

        return new EloquentCollection(array_filter([$this->organizer]));
    }

    /**
     * Whether the user is inside the event's circle without a grant: a group member, or the organizer of a standalone event (F-29).
     */
    public function hasInsider(User $user): bool
    {
        if ($this->group_id === null) {
            return $this->organizer_id === $user->getKey();
        }

        return $this->group->hasMember($user);
    }

    /**
     * Whether the user may open the event: a group member or a holder of a grant that covers it (F-10, F-26, F-27).
     *
     * A standalone event opens to its organizer, to its parent event's
     * organizer and to grant holders only (F-29).
     */
    public function admits(User $user): bool
    {
        if ($this->hasInsider($user)) {
            return true;
        }

        if ($this->group_id === null && $this->parent_event_id !== null && $this->parentEvent?->organizer_id === $user->getKey()) {
            return true;
        }

        return $this->grantsAccessTo($user);
    }

    /**
     * The grant sources that open this event: its own link, its parent event's and the poll it was fixed from (F-26, F-27).
     *
     * A parent event passes its sources on, so a grant on a poll also
     * covers the child events of the events fixed from it.
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function grantSources(): array
    {
        $sources = [['event', $this->getKey()]];

        if ($this->origin_poll_option_id !== null && $this->originPollOption !== null) {
            $sources[] = ['poll', $this->originPollOption->poll_id];
        }

        if ($this->parent_event_id !== null && $this->parentEvent !== null) {
            $sources = [...$sources, ...$this->parentEvent->grantSources()];
        }

        return $sources;
    }

    /**
     * Limit the query to events the user reaches through a grant, mirroring grantSources() (F-26, F-27).
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function reachableThroughGrants(Builder $query, User $user): void
    {
        $eventIds = AccessGrant::idsFor($user, 'event');
        $pollIds = AccessGrant::idsFor($user, 'poll');

        $query->where(fn (Builder $query) => $query
            ->whereIn('events.id', $eventIds)
            ->orWhereIn('events.parent_event_id', $eventIds)
            ->orWhereHas('originPollOption', fn (Builder $option) => $option->whereIn('poll_id', $pollIds))
            ->orWhereHas('parentEvent.originPollOption', fn (Builder $option) => $option->whereIn('poll_id', $pollIds)));
    }

    /**
     * Limit the query to standalone events the user organizes, directly or through the parent event (F-29).
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function standaloneOrganizedBy(Builder $query, User $user): void
    {
        $query->whereNull('events.group_id')->where(fn (Builder $query) => $query
            ->where('events.organizer_id', $user->getKey())
            ->orWhereHas('parentEvent', fn (Builder $parent) => $parent->where('organizer_id', $user->getKey())));
    }

    /**
     * Limit the query to events the user may open: their groups', their own standalone events and those reached through a grant (F-22, F-26, F-29).
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('events.group_id', $user->groups()->select('groups.id'))
            ->orWhere(fn (Builder $query) => $query->standaloneOrganizedBy($user))
            ->orWhere(fn (Builder $query) => $query->reachableThroughGrants($user)));
    }

    /**
     * The name of the route that shows the event's join page.
     */
    protected function inviteJoinRouteName(): string
    {
        return 'events.join.show';
    }

    /**
     * The user's claims on items of this event's own lists, with item and list loaded.
     *
     * @return EloquentCollection<int, RosterItemClaim>
     */
    public function claimsOf(User $user): EloquentCollection
    {
        return RosterItemClaim::query()
            ->where('user_id', $user->getKey())
            ->whereHas('rosterItem.roster', fn (Builder $query) => $query->where('event_id', $this->getKey()))
            ->with('rosterItem.roster')
            ->get();
    }

    /**
     * Whether the user is the organizer or a group owner or admin, who edit and manage the event.
     *
     * A standalone event has only its organizer as manager (F-29).
     */
    public function isManagedBy(User $user): bool
    {
        if ($this->group_id === null) {
            return $this->organizer_id === $user->getKey();
        }

        // The organizer role lapses with the membership, so a removed member keeps no rights.
        if ($this->organizer_id === $user->getKey() && $this->group->hasMember($user)) {
            return true;
        }

        return $this->group->isAtLeastAdmin($user);
    }
}
