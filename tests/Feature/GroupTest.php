<?php

use App\Enums\GroupRole;
use App\Models\Event;
use App\Models\Friend;
use App\Models\Group;
use App\Models\GroupMembershipRequest;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

it('creates a group with the requesting user as owner and member', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('groups.store'), ['name' => 'Family Trip']);

    $group = Group::query()->where('name', 'Family Trip')->firstOrFail();
    $response->assertRedirect(route('groups.show', $group));
    $response->assertSessionHas('success', 'Group created');
    expect($group->owner_id)->toBe($user->id);
    expect($group->members()->whereKey($user->id)->first()?->pivot->role)->toBe(GroupRole::Owner);
});

it('rejects group creation for guests', function () {
    $response = $this->post(route('groups.store'), ['name' => 'Family Trip']);

    $response->assertRedirect(route('login'));
});

it('allows a member to view the group', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner);
    $group->addMember($member, GroupRole::Member);

    $response = $this->actingAs($member)->get(route('groups.show', $group));

    $response->assertOk();
});

it('shows "Not found" to a non-member without access to any item of the group', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner);

    $response = $this->actingAs($outsider)->get(route('groups.show', $group));

    $response->assertNotFound();
});

it('allows the owner to update the group', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner);

    $response = $this->actingAs($owner)->patch(route('groups.update', $group), ['name' => 'Renamed']);

    $response->assertRedirect(route('groups.edit', $group));
    $response->assertSessionHas('success', 'Changes saved');
    expect($group->fresh()->name)->toBe('Renamed');
});

it('forbids a member from updating the group', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner);
    $group->addMember($member, GroupRole::Member);

    $response = $this->actingAs($member)->patch(route('groups.update', $group), ['name' => 'Renamed']);

    $response->assertForbidden();
});

it('allows the owner to delete the group', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner);

    $response = $this->actingAs($owner)->delete(route('groups.destroy', $group));

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('success', 'Group deleted');
    $this->assertModelMissing($group);
});

it('forbids a member from deleting the group', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner);
    $group->addMember($member, GroupRole::Member);

    $response = $this->actingAs($member)->delete(route('groups.destroy', $group));

    $response->assertForbidden();
    $this->assertModelExists($group);
});

it('F-03: shows the "New group" page with friend suggestions', function () {
    $user = User::factory()->create();
    Friend::factory()->create(['user_id' => $user->id, 'name' => 'Annika Friend']);

    $this->actingAs($user)
        ->get(route('groups.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Create')
            ->where('form.friends.0.name', 'Annika Friend')
            ->has('form.friends.0.email'));
});

it('F-03: creates a group with invitations, which can also be skipped', function () {
    Mail::fake();
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('groups.store'), [
        'name' => 'Choir',
        'invites' => [['email' => 'anna@example.com', 'name' => 'Anna'], ['email' => 'ben@example.com']],
    ]);

    $group = Group::query()->where('name', 'Choir')->firstOrFail();
    $response->assertRedirect(route('groups.show', $group));
    $response->assertSessionHas('success', 'Group created, 2 people invited');
    expect($group->members()->count())->toBe(3);
    expect($group->members()->where('email', 'ben@example.com')->first()?->pivot->accepted_at)->toBeNull();
});

it('F-03: rejects inviting oneself when creating a group', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('groups.store'), ['name' => 'Choir', 'invites' => [['email' => $user->email]]])
        ->assertInvalid('invites.0.email');

    expect(Group::query()->count())->toBe(0);
});

it('F-03: shows polls, upcoming and past events and group lists on the group page', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'title' => 'Gig date']);
    Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'title' => 'Past gig', 'date' => now()->subWeek()->toDateString(), 'starts_at' => null]);
    Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'title' => 'Next gig', 'date' => now()->addWeek()->toDateString(), 'starts_at' => null]);
    Roster::factory()->create(['owner_id' => $owner->id, 'group_id' => $group->id, 'title' => 'Snacks']);

    $this->actingAs($owner)
        ->get(route('groups.show', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Groups/Show')
            ->where('page.own_role', 'owner')
            ->where('page.polls.0.title', 'Gig date')
            ->where('page.events.0.title', 'Next gig')
            ->where('page.events.0.is_past', false)
            ->where('page.events.1.title', 'Past gig')
            ->where('page.lists.0.title', 'Snacks')
            ->where('page.permissions.can_manage_settings', true)
            ->where('page.permissions.can_invite', true));
});

it('F-10: a child event on the group page names its parent with the parent\'s date and time, a top-level event names none', function (array $parentStart, ?string $date, ?string $startsAt) {
    // Several parents can share a title, so the row carries the parent's start too
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $parent = Event::factory()->create([...$parentStart, 'group_id' => $group->id, 'organizer_id' => $owner->id, 'title' => 'Hochzeit via Luca', 'end_date' => '2027-01-16']);
    Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'parent_event_id' => $parent->id, 'title' => 'Probe', 'date' => '2027-01-13', 'starts_at' => null]);

    $this->actingAs($owner)
        ->get(route('groups.show', $group))
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.events.0.title', 'Probe')
            ->where('page.events.0.parent_event.title', 'Hochzeit via Luca')
            ->where('page.events.0.parent_event.date', $date)
            ->where('page.events.0.parent_event.starts_at', $startsAt)
            ->where('page.events.1.title', 'Hochzeit via Luca')
            ->where('page.events.1.parent_event', null));
})->with([
    'parent with a time' => [['date' => null, 'starts_at' => '2027-01-16 13:00:00'], null, '2027-01-16T13:00:00Z'],
    'all-day parent' => [['date' => '2027-01-16', 'starts_at' => null], '2027-01-16', null],
]);

it('F-03: a member of a group without polls, events and lists gets no entries and may create all three from the action bar', function () {
    [$owner, $member] = User::factory()->count(2)->create()->all();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $group->addMember($member, GroupRole::Member, now());

    $this->actingAs($member)
        ->get(route('groups.show', $group))
        ->assertInertia(fn (Assert $page) => $page
            ->has('page.polls', 0)
            ->has('page.events', 0)
            ->has('page.lists', 0)
            ->where('page.permissions.can_create', true));
});

it('F-04: shows member emails to owners and admins only, members see their own email', function () {
    $owner = User::factory()->create(['name' => 'Olga', 'email' => 'olga@example.com']);
    $admin = User::factory()->create(['name' => 'Adam', 'email' => 'adam@example.com']);
    $member = User::factory()->create(['name' => 'Mia', 'email' => 'mia@example.com']);
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $group->addMember($admin, GroupRole::Admin, now());
    $group->addMember($member, GroupRole::Member, now());

    foreach ([$owner, $admin] as $viewer) {
        $this->actingAs($viewer)
            ->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('page.members.0.email', 'olga@example.com')
                ->where('page.members.1.email', 'adam@example.com')
                ->where('page.members.2.email', 'mia@example.com'));
    }

    $this->actingAs($member)
        ->get(route('groups.show', $group))
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.members.0.name', 'Olga')
            ->where('page.members.0.role', 'owner')
            ->where('page.members.0.email', null)
            ->where('page.members.1.email', null)
            ->where('page.members.2.email', 'mia@example.com'));
});

it('F-03: the group page sends the pending membership request count only to who can resolve requests', function (string $viewer, int $count) {
    [$group, $owner, $member] = dashboardGroup();
    $admin = groupAdminOf($group);
    $guest = User::factory()->create();
    grantOn(dashboardEvent($group, $owner), $guest);
    GroupMembershipRequest::factory()->count(2)->for($group)->create();
    GroupMembershipRequest::factory()->create();
    $user = ['owner' => $owner, 'admin' => $admin, 'member' => $member, 'guest' => $guest][$viewer];

    $this->actingAs($user)->get(route('groups.show', $group))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('page.pending_request_count', $count));
})->with([
    'owner' => ['owner', 2],
    'admin' => ['admin', 0],
    'member' => ['member', 0],
    'link guest' => ['guest', 0],
]);

it('F-13: the group page lists include the lists of the group\'s events', function () {
    [$group, $owner, $member] = dashboardGroup();
    $event = fn (array $attributes = []) => dashboardEvent($group, $owner, attributes: ['date' => now()->addWeek()->toDateString(), 'starts_at' => null, ...$attributes]);
    $upcoming = $event(['title' => 'Upcoming gig']);
    $past = $event(['date' => now()->subWeek()->toDateString(), 'title' => 'Past gig']);
    $child = $event(['parent_event_id' => $upcoming->id, 'title' => 'Sub gig']);
    $groupList = dashboardList($owner, ['group_id' => $group->id]);
    $eventLists = collect([$upcoming, $past, $child])->mapWithKeys(fn ($item) => [dashboardList($owner, ['event_id' => $item->id])->slug => $item->title]);
    [$otherGroup, $otherOwner] = dashboardGroup();
    dashboardList($otherOwner, ['event_id' => dashboardEvent($otherGroup, $otherOwner)->id]);
    dashboardList($owner, ['event_id' => dashboardEvent(null, $owner)->id]);

    $rows = collect($this->actingAs($member)->get(route('groups.show', $group))->assertOk()->inertiaProps('page.lists'))->keyBy('slug');

    expect($rows->keys()->all())->toEqualCanonicalizing([$groupList->slug, ...$eventLists->keys()->all()]);

    foreach ($eventLists as $slug => $title) {
        expect($rows[$slug]['event_title'])->toBe($title);
    }

    $cards = collect($this->actingAs($member)->get(route('dashboard'))->inertiaProps('groups'))->keyBy('slug');

    expect($cards[$group->slug]['active_list_count'])->toBe($rows->where('is_past', false)->count());
});
