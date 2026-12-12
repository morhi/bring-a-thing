<?php

namespace App\Data;

use App\Enums\DashboardPollStatus;
use App\Models\Poll;
use App\Models\User;
use Spatie\LaravelData\Data;

class PollsIndexData extends Data
{
    /**
     * @param  array<int, DashboardPollData>  $polls
     */
    public function __construct(
        public array $polls,
        public PollsFiltersData $filters,
    ) {}

    /**
     * Build the page "All polls" with the polls the person may open, narrowed by the filters (F-31).
     *
     * Visibility follows the dashboard (F-22): withdrawn polls are left out,
     * follow-up polls show only to those who see them (F-12). "Unanswered" keeps polls the person answered not at
     * all or only in part. Without "all", closed polls are left out; open
     * polls come first.
     */
    public static function forUser(User $user, PollsFiltersData $filters): self
    {
        $polls = Poll::query()
            ->visibleTo($user)
            ->when($filters->mine, fn ($query) => $query->where('organizer_id', $user->getKey()))
            ->when(! $filters->all, fn ($query) => $query->whereNull('closed_at'))
            ->orderByRaw('closed_at is not null')
            ->orderBy('id')
            ->get();
        $rows = collect(DashboardPollData::rowsFor($polls, $user))
            ->when($filters->unanswered, fn ($rows) => $rows->filter(fn (DashboardPollData $poll) => in_array($poll->status, [DashboardPollStatus::Unanswered, DashboardPollStatus::Partial], true)));

        return new self(
            polls: $rows->values()->all(),
            filters: $filters,
        );
    }
}
