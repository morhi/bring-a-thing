<?php

namespace App\Models;

use App\Enums\PollGranularity;
use App\Enums\PollResponseStatus;
use App\Enums\PollType;
use App\Models\Concerns\HasEntityInviteLink;
use App\Models\Concerns\HasPersonRoles;
use App\Models\Concerns\HasSlug;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property PollType $type
 * @property PollGranularity $granularity
 * @property int $organizer_id
 * @property int|null $group_id
 * @property int|null $event_id
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $answer_deadline
 * @property bool $auto_close
 * @property string|null $invite_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description'])]
#[Hidden(['invite_token'])]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasEntityInviteLink, HasFactory, HasPersonRoles, HasSlug;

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
            'type' => PollType::class,
            'granularity' => PollGranularity::class,
            'closed_at' => 'datetime',
            'answer_deadline' => 'datetime',
            'auto_close' => 'boolean',
        ];
    }

    /**
     * The user who created and organizes the poll.
     *
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * The group this poll is attached to; null for a standalone poll.
     *
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Remove the poll's comments and read marks with it: they are polymorphic and have no foreign key (F-20).
     */
    protected static function booted(): void
    {
        static::deleting(function (Poll $poll): void {
            $poll->comments()->delete();
            $poll->threadReads()->delete();
        });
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
     * The poll's own comment thread, oldest first (F-20).
     *
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    /**
     * The source event of a follow-up poll (F-12), if any.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The candidate days or slots, in calendar order.
     *
     * @return HasMany<PollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderByRaw('coalesce(poll_options.starts_at, poll_options.date)')->orderBy('id');
    }

    /**
     * The saved positions and done flags of the person rows (F-06).
     *
     * @return HasMany<PollRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(PollRow::class);
    }

    /**
     * The events fixed from this poll's options (F-09).
     *
     * @return HasManyThrough<Event, PollOption, $this>
     */
    public function fixedEvents(): HasManyThrough
    {
        return $this->hasManyThrough(Event::class, PollOption::class, 'poll_id', 'origin_poll_option_id')
            ->chronological();
    }

    /**
     * The people who withdrew from the poll; they leave its audience (F-08).
     *
     * @return HasMany<PollWithdrawal, $this>
     */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(PollWithdrawal::class);
    }

    /**
     * Whether the user withdrew from the poll (F-08).
     */
    public function hasWithdrawn(User $user): bool
    {
        if ($this->relationLoaded('withdrawals')) {
            return $this->withdrawals->contains('user_id', $user->getKey());
        }

        return $this->withdrawals()->where('user_id', $user->getKey())->exists();
    }

    /**
     * Whether an event was fixed from one of the poll's options (F-09).
     */
    public function hasFixedOption(): bool
    {
        return $this->fixedEvents()->exists();
    }

    /**
     * Whether this is a date finder poll, the only type with a best option and fixing (F-07).
     */
    public function isDateFinder(): bool
    {
        return $this->type === PollType::DateFinder;
    }

    /**
     * Whether the poll is closed to new responses and option changes (F-08).
     */
    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /**
     * Close the poll to new responses and option changes.
     */
    public function close(): void
    {
        $this->closed_at = now();
        $this->save();
    }

    /**
     * Reopen the poll; events fixed from it stay (F-08).
     *
     * Past its deadline, auto-close turns off, or the scheduler would close the poll again right away.
     */
    public function reopen(): void
    {
        $this->closed_at = null;

        if ($this->hasPassedDeadline()) {
            $this->auto_close = false;
        }

        $this->save();
    }

    /**
     * Set the optional answer deadline; auto-close needs a deadline to act on (F-08).
     */
    public function setAnswerDeadline(?CarbonInterface $deadline, bool $autoClose): void
    {
        $this->answer_deadline = $deadline?->toImmutable()->utc();
        $this->auto_close = $deadline !== null && $autoClose;
    }

    /**
     * Whether the poll has an answer deadline that lies in the past (F-08).
     */
    public function hasPassedDeadline(): bool
    {
        return $this->answer_deadline !== null && $this->answer_deadline->lessThanOrEqualTo(now());
    }

    /**
     * Whether the poll was closed by its answer deadline rather than by hand or by fixing (F-08).
     * The scheduler closes at or after the deadline, so a deliberate close before it has an earlier closed_at.
     */
    public function wasClosedAutomatically(): bool
    {
        return $this->isClosed()
            && $this->auto_close
            && $this->hasPassedDeadline()
            && $this->closed_at->greaterThanOrEqualTo($this->answer_deadline);
    }

    /**
     * Whether dates may still be fixed: on an open poll, and on one closed by its deadline, whatever is fixed already (F-08, F-09).
     */
    public function allowsFixing(): bool
    {
        if (! $this->isClosed()) {
            return true;
        }

        return $this->wasClosedAutomatically();
    }

    /**
     * Limit the query to open polls whose auto-close deadline has passed (F-08).
     *
     * @param  Builder<Poll>  $query
     */
    #[Scope]
    protected function dueForAutoClose(Builder $query): void
    {
        $query->whereNull('closed_at')
            ->where('auto_close', true)
            ->whereNotNull('answer_deadline')
            ->where('answer_deadline', '<=', now());
    }

    /**
     * Whether the user may see and answer the poll (F-06, F-12, F-26, F-27).
     *
     * Besides the circle within the group, or the organizer's circle of a
     * standalone poll (F-29), a grant on the poll itself opens it, and a
     * follow-up poll also opens to everyone the source event's grants
     * reach. Participation in the source event plays no part. A person
     * who withdrew loses the poll altogether (F-08).
     */
    public function isOpenTo(User $user): bool
    {
        if ($this->includesMember($user)) {
            return true;
        }

        if ($this->hasWithdrawn($user)) {
            return false;
        }

        if ($this->accessGrants()->where('user_id', $user->getKey())->exists()) {
            return true;
        }

        return $this->event_id !== null && $this->event->grantsAccessTo($user);
    }

    /**
     * The grant sources that open this poll: its own link and, for a follow-up poll, those of its source event (F-26, F-27).
     *
     * @return array<int, array{0: string, 1: int}>
     */
    public function grantSources(): array
    {
        $sources = [['poll', $this->getKey()]];

        if ($this->event_id !== null && $this->event !== null) {
            $sources = [...$sources, ...$this->event->grantSources()];
        }

        return $sources;
    }

    /**
     * The grant holders outside the group, or beside the organizer of a standalone poll, who belong to the poll's audience (F-26, F-27).
     *
     * Holders of a grant on the poll itself and, on a follow-up poll, the
     * guests of the source event belong to it. Holders who withdrew are
     * left out (F-08).
     *
     * @return EloquentCollection<int, User>
     */
    public function guests(): EloquentCollection
    {
        if ($this->resolvedGuests !== null) {
            return $this->resolvedGuests;
        }

        $this->loadMissing('withdrawals');
        $insiders = $this->insiders();

        $direct = $this->holdersOf([['poll', $this->getKey()]]);
        $throughEvent = $this->event_id === null ? new EloquentCollection : $this->event->guests();

        return $this->resolvedGuests = $direct
            ->concat($throughEvent)
            ->unique('id')
            ->reject(fn (User $guest) => $insiders->contains('id', $guest->getKey()))
            ->reject(fn (User $guest) => $this->hasWithdrawn($guest))
            ->values();
    }

    /**
     * The people inside the poll's circle without a grant: the group members, or for a standalone poll its organizer and the source event's organizer (F-29).
     *
     * @return EloquentCollection<int, User>
     */
    public function insiders(): EloquentCollection
    {
        if ($this->group_id !== null) {
            $this->loadMissing('group.members');

            return $this->group->members;
        }

        $this->loadMissing('organizer', 'event.organizer');

        return new EloquentCollection(array_filter([$this->organizer, $this->event?->organizer]))->unique('id')->values();
    }

    /**
     * The name of the route that shows the poll's join page.
     */
    protected function inviteJoinRouteName(): string
    {
        return 'polls.join.show';
    }

    /**
     * Whether the user belongs to the poll's circle without a grant (F-06, F-12, F-29).
     *
     * Every group member does, on a follow-up poll as well. A standalone
     * poll has no members: only its organizer and, on a follow-up poll,
     * the source event's organizer belong to it this way. A member who
     * withdrew from the poll drops out of it (F-08).
     */
    public function includesMember(User $user): bool
    {
        if ($this->hasWithdrawn($user)) {
            return false;
        }

        if ($this->group_id === null) {
            return in_array($user->getKey(), [$this->organizer_id, $this->event?->organizer_id], true);
        }

        return $this->group->hasMember($user);
    }

    /**
     * Limit the query to polls the user may see, mirroring isOpenTo() (F-06, F-12, F-26, F-27).
     *
     * Group members see every poll of their groups, follow-up polls
     * included. A standalone poll shows to its organizer and, as a
     * follow-up poll, to the source event's organizer (F-29). Polls the
     * user withdrew from are left out (F-08).
     *
     * @param  Builder<Poll>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->notWithdrawnBy($user)->where(fn (Builder $query) => $query
            ->whereHas('group.members', fn (Builder $member) => $member->whereKey($user->getKey()))
            ->orWhere(fn (Builder $query) => $query->standaloneOrganizedBy($user))
            ->orWhere(fn (Builder $query) => $query->reachableThroughGrants($user)));
    }

    /**
     * Limit the query to polls the user reaches through a grant, mirroring isOpenTo() (F-26, F-27).
     *
     * A grant on the poll opens it, and a follow-up poll opens wherever a
     * grant reaches its source event. Polls the user withdrew from are left
     * out (F-08).
     *
     * @param  Builder<Poll>  $query
     */
    #[Scope]
    protected function reachableThroughGrants(Builder $query, User $user): void
    {
        $query->notWithdrawnBy($user)->where(fn (Builder $query) => $query
            ->whereIn('polls.id', AccessGrant::idsFor($user, 'poll'))
            ->orWhereHas('event', fn (Builder $event) => $event->reachableThroughGrants($user)));
    }

    /**
     * Limit the query to standalone polls the user organizes, directly or through the source event (F-29).
     *
     * @param  Builder<Poll>  $query
     */
    #[Scope]
    protected function standaloneOrganizedBy(Builder $query, User $user): void
    {
        $query->whereNull('polls.group_id')->where(fn (Builder $query) => $query
            ->where('polls.organizer_id', $user->getKey())
            ->orWhereHas('event', fn (Builder $event) => $event->where('organizer_id', $user->getKey())));
    }

    /**
     * Limit the query to polls the user has not withdrawn from (F-08).
     *
     * @param  Builder<Poll>  $query
     */
    #[Scope]
    protected function notWithdrawnBy(Builder $query, User $user): void
    {
        $query->whereDoesntHave('withdrawals', fn (Builder $withdrawal) => $withdrawal->where('user_id', $user->getKey()));
    }

    /**
     * The people who currently belong to the poll's audience: group members, or the organizer's circle of a standalone poll, and guests with a grant (F-06, F-12, F-26, F-27, F-29).
     *
     * Works on the loaded members and withdrawals, so it costs no query
     * per member; includesMember() is the single-user counterpart. Members
     * who withdrew are left out (F-08).
     *
     * @return Collection<int, User>
     */
    public function audience(): Collection
    {
        $this->loadMissing('withdrawals');

        return $this->insiders()
            ->reject(fn (User $member) => $this->hasWithdrawn($member))
            ->toBase()
            ->concat($this->guests())
            ->values();
    }

    /**
     * Everyone with a row in the grid, in the shared order (F-06).
     *
     * That is the audience plus former members whose responses stay (F-04).
     * People without a saved position follow the placed ones by name.
     *
     * @return EloquentCollection<int, User>
     */
    public function rowPeople(): EloquentCollection
    {
        $this->loadMissing('options.responses.user', 'rows');
        $audience = $this->audience();
        $formerResponders = $this->options
            ->flatMap(fn (PollOption $option) => $option->responses)
            ->filter(fn (PollResponse $response) => $this->countsResponseFrom($response->user_id))
            ->reject(fn (PollResponse $response) => $audience->contains('id', $response->user_id))
            ->map(fn (PollResponse $response) => $response->user)
            ->filter()
            ->unique('id');
        $positions = $this->rows->pluck('position', 'user_id');

        return new EloquentCollection($audience->concat($formerResponders)
            // Transliterated and lowercased, so "anna" and "Ärger" sort where a reader looks for them
            ->sortBy(fn (User $person) => [
                $positions->get($person->getKey()) ?? PHP_INT_MAX,
                Str::lower(Str::ascii((string) $person->name)),
                $person->getKey(),
            ])
            ->values()
            ->all());
    }

    /**
     * Whether a person's responses count in totals, best option and fixing (F-12).
     *
     * On a plain poll every response counts, including those of former
     * members (F-04). On a follow-up poll only the current audience counts,
     * so the answers of someone who left the group drop out of the result
     * without being deleted.
     */
    public function countsResponseFrom(int $userId): bool
    {
        if ($this->event_id === null) {
            return true;
        }

        return $this->audience()->contains(fn (User $member) => $member->getKey() === $userId);
    }

    /**
     * Whether the poll may close without a new selection (F-08).
     *
     * An attendance poll closes without a selection. A date finder poll
     * closes by fixing dates, unless it already has a fixed option, as
     * after reopening a fixed poll.
     */
    public function canCloseWithoutFixing(): bool
    {
        if (! $this->isDateFinder()) {
            return true;
        }

        return $this->fixedEvents()->exists();
    }

    /**
     * The options that carry "Best option" (F-06).
     *
     * Fixed options are left out, they are decided already. Most yes answers win; on a tie in yes answers only the options with the
     * fewest no answers keep the label, and options still tied all carry it.
     * Attendance polls and polls without any yes answer have no best option.
     *
     * @return Collection<int, PollOption>
     */
    public function bestOptions(): Collection
    {
        $mostYes = $this->optionsWithMostYes();

        if ($mostYes->isEmpty()) {
            return new Collection;
        }

        $fewestNo = $mostYes->min(fn (PollOption $option) => $option->countOf(PollResponseStatus::No));

        return $mostYes->filter(fn (PollOption $option) => $option->countOf(PollResponseStatus::No) === $fewestNo)->values();
    }

    /**
     * Whether no answers decided between options tied on yes, so the grid shows no-counts (F-06).
     */
    public function bestIsDecidedByNoAnswers(): bool
    {
        return $this->bestOptions()->count() < $this->optionsWithMostYes()->count();
    }

    /**
     * The unfixed options tied on the highest yes count, empty when nobody answered yes there or the poll is an attendance poll.
     *
     * @return Collection<int, PollOption>
     */
    private function optionsWithMostYes(): Collection
    {
        if (! $this->isDateFinder()) {
            return new Collection;
        }

        $this->loadMissing('options.responses', 'options.event');
        $this->options->each(fn (PollOption $option) => $option->setRelation('poll', $this));

        $candidates = $this->options->reject(fn (PollOption $option) => $option->isFixed());
        $highestYesCount = $candidates->max(fn (PollOption $option) => $option->countOf(PollResponseStatus::Yes));

        if (! $highestYesCount) {
            return new Collection;
        }

        return $candidates
            ->filter(fn (PollOption $option) => $option->countOf(PollResponseStatus::Yes) === $highestYesCount)
            ->values()
            ->toBase();
    }
}
