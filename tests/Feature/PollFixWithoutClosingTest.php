<?php

use App\Actions\Polls\FixPollOptions;
use App\Actions\Polls\SaveAnswer;
use App\Actions\Polls\SaveNote;
use App\Enums\PollResponseStatus;
use App\Events\DashboardChanged;
use App\Events\PollResponseUpdated;
use App\Models\Event;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollOptionNote;
use App\Models\PollResponse;
use App\Models\User;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create an open date finder with the given number of options.
 *
 * @return array{0: Poll, 1: User, 2: array<int, User>, 3: array<int, PollOption>}
 */
function fixOpenPoll(int $options = 3, int $members = 1, array $attributes = []): array
{
    [, $owner, $people, $poll] = pollGroup($members, $attributes);
    $created = [];

    foreach (range(1, $options) as $index) {
        $created[] = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-'.sprintf('%02d', $index)]);
    }

    return [$poll, $owner, $people, $created];
}

/**
 * Fix the options through the route, with the close flag when given.
 *
 * @param  array<int, PollOption>  $options
 */
function fixOpenOptions(Poll $poll, User $actor, array $options, ?bool $close = null): TestResponse
{
    $payload = ['options' => collect($options)->pluck('slug')->all()];

    if ($close !== null) {
        $payload['close'] = $close;
    }

    return test()->actingAs($actor)->post(route('polls.fix', $poll), $payload);
}

it('F-09: the action refuses an option that is fixed under the lock and creates no event at all', function () {
    [$poll, , , [$a, $b]] = fixOpenPoll(2);
    $stale = collect([PollOption::query()->find($a->id), PollOption::query()->find($b->id)]);
    app(FixPollOptions::class)->handle($poll, collect([$a]), close: false);

    expect(fn () => app(FixPollOptions::class)->handle($poll, $stale, close: false))->toThrow(ValidationException::class);

    expect(Event::query()->count())->toBe(1)
        ->and($b->fresh()->isFixed())->toBeFalse()
        ->and($poll->fresh()->isClosed())->toBeFalse();
});

it('F-09: the answer and note actions refuse a fixed option under the lock', function (string $action, string $field) {
    [$poll, , [$member], [$option]] = fixOpenPoll(1);
    app(FixPollOptions::class)->handle($poll, collect([$option]), close: false);

    $call = fn () => match ($action) {
        'answer' => app(SaveAnswer::class)->handle($option, $member, PollResponseStatus::Yes, null, replaceNote: true),
        'note' => app(SaveNote::class)->handle($option, $member, 'text'),
    };

    try {
        $call();
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }

    expect(PollResponse::query()->count())->toBe(0)
        ->and(PollOptionNote::query()->count())->toBe(0);
})->with([
    'answer' => ['answer', 'status'],
    'note' => ['note', 'note'],
]);

it('F-09: close=false creates the events and keeps the poll open', function () {
    [$poll, $owner, , [$a]] = fixOpenPoll();

    fixOpenOptions($poll, $owner, [$a], close: false)
        ->assertRedirect(route('polls.show', $poll))
        ->assertSessionHas('success', 'Date fixed, poll stays open');

    expect(Event::query()->where('origin_poll_option_id', $a->id)->count())->toBe(1)
        ->and($poll->fresh()->closed_at)->toBeNull();

    $this->actingAs($owner)->get(route('polls.show', $poll))->assertInertia(fn (Assert $page) => $page
        ->where('page.poll.is_closed', false)
        ->where('page.poll.options.0.is_fixed', true)
        ->where('page.permissions.can_fix', true));
});

it('F-09: close=true closes the poll and flashes the closed text', function () {
    [$poll, $owner, , [$a]] = fixOpenPoll();

    fixOpenOptions($poll, $owner, [$a], close: true)->assertSessionHas('success', 'Date fixed');

    expect(Event::query()->count())->toBe(1)
        ->and($poll->fresh()->isClosed())->toBeTrue();
});

it('F-09: an invalid close value is refused and creates nothing', function (mixed $value) {
    [$poll, $owner, , [$a]] = fixOpenPoll();

    $this->actingAs($owner)->post(route('polls.fix', $poll), ['options' => [$a->slug], 'close' => $value])->assertSessionHasErrors('close');

    expect(Event::query()->count())->toBe(0)
        ->and($poll->fresh()->isClosed())->toBeFalse();
})->with(['text' => 'maybe', 'array' => [['x']]]);

it('F-09: fixing on an auto-closed poll never reopens it or rewrites closed_at', function (bool $close) {
    [$poll, $owner, , [$a]] = fixOpenPoll(1, 0, ['answer_deadline' => now()->subMinute(), 'auto_close' => true]);

    $this->artisan('polls:close-at-deadline')->assertSuccessful();
    $closedAt = $poll->fresh()->closed_at;
    $this->travel(2)->hours();

    fixOpenOptions($poll, $owner, [$a], close: $close)->assertSessionHasNoErrors()->assertSessionHas('success', 'Date fixed');

    expect($a->fresh()->isFixed())->toBeTrue()
        ->and($poll->fresh()->isClosed())->toBeTrue()
        ->and($poll->fresh()->closed_at->equalTo($closedAt))->toBeTrue()
        ->and($poll->fresh()->wasClosedAutomatically())->toBeTrue();
})->with(['close false' => false, 'close true' => true]);

it('F-09: a second fix of other options on an open poll creates only the new events', function () {
    [$poll, $owner, , [$a, $b, $c]] = fixOpenPoll();

    fixOpenOptions($poll, $owner, [$a], close: false);
    $firstId = $a->event()->value('id');
    fixOpenOptions($poll, $owner, [$b], close: false)->assertSessionHasNoErrors();

    expect(Event::query()->count())->toBe(2)
        ->and($a->event()->value('id'))->toBe($firstId)
        ->and($poll->fresh()->isClosed())->toBeFalse();

    fixOpenOptions($poll, $owner, [$c], close: true)->assertSessionHasNoErrors();

    expect(Event::query()->count())->toBe(3)
        ->and($poll->fresh()->isClosed())->toBeTrue()
        ->and(Event::query()->distinct('origin_poll_option_id')->count('origin_poll_option_id'))->toBe(3);
});

it('F-09: fixing an already fixed option on an open poll is refused and creates nothing', function (bool $withOther) {
    Mail::fake();
    [$poll, $owner, , [$a, $b]] = fixOpenPoll();
    fixOpenOptions($poll, $owner, [$a], close: false);
    Mail::fake();

    fixOpenOptions($poll, $owner, $withOther ? [$a, $b] : [$a], close: false)
        ->assertSessionHasErrors(['options' => 'An option is already fixed.']);

    expect(Event::query()->count())->toBe(1)
        ->and($poll->fresh()->isClosed())->toBeFalse();
    Mail::assertNothingQueued();
})->with(['alone' => false, 'with an unfixed option' => true]);

it('F-08: auto-close after a partial fix still allows fixing the rest', function () {
    [$poll, $owner, , [$a, $b]] = fixOpenPoll(2, 1, ['answer_deadline' => now()->addHour(), 'auto_close' => true]);
    fixOpenOptions($poll, $owner, [$a], close: false);
    $this->travel(2)->hours();

    $this->artisan('polls:close-at-deadline')->assertSuccessful();

    expect($poll->fresh()->isClosed())->toBeTrue();
    $this->actingAs($owner)->get(route('polls.show', $poll))->assertInertia(fn (Assert $page) => $page->where('page.permissions.can_fix', true));

    fixOpenOptions($poll, $owner, [$b])->assertSessionHasNoErrors();

    expect($b->fresh()->isFixed())->toBeTrue()
        ->and($poll->fresh()->isClosed())->toBeTrue();
});

it('F-08: a poll closed by hand after a partial fix refuses fixing', function () {
    [$poll, $owner, , [$a, $b]] = fixOpenPoll();
    fixOpenOptions($poll, $owner, [$a], close: false);
    $this->actingAs($owner)->post(route('polls.close', $poll))->assertSessionHasNoErrors();

    $this->actingAs($owner)->get(route('polls.show', $poll))->assertInertia(fn (Assert $page) => $page->where('page.permissions.can_fix', false));
    fixOpenOptions($poll, $owner, [$b])->assertSessionHasErrors(['options' => 'This poll is closed.']);

    expect($b->fresh()->isFixed())->toBeFalse();
});

it('F-09: single answer, note and edit-all writes refuse a fixed option and accept an unfixed one', function (string $path) {
    EventFacade::fake([PollResponseUpdated::class, DashboardChanged::class]);
    [$poll, $owner, [$member], [$a, $b]] = fixOpenPoll(2);
    fixOpenOptions($poll, $owner, [$a], close: false);
    EventFacade::fake([PollResponseUpdated::class, DashboardChanged::class]);

    $send = fn (PollOption $option) => match ($path) {
        'store' => $this->actingAs($member)->post(route('polls.responses.store', [$poll, $option]), ['status' => 'yes']),
        'note' => $this->actingAs($member)->put(route('polls.responses.note', [$poll, $option]), ['note' => 'text']),
        'storeFor' => $this->actingAs($owner)->post(route('polls.responses.store-for', [$poll, $option, $member]), ['status' => 'yes']),
    };
    $field = $path === 'note' ? 'note' : 'status';

    $send($a)->assertSessionHasErrors([$field => 'This date is already fixed.']);

    expect(PollResponse::query()->where('poll_option_id', $a->id)->count())->toBe(0)
        ->and(PollOptionNote::query()->where('poll_option_id', $a->id)->count())->toBe(0);
    EventFacade::assertNotDispatched(PollResponseUpdated::class);
    EventFacade::assertNotDispatched(DashboardChanged::class);

    $send($b)->assertSessionHasNoErrors();

    expect(PollResponse::query()->where('poll_option_id', $b->id)->count() + PollOptionNote::query()->where('poll_option_id', $b->id)->count())->toBeGreaterThan(0);
})->with(['store', 'note', 'storeFor']);

it('F-09: fill open skips fixed options', function () {
    EventFacade::fake([PollResponseUpdated::class, DashboardChanged::class]);
    [$poll, $owner, [$member], [$a, $b, $c]] = fixOpenPoll();
    fixOpenOptions($poll, $owner, [$a], close: false);
    answerOption($b, [$member], PollResponseStatus::No);

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'yes'])
        ->assertSessionHas('success', 'Set one open option to Yes');

    expect($a->responses()->count())->toBe(0)
        ->and($b->responses()->first()->status)->toBe(PollResponseStatus::No)
        ->and($c->responses()->first()->status)->toBe(PollResponseStatus::Yes);
    EventFacade::assertDispatched(PollResponseUpdated::class, fn (PollResponseUpdated $event) => $event->optionId === $c->id);
    EventFacade::assertNotDispatched(PollResponseUpdated::class, fn (PollResponseUpdated $event) => $event->optionId === $a->id);
});

it('F-09: the maybe note rule of fill open ignores fixed options', function () {
    [$poll, $owner, [$member], [$a, $b]] = fixOpenPoll(2);
    fixOpenOptions($poll, $owner, [$a], close: false);
    $b->notes()->create(['user_id' => $member->id, 'note' => 'maybe later']);

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'maybe'])->assertSessionHasNoErrors();

    expect($b->responses()->first()->status)->toBe(PollResponseStatus::Maybe)
        ->and($a->responses()->count())->toBe(0)
        ->and($a->notes()->count())->toBe(0);
});

it('F-09: fill open with only fixed options left open gives a message of its own', function () {
    [$poll, $owner, [$member], [$a, $b]] = fixOpenPoll(2);
    fixOpenOptions($poll, $owner, [$a], close: false);
    answerOption($b, [$member], PollResponseStatus::Yes);

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'yes'])
        ->assertSessionHas('error', __('ui.poll.answer.onlyFixedOpen'));

    expect(__('ui.poll.answer.onlyFixedOpen'))->not->toBe(__('ui.poll.answer.noneOpen'))
        ->and($a->responses()->count())->toBe(0);
});

it('F-09: the best option ignores fixed options', function (array $yes, array $fixed, array $expected) {
    [$poll, $owner, $members, $options] = fixOpenPoll(3, 3);

    foreach ($yes as $index => $count) {
        answerOption($options[$index], array_slice($members, 0, $count), PollResponseStatus::Yes);
    }

    foreach ($fixed as $index) {
        Event::factory()->create(['group_id' => $poll->group_id, 'organizer_id' => $owner->id, 'origin_poll_option_id' => $options[$index]->id]);
    }

    $slugs = array_map(fn (int $index) => $options[$index]->slug, $expected);

    expect($poll->fresh()->bestOptions()->pluck('slug')->all())->toBe($slugs);
    $this->actingAs($owner)->get(route('polls.show', $poll))->assertInertia(fn (Assert $page) => $page
        ->where('page.best_option_slugs', $slugs));
})->with([
    'fixed has most yes' => [[3, 2, 1], [0], [1]],
    'only the fixed one has yes' => [[3, 0, 0], [0], []],
    'every option fixed' => [[2, 0, 0], [0, 1, 2], []],
]);

it('F-09: the decided-by-no-answers flag ignores fixed options', function (array $counts, bool $expectedFlag, int $bestIndex) {
    [$poll, $owner, $members, $options] = fixOpenPoll(3, 3);

    foreach ($counts as $index => [$yes, $no]) {
        answerOption($options[$index], array_slice($members, 0, $yes), PollResponseStatus::Yes);
        answerOption($options[$index], array_slice($members, $yes, $no), PollResponseStatus::No);
    }

    Event::factory()->create(['group_id' => $poll->group_id, 'organizer_id' => $owner->id, 'origin_poll_option_id' => $options[0]->id]);

    expect($poll->fresh()->bestOptions()->pluck('slug')->all())->toBe([$options[$bestIndex]->slug]);
    $this->actingAs($owner)->get(route('polls.show', $poll))->assertInertia(fn (Assert $page) => $page
        ->where('page.show_no_counts', $expectedFlag));
})->with([
    'tie with fixed option broken by no' => [[[3, 0], [2, 1], [2, 0]], true, 2],
    'fixed option would have flipped the flag' => [[[2, 0], [2, 1], [1, 0]], false, 1],
]);

it('F-09: a closed poll with a fixed option still counts all options', function () {
    [$group, $owner, $member] = dashboardGroup();
    $poll = dashboardPoll($group, $owner, 3, $member, 2);
    $fixed = $poll->options()->orderByDesc('id')->first();
    fixOpenOptions($poll, $owner, [$fixed]);

    expect($poll->fresh()->isClosed())->toBeTrue();
    $this->actingAs($member)->get(route('polls.index', ['all' => 1]))->assertInertia(fn (Assert $page) => $page
        ->where('polls.0.total', 3)
        ->where('polls.0.status', 'partial'));
});

it('F-08: a deliberately closed poll cannot be fixed again once its deadline passes', function (string $how) {
    [$poll, $owner, , [$a, $b]] = fixOpenPoll(2, 1, ['answer_deadline' => now()->addHour(), 'auto_close' => true]);

    if ($how === 'fixing') {
        fixOpenOptions($poll, $owner, [$a], close: true);
    } else {
        fixOpenOptions($poll, $owner, [$a], close: false);
        $this->actingAs($owner)->post(route('polls.close', $poll))->assertSessionHasNoErrors();
    }

    $this->travel(2)->hours();
    $this->artisan('polls:close-at-deadline')->assertSuccessful();

    expect($poll->fresh()->wasClosedAutomatically())->toBeFalse();
    fixOpenOptions($poll, $owner, [$b])->assertSessionHasErrors(['options' => 'This poll is closed.']);

    expect($b->fresh()->isFixed())->toBeFalse();
})->with(['closed by fixing' => 'fixing', 'closed by hand after a partial fix' => 'hand']);
