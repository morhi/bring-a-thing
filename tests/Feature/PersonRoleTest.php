<?php

use App\Enums\GroupRole;
use App\Enums\PollResponseStatus;
use App\Enums\PollType;
use App\Events\EventUpdated;
use App\Events\PollChanged;
use App\Models\Event;
use App\Models\PersonRole;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Testing\TestResponse;

/**
 * Send the role request from the page of the event or poll.
 */
function saveRole(Event|Poll $item, User $actor, User $person, ?string $role): TestResponse
{
    $route = $item instanceof Poll ? 'polls.roles.update' : 'events.roles.update';

    return test()->actingAs($actor)->put(route($route, [$item, $person]), ['role' => $role]);
}

/**
 * The roles on the rows of the event or poll page, keyed by user id.
 *
 * @return array<int, string|null>
 */
function pageRoles(Event|Poll $item, User $viewer): array
{
    [$route, $rows] = $item instanceof Poll ? ['polls.show', 'page.respondents'] : ['events.show', 'page.participants'];
    $page = test()->actingAs($viewer)->get(route($route, $item->fresh()))->assertOk();

    return array_column($page->inertiaProps($rows), 'role', 'user_id');
}

/**
 * The permission flag for other people's roles on the page of the event or poll.
 */
function canManageRoles(Event|Poll $item, User $viewer): bool
{
    $route = $item instanceof Poll ? 'polls.show' : 'events.show';

    return test()->actingAs($viewer)->get(route($route, $item->fresh()))->assertOk()->inertiaProps('page.permissions.can_manage_roles');
}

test('F-35: a person saves their own role and sees it on their row', function (string $kind) {
    [$group, $owner, $member] = dashboardGroup();
    $item = match ($kind) {
        'date poll' => Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]),
        'attendance poll' => Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => PollType::Attendance]),
        'event' => Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]),
    };

    foreach (['Drums', 'Keyboard'] as $role) {
        saveRole($item, $member, $member, $role)->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success', __('ui.role.saved'));
    }

    $roles = pageRoles($item, $member);

    expect($roles[$member->id])->toBe('Keyboard')
        ->and($roles[$owner->id])->toBeNull();
})->with(['date poll', 'attendance poll', 'event']);

test('F-35: a role has at most 50 characters', function (int $length, bool $isAccepted) {
    [, , [$member], $poll] = pollGroup(1);
    saveRole($poll, $member, $member, 'Drums');
    $role = str_repeat('a', $length);

    $response = saveRole($poll, $member, $member, $role);

    $isAccepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('role');
    expect(pageRoles($poll, $member)[$member->id])->toBe($isAccepted ? $role : 'Drums');
})->with(['50 characters' => [50, true], '51 characters' => [51, false]]);

test('F-35: saving an empty role removes it', function (?string $existing) {
    [, , [$member], $poll] = pollGroup(1);

    if ($existing !== null) {
        saveRole($poll, $member, $member, $existing);
    }

    saveRole($poll, $member, $member, '')->assertSessionHasNoErrors()->assertSessionHas('success', __('ui.role.saved'));

    expect(pageRoles($poll, $member)[$member->id])->toBeNull()
        ->and(PersonRole::query()->count())->toBe(0);
})->with(['with a role' => 'Drums', 'without a role' => null]);

test('F-35: roles can be saved on closed polls and past events', function (string $kind) {
    [$group, $owner, $member] = dashboardGroup();
    $item = match ($kind) {
        'closed poll' => Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'closed_at' => now()]),
        'past event' => Event::factory()->past()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]),
    };

    saveRole($item, $member, $member, 'Drums')->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(pageRoles($item, $member)[$member->id])->toBe('Drums');
})->with(['closed poll', 'past event']);

test('F-35: someone who cannot open the item cannot save a role on it', function (string $case) {
    [$group, $owner, $member] = dashboardGroup();
    $item = $case === 'outsider on an event'
        ? Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id])
        : Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $actor = User::factory()->create();

    if ($case === 'withdrawn member') {
        $actor = $member;
        $item->withdrawals()->create(['user_id' => $actor->id]);
    }

    saveRole($item, $actor, $actor, 'Drums')->assertNotFound();

    expect(array_filter(pageRoles($item, $owner)))->toBe([])
        ->and(PersonRole::query()->count())->toBe(0);
})->with(['outsider on a poll', 'outsider on an event', 'withdrawn member']);

test('F-35: a manager cannot set a role for a person unrelated to the item', function (string $kind) {
    [$group, $owner] = dashboardGroup();
    $factory = $kind === 'poll' ? Poll::factory() : Event::factory();
    $item = $factory->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    saveRole($item, $owner, User::factory()->create(), 'Drums')->assertSessionHasErrors('role');

    expect(PersonRole::query()->count())->toBe(0);
})->with(['poll', 'event']);

test('F-35: former members and guests carry their role on every kind of row', function () {
    [$group, $owner, $member] = dashboardGroup();
    $event = Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'event_id' => $event->id]);
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    [$former, $guest, $joinedGuest, $formerResponder] = User::factory()->count(4)->create()->all();
    $event->participations()->create(['user_id' => $former->id, 'status' => 'accepted']);
    $event->participations()->create(['user_id' => $joinedGuest->id, 'status' => 'accepted']);
    grantOn($event, $guest);
    grantOn($event, $joinedGuest);
    answerOption(PollOption::factory()->create(['poll_id' => $poll->id]), [$formerResponder], PollResponseStatus::Yes);
    $expected = [$member->id => 'Drums', $former->id => 'Bass', $guest->id => 'Keyboard', $joinedGuest->id => 'Vocals'];

    foreach ([$member, $former, $guest, $joinedGuest] as $person) {
        saveRole($event, $owner, $person, $expected[$person->id])->assertSessionHasNoErrors();
    }

    saveRole($poll, $owner, $formerResponder, 'Triangle')->assertSessionHasNoErrors();

    expect(array_intersect_key(pageRoles($event, $owner), $expected))->toEqual($expected)
        ->and(pageRoles($poll, $owner)[$formerResponder->id])->toBe('Triangle');
});

test('F-35: saving or removing a role notifies the page it was saved on', function (string $kind, string $broadcast, string $name) {
    [$group, $owner, $member] = dashboardGroup();
    $factory = $kind === 'poll' ? Poll::factory() : Event::factory();
    $item = $factory->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    EventFacade::fake([PollChanged::class, EventUpdated::class]);

    saveRole($item, $member, $member, 'Drums');
    saveRole($item, $member, $member, '');

    EventFacade::assertDispatchedTimes($broadcast, 2);
    EventFacade::assertDispatched($broadcast, fn (PollChanged|EventUpdated $change) => $change->broadcastOn()->name === "private-{$kind}.{$item->id}"
        && $change->broadcastAs() === $name);
})->with([
    'poll' => ['poll', PollChanged::class, 'poll.changed'],
    'event' => ['event', EventUpdated::class, 'event.updated'],
]);

test('F-35: all polls and events under one topmost parent share the role', function (string $case) {
    if ($case === 'concert event') {
        [$group, $owner, $member] = dashboardGroup();
        $attributes = ['group_id' => $group->id, 'organizer_id' => $owner->id];
        $concert = Event::factory()->create($attributes);
        $followUp = Poll::factory()->create([...$attributes, 'event_id' => $concert->id]);
        $subEvent = Event::factory()->create([...$attributes, 'parent_event_id' => $concert->id]);
        $unrelatedPoll = Poll::factory()->create($attributes);
        $unrelatedEvent = Event::factory()->create($attributes);

        saveRole($concert, $member, $member, 'Drums');

        expect(pageRoles($followUp, $member)[$member->id])->toBe('Drums')
            ->and(pageRoles($subEvent, $member)[$member->id])->toBe('Drums')
            ->and(pageRoles($unrelatedPoll, $member)[$member->id])->toBeNull()
            ->and(pageRoles($unrelatedEvent, $member)[$member->id])->toBeNull();

        return;
    }

    if ($case === 'long chain') {
        $chain = linkChain();
        $owner = $chain['group']->owner;

        saveRole($chain['followUp'], $owner, $owner, 'Drums');

        foreach (['poll', 'fixed', 'child', 'followUp'] as $key) {
            expect(pageRoles($chain[$key], $owner)[$owner->id])->toBe('Drums');
        }

        expect(pageRoles($chain['other'], $owner)[$owner->id])->toBeNull();

        saveRole($chain['child'], $owner, $owner, 'Keyboard');

        expect(pageRoles($chain['poll'], $owner)[$owner->id])->toBe('Keyboard')
            ->and(pageRoles($chain['followUp'], $owner)[$owner->id])->toBe('Keyboard')
            ->and(PersonRole::query()->count())->toBe(1);

        return;
    }

    [, $owner, [$member], $poll] = pollGroup(1);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    answerOption($option, [$member], PollResponseStatus::Yes);

    saveRole($poll, $member, $member, 'Drums');
    test()->actingAs($owner)->post(route('polls.fix', $poll), ['options' => [$option->slug]])->assertSessionHasNoErrors();

    expect(pageRoles(Event::query()->sole(), $member)[$member->id])->toBe('Drums');
})->with(['concert event', 'long chain', 'poll fixed later']);

/**
 * Build one manager case: the item the actor uses, the actor, a target, and a real manager with an item they can open.
 *
 * @return array{item: Event|Poll, actor: User, manager: User, managerItem: Event|Poll, target: User}
 */
function roleManagerCase(string $case): array
{
    [$group, $owner, $target] = dashboardGroup();
    [$actor, $other] = User::factory()->count(2)->create()->all();
    $group->addMember($actor, GroupRole::Member, now());
    $group->addMember($other, GroupRole::Member, now());
    $inGroup = fn (User $organizer, array $attributes = []) => ['group_id' => $group->id, 'organizer_id' => $organizer->id, ...$attributes];
    $alone = fn (User $organizer, array $attributes = []) => ['group_id' => null, 'organizer_id' => $organizer->id, ...$attributes];
    $event = fn (array $attributes) => Event::factory()->create($attributes);
    $poll = fn (array $attributes) => Poll::factory()->create($attributes);
    $fixedFrom = fn (Poll $origin) => ['origin_poll_option_id' => PollOption::factory()->create(['poll_id' => $origin->id])->id];
    $manager = $owner;

    if ($case === 'event, plain member') {
        $item = $event($inGroup($owner));
    }

    if ($case === 'follow-up poll, event organizer') {
        $item = $poll($inGroup($owner, ['event_id' => $event($inGroup($actor))->id]));
    }

    if ($case === 'event, group admin') {
        $actor = groupAdminOf($group);
        $item = $event($inGroup($owner));
    }

    if ($case === 'follow-up poll, only its organizer') {
        $item = $poll($inGroup($actor, ['event_id' => $event($inGroup($owner))->id]));
    }

    if ($case === 'sub-event, only its organizer') {
        $item = $event($inGroup($actor, ['parent_event_id' => $event($inGroup($owner))->id]));
    }

    if ($case === 'event, guest') {
        $actor = User::factory()->create();
        $item = $event($inGroup($owner));
        grantOn($item, $actor);
    }

    if ($case === 'fixed event, poll organizer') {
        $item = $event($inGroup($owner, $fixedFrom($poll($inGroup($actor)))));
    }

    if ($case === 'fixed event, only its organizer') {
        $item = $event($inGroup($actor, $fixedFrom($poll($inGroup($owner)))));
    }

    if ($case === 'standalone event, its organizer') {
        $top = $event($alone($actor));
        $item = $poll($alone($other, ['event_id' => $top->id]));
        grantOn($top, $target);
        $manager = $actor;
    }

    if ($case === 'standalone poll, descendant organizer') {
        $top = $poll($alone($owner));
        $item = $event($alone($actor, $fixedFrom($top)));
        grantOn($top, $target);
        grantOn($item, $actor);
        $managerItem = $top;
    }

    $managerItem ??= $item;

    return compact('item', 'actor', 'manager', 'managerItem', 'target');
}

test('F-35: only managers of the topmost parent set other people\'s roles', function (string $case, bool $isAllowed) {
    ['item' => $item, 'actor' => $actor, 'manager' => $manager, 'managerItem' => $managerItem, 'target' => $target] = roleManagerCase($case);
    saveRole($managerItem, $manager, $target, 'Drums')->assertSessionHasNoErrors()->assertRedirect();

    expect(canManageRoles($item, $actor))->toBe($isAllowed);

    $change = saveRole($item, $actor, $target, 'Bass');

    expect(pageRoles($item, $actor)[$target->id])->toBe($isAllowed ? 'Bass' : 'Drums');

    $clear = saveRole($item, $actor, $target, '');

    expect(pageRoles($item, $actor)[$target->id])->toBe($isAllowed ? null : 'Drums');

    foreach ([$change, $clear] as $response) {
        $isAllowed ? $response->assertSessionHasNoErrors()->assertRedirect() : $response->assertForbidden();
    }

    saveRole($item, $actor, $actor, 'Keyboard')->assertSessionHasNoErrors()->assertRedirect();

    expect(pageRoles($item, $actor)[$actor->id])->toBe('Keyboard');
})->with([
    ['event, plain member', false],
    ['follow-up poll, event organizer', true],
    ['event, group admin', true],
    ['follow-up poll, only its organizer', false],
    ['sub-event, only its organizer', false],
    ['event, guest', false],
    ['fixed event, poll organizer', true],
    ['fixed event, only its organizer', false],
    ['standalone event, its organizer', true],
    ['standalone poll, descendant organizer', false],
]);

test('F-35: deleting the topmost parent deletes its roles', function (string $case) {
    [$group, $owner] = dashboardGroup();
    $attributes = ['group_id' => $group->id, 'organizer_id' => $owner->id];
    $unrelated = Poll::factory()->create($attributes);
    saveRole($unrelated, $owner, $owner, 'Unrelated');

    if ($case === 'event with descendants') {
        $top = Event::factory()->create($attributes);
        $items = [
            $top,
            Event::factory()->create([...$attributes, 'parent_event_id' => $top->id]),
            Poll::factory()->create([...$attributes, 'event_id' => $top->id]),
        ];
    } else {
        $top = Poll::factory()->create($attributes);
        $items = [$top];
    }

    $survivor = null;

    if ($case === 'poll with a fixed event') {
        $option = PollOption::factory()->create(['poll_id' => $top->id]);
        $survivor = Event::factory()->create([...$attributes, 'origin_poll_option_id' => $option->id]);
    }

    foreach ($items as $item) {
        saveRole($item, $owner, $owner, 'Drums')->assertSessionHasNoErrors();
    }

    $route = match (true) {
        $case === 'group' => route('groups.destroy', $group),
        $top instanceof Event => route('events.destroy', $top),
        default => route('polls.destroy', $top),
    };

    test()->actingAs($owner)->delete($route)->assertRedirect()->assertSessionHas('success');

    expect(PersonRole::query()->pluck('role')->all())->toBe($case === 'group' ? [] : ['Unrelated']);

    if ($survivor !== null) {
        expect(pageRoles($survivor, $owner)[$owner->id])->toBeNull();
    }
})->with(['event with descendants', 'poll without fixed events', 'poll with a fixed event', 'group']);

test('F-35: deleting an item below the topmost parent keeps the roles', function (string $case) {
    [$group, $owner] = dashboardGroup();
    $attributes = ['group_id' => $group->id, 'organizer_id' => $owner->id];

    if ($case === 'fixed event') {
        $top = Poll::factory()->create($attributes);
        $option = PollOption::factory()->create(['poll_id' => $top->id]);
        $below = Event::factory()->create([...$attributes, 'origin_poll_option_id' => $option->id]);
    } else {
        $top = Event::factory()->create($attributes);
        $below = $case === 'sub-event'
            ? Event::factory()->create([...$attributes, 'parent_event_id' => $top->id])
            : Poll::factory()->create([...$attributes, 'event_id' => $top->id]);
    }

    saveRole($below, $owner, $owner, 'Drums')->assertSessionHasNoErrors();

    test()->actingAs($owner)->delete(route($below instanceof Poll ? 'polls.destroy' : 'events.destroy', $below))->assertRedirect();

    expect($below->fresh())->toBeNull()
        ->and(pageRoles($top, $owner)[$owner->id])->toBe('Drums');
})->with(['sub-event', 'follow-up poll', 'fixed event']);
