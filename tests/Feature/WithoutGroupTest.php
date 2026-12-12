<?php

use App\Enums\ParticipationStatus;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Collect the list slugs of the page "Without groups" for the user.
 *
 * @return array<int, string>
 */
function withoutGroupSlugs(User $user): array
{
    $response = test()->actingAs($user)->get(route('without-group.show'))->assertOk();

    return collect($response->inertiaProps('lists'))->pluck('slug')->all();
}

it('F-29: a guest is sent to the login', function () {
    $this->get(route('without-group.show'))->assertRedirect(route('login'));
});

it('F-29: a person without own standalone items gets no entries, for the one empty state below the action bar', function () {
    $this->actingAs(User::factory()->create())->get(route('without-group.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('WithoutGroup/Show')
        ->has('lists', 0)
        ->has('events', 0)
        ->has('polls', 0));
});

it('F-29: Without groups holds only own groupless lists', function () {
    [$group, $owner] = dashboardGroup();
    $guest = User::factory()->create();
    $event = dashboardEvent($group, $owner, null, null, ['title' => 'Granted event title']);
    $child = dashboardEvent($group, $owner, null, null, ['title' => 'Child event title', 'parent_event_id' => $event->id]);
    $poll = dashboardPoll($group, $owner, 2, null, 0, ['title' => 'Granted poll title']);
    grantOn($event, $guest);
    grantOn($poll, $guest);
    $list = dashboardList($guest);

    $response = $this->actingAs($guest)->get(route('without-group.show'))->assertInertia(fn (Assert $page) => $page
        ->has('lists', 1)
        ->where('lists.0.slug', $list->slug));
    $props = json_encode($response->inertiaProps());

    foreach ([$event, $child, $poll] as $item) {
        expect($props)->not->toContain($item->slug)->not->toContain($item->title);
    }
});

it('F-29: groupless lists shows the owned list, not others', function (Closure $setup, bool $shown) {
    [$group, $owner, $member] = dashboardGroup();
    $roster = $setup($member, $group, $owner);

    expect(withoutGroupSlugs($member))->toBe($shown ? [$roster->slug] : []);
})->with([
    'owned groupless' => [fn (User $member) => dashboardList($member), true],
    'groupless of someone else with own claim' => [fn (User $member) => dashboardList(User::factory()->create(), [], $member), false],
    'owned group list' => [fn (User $member, $group) => dashboardList($member, ['group_id' => $group->id]), false],
    'owned event list' => [fn (User $member, $group, User $owner) => dashboardList($member, ['event_id' => dashboardEvent($group, $owner, $member, ParticipationStatus::Accepted)->id]), false],
    'foreign groupless without claim' => [fn () => dashboardList(User::factory()->create()), false],
]);

it('F-29: items of the person\'s own groups are not on the page', function () {
    [$group, $owner, $member] = dashboardGroup();
    grantOn(dashboardEvent($group, $owner), $member);
    grantOn(dashboardPoll($group, $owner, 1), $member);
    dashboardList($member, ['group_id' => $group->id]);

    expect(withoutGroupSlugs($member))->toBe([]);
});

it('F-26/F-27: joining through the invite link ends in a guest group', function (Closure $create, string $joinRoute, string $section, int $count) {
    [$group, $owner] = dashboardGroup();
    $item = $create($group, $owner);

    $this->post(route($joinRoute, $item->enableInviteLink()), ['name' => 'Link Guest'])->assertRedirect();

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('groups', 1)
        ->where('groups.0.slug', $group->slug)
        ->where('groups.0.is_guest', true)
        ->where('withoutGroup', null));
    $this->get(route('groups.show', $group))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('page.is_guest', true)
        ->has("page.{$section}", $count)
        ->where("page.{$section}", fn ($entries) => collect($entries)->pluck('slug')->contains($item->slug)));
    $this->get(route('without-group.show'))->assertInertia(fn (Assert $page) => $page->has('lists', 0));
})->with([
    'event link' => [fn ($group, User $owner) => dashboardEvent($group, $owner), 'events.join.store', 'events', 1],
    'poll link' => [fn ($group, User $owner) => dashboardPoll($group, $owner, 1), 'polls.join.store', 'polls', 1],
    'child event link' => [fn ($group, User $owner) => dashboardEvent($group, $owner, null, null, ['parent_event_id' => dashboardEvent($group, $owner)->id]), 'events.join.store', 'events', 2],
    'follow-up poll link' => [fn ($group, User $owner) => dashboardPoll($group, $owner, 1, null, 0, ['event_id' => dashboardEvent($group, $owner)->id]), 'polls.join.store', 'polls', 1],
]);

it('F-29: the page needs no additional queries for more lists', function () {
    $user = User::factory()->create();
    $queryCount = function () use ($user) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get(route('without-group.show'))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };
    $populate = function (int $times) use ($user) {
        foreach (range(1, $times) as $ignored) {
            dashboardList($user, [], $user);
            dashboardList($user);
        }
    };

    $populate(1);
    $small = $queryCount();
    $populate(3);

    expect($queryCount())->toBe($small);
});

it('F-29: only an own standalone item links to "Without groups"', function (string $route, Closure $setup, bool $own) {
    [$group, $owner, $member] = dashboardGroup();
    $item = $setup($member, $group, $owner);

    $this->actingAs($member)->get(route($route, $item))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('page.is_own_standalone', $own));
})->with(function () {
    $granted = function (Event|Poll $item, User $user): Event|Poll {
        grantOn($item, $user);

        return $item;
    };

    return [
        'own standalone event' => ['events.show', fn (User $user) => dashboardEvent(null, $user), true],
        'foreign standalone event' => ['events.show', fn (User $user) => $granted(dashboardEvent(null, User::factory()->create()), $user), false],
        'own group event' => ['events.show', fn (User $user, Group $group) => dashboardEvent($group, $user), false],
        'own standalone sub-event' => ['events.show', fn (User $user) => dashboardEvent(null, $user, null, null, ['parent_event_id' => dashboardEvent(null, $user)->id]), false],
        'own standalone poll' => ['polls.show', fn (User $user) => dashboardPoll(null, $user, 1), true],
        'foreign standalone poll' => ['polls.show', fn (User $user) => $granted(dashboardPoll(null, User::factory()->create(), 1), $user), false],
        'own group poll' => ['polls.show', fn (User $user, Group $group) => dashboardPoll($group, $user, 1), false],
        'own follow-up poll of a standalone event' => ['polls.show', fn (User $user) => dashboardPoll(null, $user, 1, attributes: ['event_id' => dashboardEvent(null, $user)->id]), false],
        'own standalone list' => ['rosters.show', fn (User $user) => dashboardList($user), true],
        'foreign standalone list' => ['rosters.show', fn (User $user) => dashboardList(User::factory()->create(), [], $user), false],
        'own group list' => ['rosters.show', fn (User $user, Group $group) => dashboardList($user, ['group_id' => $group->id]), false],
        'own list of a standalone event' => ['rosters.show', fn (User $user) => dashboardList($user, ['event_id' => dashboardEvent(null, $user)->id]), false],
    ];
});

it('F-29: Without groups sorts upcoming events soonest first and past events latest first', function () {
    $user = User::factory()->create();
    $event = fn (int $days) => dashboardEvent(null, $user, attributes: ['date' => now()->addDays($days)->toDateString(), 'starts_at' => null])->slug;
    $later = $event(20);
    $soon = $event(5);
    $recent = $event(-3);
    $old = $event(-30);

    $events = $this->actingAs($user)->get(route('without-group.show'))->assertOk()->inertiaProps('events');

    expect(collect($events)->pluck('slug')->all())->toBe([$soon, $later, $recent, $old]);
});

it('F-29: a create page opened from "Without groups" is marked to return there', function (string $route) {
    $user = User::factory()->create();

    foreach ([['from' => 'without-group'], ['from' => 'all'], []] as $query) {
        $this->actingAs($user)->get(route($route, $query))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('form.from_without_group', ($query['from'] ?? null) === 'without-group'));
    }
})->with([
    'event' => ['events.create-any'],
    'poll' => ['polls.create-any'],
    'list' => ['rosters.create'],
]);
