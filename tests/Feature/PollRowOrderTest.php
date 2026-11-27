<?php

use App\Enums\GroupRole;
use App\Enums\PollResponseStatus;
use App\Events\PollChanged;
use App\Models\Group;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollResponse;
use App\Models\PollRow;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

/**
 * The names in the shared row order as the viewer's poll page receives it.
 *
 * @return array<int, string>
 */
function sharedOrder(Poll $poll, User $viewer): array
{
    $page = test()->actingAs($viewer)->get(route('polls.show', $poll))->assertOk();

    return array_column($page->inertiaProps('page.respondents'), 'name');
}

/**
 * Send the request for one move: the person lands before or after the target.
 *
 * @param  array<int, User>  $shown  the rows that can move on the editor's page
 */
function moveRow(Poll $poll, User $actor, User $person, string $place, User $target, array $shown): TestResponse
{
    return test()->actingAs($actor)->put(route('polls.rows.reorder', $poll), [
        'person' => $person->id,
        'target' => $target->id,
        'place' => $place,
        'rows' => array_map(fn (User $row) => $row->id, $shown),
    ]);
}

/**
 * Move rows one by one until the given people stand in this order within the slots they hold.
 *
 * @param  array<int, User>  $people
 */
function reorderRows(Poll $poll, User $actor, array $people): TestResponse
{
    foreach (array_slice($people, 1) as $index => $person) {
        $response = moveRow($poll->fresh(), $actor, $person, 'after', $people[$index], $people);
    }

    return $response;
}

/**
 * Create a group poll with one option whose members carry the given names; the first is an admin.
 *
 * The owner is named "Zora Owner", so it sorts last.
 *
 * @param  array<int, string>  $names
 * @return array{0: Poll, 1: PollOption, 2: array<string, User>, 3: Group}
 */
function namedPoll(array $names, array $attributes = []): array
{
    [$group, $owner, , $poll] = pollGroup(0, $attributes);
    $owner->update(['name' => 'Zora Owner']);
    $people = [];

    foreach ($names as $index => $name) {
        $people[$name] = User::factory()->create(['name' => $name]);
        $group->addMember($people[$name], $index === 0 ? GroupRole::Admin : GroupRole::Member, now());
    }

    return [$poll, PollOption::factory()->create(['poll_id' => $poll->id]), $people, $group];
}

/**
 * The poll's answers as comparable rows.
 *
 * @return array<int, string>
 */
function answerSnapshot(): array
{
    return PollResponse::query()->orderBy('id')->get()
        ->map(fn (PollResponse $response) => $response->poll_option_id.':'.$response->user_id.':'.$response->status->value)
        ->all();
}

it('F-06: an admin moves one person above another and every member sees the same order', function (array $attributes) {
    [$poll, $option, $people, $group] = namedPoll(['Anna', 'Ben', 'Cara'], $attributes);
    ['Anna' => $anna, 'Ben' => $ben, 'Cara' => $cara] = $people;
    answerOption($option, array_values($people), PollResponseStatus::Yes);
    $otherPoll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $poll->organizer_id]);
    $answers = answerSnapshot();
    Event::fake([PollChanged::class]);

    reorderRows($poll, $anna, [$anna, $cara, $ben])
        ->assertRedirect()
        ->assertSessionHas('success', __('ui.poll.rows.reordered'));

    expect(sharedOrder($poll, $anna))->toBe(['Anna', 'Cara', 'Ben', 'Zora Owner'])
        ->and(sharedOrder($poll, $ben))->toBe(['Anna', 'Cara', 'Ben', 'Zora Owner'])
        ->and(sharedOrder($otherPoll, $ben))->toBe(['Anna', 'Ben', 'Cara', 'Zora Owner'])
        ->and(answerSnapshot())->toBe($answers);
    Event::assertDispatched(PollChanged::class, fn (PollChanged $event) => $event->pollId === $poll->id);
})->with([
    'date finder' => [[]],
    'attendance' => [['type' => 'attendance']],
]);

it('F-06: two moves made on the same old page both survive', function () {
    [$poll, , $people, $group] = namedPoll(['Anna', 'Ben', 'Cara', 'Dora', 'Emil']);
    ['Anna' => $anna, 'Cara' => $cara, 'Ben' => $ben, 'Dora' => $dora] = $people;
    $group->members()->detach($group->owner);
    // Both editors loaded the page showing Anna, Ben, Cara, Dora, Emil
    $shown = array_values($people);

    moveRow($poll, $anna, $dora, 'before', $ben, $shown)->assertSessionHasNoErrors();
    moveRow($poll->fresh(), $anna, $anna, 'after', $cara, array_reverse($shown))->assertSessionHasNoErrors();

    expect(sharedOrder($poll->fresh(), $anna))->toBe(['Dora', 'Ben', 'Cara', 'Anna', 'Emil']);
});

it('F-06: people without a saved position follow the placed ones, sorted by name', function () {
    [$poll, , $people, $group] = namedPoll(['Ben', 'Zoe', 'anna']);
    ['Ben' => $ben, 'Zoe' => $zoe, 'anna' => $anna] = $people;
    $owner = $group->owner;

    expect(sharedOrder($poll, $zoe))->toBe(['anna', 'Ben', 'Zoe', 'Zora Owner']);

    reorderRows($poll, $ben, [$owner, $zoe, $ben, $anna])->assertSessionHasNoErrors();

    foreach (['Bea', 'Abe'] as $name) {
        $group->addMember(User::factory()->create(['name' => $name]), GroupRole::Member, now());
    }

    expect(sharedOrder($poll->fresh(), $zoe))->toBe(['Zora Owner', 'Zoe', 'Ben', 'anna', 'Abe', 'Bea']);
});

it('F-06: reordering a subset keeps the slots of hidden rows and of the pinned own row', function (array $saved, array $moved, array $expected) {
    [$poll, $option, $people, $group] = namedPoll(['Ben', 'Anna', 'Cara', 'Dora', 'Emil']);
    $group->members()->detach($group->owner);
    $group->members()->detach($people['Emil']);
    answerOption($option, [$people['Anna'], $people['Ben'], $people['Dora'], $people['Emil']], PollResponseStatus::Yes);
    $pick = fn (array $names) => array_map(fn (string $name) => $people[$name], $names);

    if ($saved !== []) {
        reorderRows($poll, $people['Ben'], $pick($saved))->assertSessionHasNoErrors();
    }

    reorderRows($poll, $people['Ben'], $pick($moved))->assertSessionHasNoErrors();

    expect(sharedOrder($poll, $people['Ben']))->toBe($expected);
})->with([
    'no saved order' => [[], ['Emil', 'Anna', 'Dora'], ['Emil', 'Ben', 'Cara', 'Anna', 'Dora']],
    'saved order' => [['Emil', 'Anna', 'Dora'], ['Dora', 'Emil', 'Anna'], ['Dora', 'Ben', 'Cara', 'Emil', 'Anna']],
]);

it('F-06: the poll\'s editors may reorder, on open and closed polls', function (Closure $setup) {
    [$poll, $actor, $other] = $setup();
    PollOption::factory()->create(['poll_id' => $poll->id]);
    $before = sharedOrder($poll, $actor);
    $this->actingAs($actor)->get(route('polls.show', $poll))
        ->assertInertia(fn ($page) => $page->where('page.permissions.can_reorder', true));

    $first = User::query()->where('name', $before[0])->firstOrFail();
    $second = User::query()->where('name', $before[1])->firstOrFail();

    reorderRows($poll, $actor, [$second, $first])->assertSessionHas('success', __('ui.poll.rows.reordered'));

    expect(sharedOrder($poll->fresh(), $other))->toBe([$before[1], $before[0], ...array_slice($before, 2)]);
})->with([
    'group owner on a closed poll' => function () {
        [$poll, , $people, $group] = namedPoll(['Anna', 'Ben']);
        $poll->close();

        return [$poll, $group->owner, $people['Ben']];
    },
    'admin on an open poll' => function () {
        [$poll, , $people] = namedPoll(['Anna', 'Ben']);

        return [$poll, $people['Anna'], $people['Ben']];
    },
    'organizer who is a plain member' => function () {
        [$poll, , $people] = namedPoll(['Anna', 'Ben']);
        $poll->forceFill(['organizer_id' => $people['Ben']->id])->save();

        return [$poll, $people['Ben'], $people['Anna']];
    },
    'organizer of a standalone poll with a link guest' => function () {
        $organizer = User::factory()->create(['name' => 'Olga']);
        $guest = User::factory()->create(['name' => 'Gus']);
        $poll = Poll::factory()->create(['group_id' => null, 'organizer_id' => $organizer->id]);
        grantOn($poll, $guest);

        return [$poll, $organizer, $guest];
    },
]);

it('F-06: people who may not edit the poll get no reorder permission and are refused', function (Closure $setup, bool $canOpen) {
    [$poll, $actor, $witness, $rows] = $setup();
    $before = sharedOrder($poll, $witness);
    Event::fake([PollChanged::class]);

    if ($canOpen) {
        $this->actingAs($actor)->get(route('polls.show', $poll))
            ->assertInertia(fn ($page) => $page->where('page.permissions.can_reorder', false));
    }

    reorderRows($poll, $actor, array_reverse($rows))->assertForbidden();

    expect(sharedOrder($poll, $witness))->toBe($before);
    Event::assertNotDispatched(PollChanged::class);
})->with([
    'plain member' => [function () {
        [$poll, , $people] = namedPoll(['Anna', 'Ben']);

        return [$poll, $people['Ben'], $people['Anna'], array_values($people)];
    }, true],
    'plain member who marked themselves done' => [function () {
        [$poll, , $people] = namedPoll(['Anna', 'Ben']);
        PollRow::factory()->create(['poll_id' => $poll->id, 'user_id' => $people['Ben']->id, 'done_at' => now()]);

        return [$poll, $people['Ben'], $people['Anna'], array_values($people)];
    }, true],
    'link guest on a standalone poll' => [function () {
        $organizer = User::factory()->create(['name' => 'Olga']);
        $guest = User::factory()->create(['name' => 'Gus']);
        $poll = Poll::factory()->create(['group_id' => null, 'organizer_id' => $organizer->id]);
        grantOn($poll, $guest);

        return [$poll, $guest, $organizer, [$guest, $organizer]];
    }, true],
    'organizer who left the group' => [function () {
        [$poll, , $people, $group] = namedPoll(['Anna', 'Ben']);
        $poll->forceFill(['organizer_id' => $people['Ben']->id])->save();
        $group->members()->detach($people['Ben']);

        return [$poll, $people['Ben'], $people['Anna'], [$people['Anna'], $group->owner]];
    }, false],
    'outsider' => [function () {
        [$poll, , $people] = namedPoll(['Anna', 'Ben']);

        return [$poll, User::factory()->create(), $people['Anna'], array_values($people)];
    }, false],
]);

it('F-06: an invalid reorder request saves nothing', function (Closure $override, string $errorKey) {
    [$poll, , $people] = namedPoll(['Anna', 'Ben']);
    ['Anna' => $anna, 'Ben' => $ben] = $people;
    reorderRows($poll, $anna, [$ben, $anna])->assertSessionHasNoErrors();
    Event::fake([PollChanged::class]);

    $this->actingAs($anna)
        ->put(route('polls.rows.reorder', $poll), [
            ...['person' => $anna->id, 'target' => $ben->id, 'place' => 'before', 'rows' => [$anna->id, $ben->id]],
            ...$override($anna, $ben),
        ])
        ->assertSessionHasErrors([$errorKey => __('ui.poll.rows.stale')]);

    expect(sharedOrder($poll, $anna))->toBe(['Ben', 'Anna', 'Zora Owner']);
    Event::assertNotDispatched(PollChanged::class);
})->with([
    'no shown rows' => [fn () => ['rows' => []], 'rows'],
    'same row twice' => [fn (User $anna, User $ben) => ['rows' => [$anna->id, $anna->id, $ben->id]], 'rows.0'],
    'moved onto themselves' => [fn (User $anna) => ['target' => $anna->id], 'target'],
    'unknown place' => [fn () => ['place' => 'first'], 'place'],
    'moved person not among the shown rows' => [fn (User $anna, User $ben) => ['rows' => [$ben->id]], 'person'],
    'shown row without a row on this poll' => [fn (User $anna, User $ben) => ['rows' => [$anna->id, $ben->id, User::factory()->create()->id]], 'rows'],
    'target without a row on this poll' => [function (User $anna) {
        $stranger = User::factory()->create()->id;

        return ['target' => $stranger, 'rows' => [$anna->id, $stranger]];
    }, 'rows'],
]);

it('F-06: a done row stays done after reload at its shared position, and reopening restores it', function (array $attributes, bool $answersFirst) {
    [$poll, $first, $people, $group] = namedPoll(['Anna', 'Ben', 'Cara'], $attributes);
    ['Anna' => $anna, 'Ben' => $ben, 'Cara' => $cara] = $people;
    $second = PollOption::factory()->create(['poll_id' => $poll->id]);
    $otherPoll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $poll->organizer_id]);

    if ($answersFirst) {
        answerOption($first, [$ben], PollResponseStatus::Yes);
    }

    reorderRows($poll, $anna, [$cara, $ben, $anna])->assertSessionHasNoErrors();
    $order = ['Cara', 'Ben', 'Anna', 'Zora Owner'];
    $answers = answerSnapshot();
    $pageOf = fn (Poll $shown, User $viewer) => $this->actingAs($viewer)->get(route('polls.show', $shown))->assertOk()->inertiaProps('page');

    foreach (range(1, 2) as $attempt) {
        $this->actingAs($ben)->post(route('polls.done.store', $poll))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', __('ui.poll.done.marked'));
    }

    expect($pageOf($poll, $ben)['own_done'])->toBeTrue()
        ->and(sharedOrder($poll, $ben))->toBe($order)
        ->and(answerSnapshot())->toBe($answers)
        ->and($pageOf($otherPoll, $ben)['own_done'])->toBeFalse();

    $seenByAnna = $pageOf($poll, $anna);
    expect($seenByAnna['own_done'])->toBeFalse()
        ->and(collect($seenByAnna['respondents'])->firstWhere('user_id', $ben->id))->toHaveKeys(['user_id', 'name', 'answers', 'notes', 'is_complete', 'in_audience', 'role'])->toHaveCount(7);

    $this->actingAs($anna)->post(route('polls.options.store', $poll), ['date' => now()->addMonths(2)->toDateString()])
        ->assertSessionHasNoErrors();
    expect($pageOf($poll, $ben)['own_done'])->toBeTrue();

    $this->actingAs($anna)->post(route('polls.responses.store-for', [$poll, $second, $ben]), ['status' => 'maybe', 'note' => 'depends on work'])
        ->assertSessionHasNoErrors();
    expect($pageOf($poll, $ben)['own_done'])->toBeTrue();
    $answers = answerSnapshot();

    $this->actingAs($ben)->delete(route('polls.done.destroy', $poll))
        ->assertSessionHas('success', __('ui.poll.done.reopened'));

    expect($pageOf($poll, $ben)['own_done'])->toBeFalse()
        ->and(sharedOrder($poll, $ben))->toBe($order)
        ->and(answerSnapshot())->toBe($answers);
})->with([
    'date finder' => [[], true],
    'attendance without any answer' => [['type' => 'attendance'], false],
]);

it('F-06: marking done is refused for people who cannot answer', function (bool $isClosed) {
    [$poll, , $people] = namedPoll(['Anna']);
    $actor = $isClosed ? $people['Anna'] : User::factory()->create();

    if ($isClosed) {
        $poll->close();
    }

    $response = $this->actingAs($actor)->post(route('polls.done.store', $poll));

    $isClosed
        ? $response->assertSessionHasErrors(['done' => __('ui.poll.closedNote')])
        : $response->assertNotFound();

    expect($poll->rows()->whereNotNull('done_at')->exists())->toBeFalse();

    if ($isClosed) {
        $poll->reopen();
        expect($this->actingAs($actor)->get(route('polls.show', $poll))->inertiaProps('page.own_done'))->toBeFalse();
    }
})->with([
    'outsider' => [false],
    'member on a closed poll' => [true],
]);

it('F-08: withdrawing removes the person\'s done flag and position', function () {
    [$poll, , $people, $group] = namedPoll(['Anna', 'Ben', 'Cara']);
    ['Anna' => $anna, 'Ben' => $ben, 'Cara' => $cara] = $people;
    $kept = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $poll->organizer_id]);
    $token = $poll->enableInviteLink();

    foreach ([$poll, $kept] as $each) {
        reorderRows($each, $anna, [$cara, $anna, $ben])->assertSessionHasNoErrors();
        $this->actingAs($cara)->post(route('polls.done.store', $each))->assertSessionHasNoErrors();
    }

    $this->actingAs($cara)->delete(route('polls.withdraw', $poll))->assertRedirect(route('dashboard'));
    // A drop from a page loaded before the withdrawal must not bring the row back
    moveRow($poll->fresh(), $anna, $ben, 'before', $anna, [$cara, $anna, $ben])
        ->assertSessionHasErrors(['rows' => __('ui.poll.rows.stale')]);
    expect($poll->rows()->where('user_id', $cara->id)->exists())->toBeFalse();
    $this->actingAs($cara)->post(route('polls.join.store', $token))->assertRedirect(route('polls.show', $poll));

    // The owner was placed by the same save, so Cara is the only unplaced person
    expect(sharedOrder($poll->fresh(), $cara))->toBe(['Anna', 'Ben', 'Zora Owner', 'Cara'])
        ->and($this->actingAs($cara)->get(route('polls.show', $poll))->inertiaProps('page.own_done'))->toBeFalse()
        ->and(sharedOrder($kept, $cara))->toBe(['Cara', 'Anna', 'Ben', 'Zora Owner'])
        ->and($this->actingAs($cara)->get(route('polls.show', $kept))->inertiaProps('page.own_done'))->toBeTrue();
});
