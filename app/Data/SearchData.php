<?php

namespace App\Data;

use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\User;
use App\Support\WallClock;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class SearchData extends Data
{
    /**
     * The month abbreviations of "de-CH" and "en-GB".
     */
    private const SHORT_MONTHS = [
        'de' => ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'],
        'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sept', 'Oct', 'Nov', 'Dec'],
    ];

    /**
     * How many records each type returns; the palette is a jump list, not a result page.
     */
    public const int LIMIT = 5;

    /**
     * Shorter queries return nothing, since one letter matches almost every record.
     */
    public const int MIN_LENGTH = 2;

    /**
     * @param  array<int, SearchSectionData>  $sections
     */
    public function __construct(
        public string $query,
        public array $sections,
    ) {}

    /**
     * Search the records the person may see by title (F-25).
     *
     * Every type follows the same visibility as its page: groups by
     * membership or a grant inside them, polls through Poll::visibleTo(), events by group
     * membership and lists through the roster policy. Polls, events and
     * their lists reached through a grant (F-26, F-27) count as well, and
     * so do the person's own standalone polls and events (F-29).
     * Types without a match are left out.
     */
    public static function forUser(User $user, string $query): self
    {
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return new self($query, []);
        }

        $locale = app()->getLocale();
        $groupIds = $user->groups()->pluck('groups.id')->all();

        $sections = [
            self::section('groups', self::groups($user, $query)->map(fn (Group $group) => new SearchResultData(
                id: 'group:'.$group->slug,
                title: $group->name,
                context: null,
                url: route('groups.show', $group),
            ))),
            self::section('polls', self::polls($user, $query)->map(fn (Poll $poll) => new SearchResultData(
                id: 'poll:'.$poll->slug,
                title: $poll->title,
                context: $poll->group->name ?? __('ui.newList.standalone'),
                url: route('polls.show', $poll),
                poll_type: $poll->type,
            ))),
            self::section('events', self::events($user, $groupIds, $query)->map(fn (Event $event) => new SearchResultData(
                id: 'event:'.$event->slug,
                title: $event->title,
                context: self::formatDate($event->localDate(WallClock::zoneOf($user)), $locale).' · '.($event->group->name ?? __('ui.newList.standalone')),
                url: route('events.show', $event),
            ))),
            self::section('lists', self::rosters($user, $groupIds, $query)->map(fn (Roster $roster) => new SearchResultData(
                id: 'list:'.$roster->slug,
                title: $roster->title,
                context: self::rosterContext($roster),
                url: route('rosters.show', $roster),
            ))),
        ];

        return new self($query, array_values(array_filter($sections)));
    }

    /**
     * Wrap the results of one type with its heading, or null without results.
     *
     * @param  Collection<int, SearchResultData>  $results
     */
    private static function section(string $type, Collection $results): ?SearchSectionData
    {
        if ($results->isEmpty()) {
            return null;
        }

        return new SearchSectionData($type, __('ui.search.type.'.$type), $results->values()->all());
    }

    /**
     * The person's member and guest groups whose name matches (F-26, F-27).
     *
     * @return Collection<int, Group>
     */
    private static function groups(User $user, string $query): Collection
    {
        return Group::query()
            ->where(fn (Builder $scope) => $scope
                ->whereHas('members', fn (Builder $member) => $member->whereKey($user->getKey()))
                ->orWhere(fn (Builder $guest) => $guest->reachableThroughGrants($user)))
            ->where(self::matches('groups.name', $query))
            ->orderBy('groups.name')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * The polls the person may see whose title matches, newest first (F-06, F-12).
     *
     * @return Collection<int, Poll>
     */
    private static function polls(User $user, string $query): Collection
    {
        return Poll::query()
            ->visibleTo($user)
            ->where(self::matches('polls.title', $query))
            ->with('group')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * The events of the person's groups, their own standalone events or those reached through a grant whose title matches, latest date first (F-10, F-26, F-27, F-29).
     *
     * @param  array<int, int>  $groupIds
     * @return Collection<int, Event>
     */
    private static function events(User $user, array $groupIds, string $query): Collection
    {
        return Event::query()
            ->where(fn (Builder $scope) => $scope
                ->whereIn('group_id', $groupIds)
                ->orWhere(fn (Builder $standalone) => $standalone->standaloneOrganizedBy($user))
                ->orWhere(fn (Builder $grants) => $grants->reachableThroughGrants($user)))
            ->where(self::matches('events.title', $query))
            ->with('group')
            ->chronological('desc')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * The lists the person may see whose title matches, newest first (F-13).
     *
     * The query only narrows the candidates to lists the person could reach;
     * the roster policy decides, so event lists stay hidden from members
     * without participation.
     *
     * @param  array<int, int>  $groupIds
     * @return Collection<int, Roster>
     */
    private static function rosters(User $user, array $groupIds, string $query): Collection
    {
        $candidates = Roster::query()
            ->where(self::matches('rosters.title', $query))
            ->where(fn (Builder $scope) => $scope
                ->where('owner_id', $user->getKey())
                ->orWhereIn('group_id', $groupIds)
                ->orWhereHas('event', fn (Builder $event) => $event->whereIn('group_id', $groupIds))
                ->orWhereHas('event', fn (Builder $event) => $event->reachableThroughGrants($user))
                ->orWhereHas('event', fn (Builder $event) => $event->standaloneOrganizedBy($user))
                ->orWhereHas('items.claims', fn (Builder $claim) => $claim->where('user_id', $user->getKey())))
            ->with(['group', 'event.group']);

        return $candidates
            ->lazyByIdDesc(20, 'rosters.id', 'id')
            ->filter(fn (Roster $roster) => $user->can('view', $roster))
            ->take(self::LIMIT)
            ->values()
            ->collect();
    }

    /**
     * Build a constraint for rows whose column contains the search text.
     *
     * LIKE wildcards in the text are escaped, so "50%" matches literally.
     * The column is always a literal from this class, never user input.
     *
     * @param  literal-string  $column
     */
    private static function matches(string $column, string $query): Closure
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($query));

        return fn (Builder $builder) => $builder->whereRaw(new Expression("lower({$column}) like ? escape '!'"), ['%'.$escaped.'%']);
    }

    /**
     * Name where the list lives: its event, its group or "Standalone list".
     */
    private static function rosterContext(Roster $roster): string
    {
        if ($roster->event_id !== null) {
            return $roster->event->title;
        }

        if ($roster->group_id !== null) {
            return $roster->group->name;
        }

        return __('ui.search.standalone');
    }

    /**
     * Format a date like the rows do, with weekday and year: "Thu, 15 Oct 2026" or "Do, 15. Okt. 2026".
     *
     * The rows use the browser's month abbreviations, which Carbon does not match.
     */
    private static function formatDate(CarbonInterface $date, string $locale): string
    {
        $date = $date->locale($locale);
        $month = self::SHORT_MONTHS[$locale === 'de' ? 'de' : 'en'][$date->month - 1];

        // German short weekdays carry a period, which the rows drop
        return $locale === 'de'
            ? rtrim($date->isoFormat('dd'), '.').', '.$date->day.'. '.$month.' '.$date->year
            : $date->isoFormat('ddd').', '.$date->day.' '.$month.' '.$date->year;
    }
}
