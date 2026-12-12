<?php

use App\Enums\GroupRole;
use App\Enums\ParticipationStatus;
use App\Enums\PollResponseStatus;
use App\Models\Event;
use App\Models\Group;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Collect the slugs of the polls the page shows for the user with the given filters.
 *
 * @return array<int, string>
 */
function pollsIndexSlugs(User $user, array $query = []): array
{
    $polls = test()->actingAs($user)->get(route('polls.index', $query))->assertOk()->inertiaProps('polls');

    return collect($polls)->pluck('slug')->all();
}

it('F-31: a guest is sent to the login', function () {
    $this->get(route('polls.index'))->assertRedirect(route('login'));
});

it('F-31: a person without polls gets the empty list', function () {
    $this->actingAs(User::factory()->create())->get(route('polls.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Polls/Index')
        ->has('polls', 0)
        ->where('filters', ['unanswered' => false, 'mine' => false, 'all' => false]));
});

it('F-31: the page shows the polls the person may open', function () {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 2);

    expect(pollsIndexSlugs($member))->toBe([$poll->slug]);
});

it('F-31: polls the person may not open never appear', function (Closure $setup) {
    [$group, $owner, $member] = dashboardGroup();
    $setup($member, $group, $owner);

    expect(pollsIndexSlugs($member, ['all' => 1]))->toBe([]);
})->with([
    'foreign group' => [function () {
        [$group, $owner] = dashboardGroup();
        dashboardPoll($group, $owner, 2);
    }],
    'withdrawn' => [function (User $member, Group $group, User $owner) {
        dashboardPoll($group, $owner, 2)->withdrawals()->create(['user_id' => $member->id]);
    }],
    'follow-up poll of a foreign group' => [function () {
        [$group, $owner] = dashboardGroup();
        dashboardPoll($group, $owner, 2, attributes: ['event_id' => dashboardEvent($group, $owner)->id]);
    }],
]);

it('F-31: a follow-up poll appears for a member of its group, whatever their participation in the event', function (?ParticipationStatus $status) {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 2, attributes: ['event_id' => dashboardEvent($group, $owner, $member, $status)->id]);

    expect(pollsIndexSlugs($member))->toBe([$poll->slug]);
})->with([
    'accepted' => [ParticipationStatus::Accepted],
    'pending' => [ParticipationStatus::Pending],
    'declined' => [ParticipationStatus::Declined],
    'without participation' => [null],
]);

it('F-31: open shows open polls, all adds closed ones', function (array $attributes, bool $open) {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 2, attributes: $attributes);

    expect(pollsIndexSlugs($member))->toBe($open ? [$poll->slug] : [])
        ->and(pollsIndexSlugs($member, ['all' => 1]))->toBe([$poll->slug]);
})->with([
    'open' => [[], true],
    'closed' => [['closed_at' => now()->subDay()], false],
]);

it('F-31: unanswered keeps polls with no or partial answers', function (int $answered, bool $kept) {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 2, $member, $answered);

    expect(pollsIndexSlugs($member, ['unanswered' => 1]))->toBe($kept ? [$poll->slug] : []);
})->with([
    'none' => [0, true],
    'partial' => [1, true],
    'complete' => [2, false],
]);

it('F-09: unanswered ignores fixed options of an open poll', function () {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 2, $member, 0);
    $options = $poll->options()->orderBy('id')->get();
    Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'origin_poll_option_id' => $options[0]->id]);
    $options[1]->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);

    expect(pollsIndexSlugs($member, ['unanswered' => 1]))->toBe([]);
});

it('F-31: mine keeps polls the person organizes', function (bool $ownPoll) {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $ownPoll ? $member : $owner, 2);

    expect(pollsIndexSlugs($member))->toBe([$poll->slug])
        ->and(pollsIndexSlugs($member, ['mine' => 1]))->toBe($ownPoll ? [$poll->slug] : []);
})->with([
    'organized by the person' => [true],
    'organized by someone else' => [false],
]);

it('F-31: filters combine with AND', function () {
    [$group, $owner, $member] = dashboardGroup();
    $closed = ['closed_at' => now()->subDay()];
    $match = dashboardPoll($group, $member, 2, $member, 1, $closed);
    dashboardPoll($group, $owner, 2, $member, 0, $closed);
    dashboardPoll($group, $member, 2, $member, 2, $closed);
    dashboardPoll($group, $member, 2, $member, 0);

    expect(pollsIndexSlugs($member, ['mine' => 1, 'unanswered' => 1, 'all' => 1]))->toContain($match->slug)->toHaveCount(2)
        ->and(pollsIndexSlugs($member, ['mine' => 1, 'unanswered' => 1]))->toHaveCount(1)->not->toContain($match->slug);
});

it('F-31: an invalid filter value is rejected', function (array $query, string $key) {
    $this->actingAs(User::factory()->create())
        ->from(route('dashboard'))
        ->get(route('polls.index', $query))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors($key);
})->with([
    'word for a boolean' => [['mine' => 'banana'], 'mine'],
    'array for a boolean' => [['all' => [1]], 'all'],
    'word for unanswered' => [['unanswered' => 'x'], 'unanswered'],
]);

it('F-31: the page returns the applied filters', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('polls.index', ['unanswered' => 1, 'all' => 1]))
        ->assertInertia(fn (Assert $page) => $page->where('filters', ['unanswered' => true, 'mine' => false, 'all' => true]));
});

it('F-31: a poll row says whether its answer deadline has passed', function (?string $deadline, ?string $expected, bool $passed) {
    $this->travelTo('2026-12-10 12:00:00');
    [$group, $owner, $member] = dashboardGroup();
    dashboardPoll($group, $owner, 2, attributes: ['answer_deadline' => $deadline]);

    $this->actingAs($member)->get(route('polls.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('polls.0.answer_deadline', $expected)
        ->where('polls.0.deadline_passed', $passed));
})->with([
    'no deadline' => [null, null, false],
    'future deadline' => ['2026-12-20 17:00:00', '2026-12-20T17:00:00Z', false],
    'past deadline' => ['2026-12-01 17:00:00', '2026-12-01T17:00:00Z', true],
]);

it('F-31: a poll row carries type, fixed flag, own progress and source event', function (Closure $setup, array $expected) {
    [$group, $owner, $member] = dashboardGroup();
    $source = dashboardEvent($group, $owner);
    $setup($group, $owner, $member, $source);
    $expected['source_event'] = $expected['source_event'] ? ['slug' => $source->slug, 'title' => $source->title] : null;

    $row = $this->actingAs($member)->get(route('polls.index'))->assertOk()->inertiaProps('polls.0');

    expect(collect($row)->only(array_keys($expected))->all())->toEqual($expected);
})->with([
    'follow-up date finder with a fixed option' => [
        function ($group, User $owner, User $member, $source) {
            $poll = dashboardPoll($group, $owner, 3, $member, 0, ['event_id' => $source->id, 'type' => 'date_finder']);
            [$fixed, $open] = $poll->options()->get()->all();
            answerOption($open, [$member], PollResponseStatus::Yes);
            dashboardEvent($group, $owner, attributes: ['origin_poll_option_id' => $fixed->id, 'parent_event_id' => $source->id]);
        },
        ['type' => 'date_finder', 'is_fixed' => true, 'is_closed' => false, 'answered' => 1, 'total' => 2, 'source_event' => true],
    ],
    'plain attendance poll without an answer' => [
        fn ($group, User $owner) => dashboardPoll($group, $owner, 2, attributes: ['type' => 'attendance']),
        ['type' => 'attendance', 'is_fixed' => false, 'is_closed' => false, 'answered' => 0, 'total' => 2, 'source_event' => false],
    ],
]);

it('F-06: the people count of a poll row counts each audience person once', function () {
    [$group, $owner, $answering] = dashboardGroup();
    [$former, $guest, $withdrawn] = User::factory()->count(3)->create()->all();
    $group->addMember($withdrawn, GroupRole::Member, now());
    $poll = dashboardPoll($group, $owner, 2);
    [$first, $second] = $poll->options()->get()->all();
    grantOn($poll, $guest);
    answerOption($first, [$answering, $former, $guest, $withdrawn], PollResponseStatus::Yes);
    answerOption($second, [$answering], PollResponseStatus::No);
    $poll->withdrawals()->create(['user_id' => $withdrawn->id]);

    $this->actingAs($owner)->get(route('polls.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('polls.0.answered_count', 2)
        ->where('polls.0.audience_count', 3));
});

it('F-22: a follow-up poll row on the dashboard and on "All polls" names its event', function (string $route) {
    [, $owner, $event, $accepted] = followUpGroup();
    [$followUp] = followUpPoll($event, $owner);
    $topLevel = dashboardPoll($event->group, $owner, 1);

    $rows = collect($this->actingAs($accepted)->get(route($route))->assertOk()->inertiaProps('polls'))->keyBy('slug');

    expect($rows[$followUp->slug]['source_event'])->toBe(['slug' => $event->slug, 'title' => $event->title])
        ->and($rows[$topLevel->slug]['source_event'])->toBeNull();
})->with([
    'dashboard' => ['dashboard'],
    'all polls' => ['polls.index'],
]);

it('F-09: a poll whose dates are all fixed asks nobody for an answer', function () {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 1);
    dashboardEvent($group, $owner, attributes: ['origin_poll_option_id' => $poll->options()->sole()->id]);

    expect(pollsIndexSlugs($member))->toBe([$poll->slug])
        ->and(pollsIndexSlugs($member, ['unanswered' => 1]))->toBe([]);

    $this->actingAs($member)->get(route('polls.index'))->assertInertia(fn (Assert $page) => $page
        ->where('polls.0.total', 0)
        ->where('polls.0.status', null));
    $this->actingAs($member)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('waiting', 0)
        ->where('polls.0.status', null));
});
