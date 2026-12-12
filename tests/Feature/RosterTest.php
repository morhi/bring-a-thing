<?php

use App\Enums\GroupRole;
use App\Models\CustomField;
use App\Models\Group;
use App\Models\Roster;
use App\Models\RosterItem;
use App\Models\RosterItemClaim;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('creates a standalone roster owned by the requesting user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('rosters.store'), ['title' => 'Camping Trip']);

    $roster = Roster::query()->where('title', 'Camping Trip')->firstOrFail();
    $response->assertRedirect(route('rosters.show', $roster));
    $response->assertSessionHas('success', 'List created');
    expect($roster->owner_id)->toBe($user->id);
    expect($roster->group_id)->toBeNull();
});

it('creates a roster attached to a group the user belongs to', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());

    $response = $this->actingAs($owner)->post(route('rosters.store'), [
        'title' => 'Meal Plan',
        'group_id' => $group->id,
    ]);

    $roster = Roster::query()->where('title', 'Meal Plan')->firstOrFail();
    $response->assertRedirect(route('rosters.show', $roster));
    expect($roster->group_id)->toBe($group->id);
});

it('forbids attaching a roster to a group the user does not belong to', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());

    $response = $this->actingAs($outsider)->post(route('rosters.store'), [
        'title' => 'Meal Plan',
        'group_id' => $group->id,
    ]);

    $response->assertForbidden();
});

it('allows the owner to view a standalone roster', function () {
    $owner = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);

    $response = $this->actingAs($owner)->get(route('rosters.show', $roster));

    $response->assertOk();
});

it('section 8: shows not found to a non-owner viewing a standalone roster', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);

    $response = $this->actingAs($outsider)->get(route('rosters.show', $roster));

    $response->assertNotFound();
});

it('allows a group member to view a group-attached roster', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $group->addMember($member, GroupRole::Member, now());
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'group_id' => $group->id]);

    $response = $this->actingAs($member)->get(route('rosters.show', $roster));

    $response->assertOk();
});

it('section 8: shows not found to a non-member viewing a group-attached roster', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'group_id' => $group->id]);

    $response = $this->actingAs($outsider)->get(route('rosters.show', $roster));

    $response->assertNotFound();
});

it('allows the owner to update the roster', function () {
    $owner = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);

    $response = $this->actingAs($owner)->patch(route('rosters.update', $roster), ['title' => 'Renamed']);

    $response->assertRedirect(route('rosters.show', $roster));
    $response->assertSessionHas('success', 'List saved');
    expect($roster->fresh()->title)->toBe('Renamed');
});

it('forbids a group member from updating a roster they do not own', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $group->addMember($member, GroupRole::Member, now());
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'group_id' => $group->id]);

    $response = $this->actingAs($member)->patch(route('rosters.update', $roster), ['title' => 'Renamed']);

    $response->assertForbidden();
});

it('allows the owner to delete the roster', function () {
    $owner = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);

    $response = $this->actingAs($owner)->delete(route('rosters.destroy', $roster));

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('success', 'List deleted');
    $this->assertModelMissing($roster);
});

it('forbids a non-owner from deleting the roster', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);

    $response = $this->actingAs($outsider)->delete(route('rosters.destroy', $roster));

    $response->assertForbidden();
    $this->assertModelExists($roster);
});

it('deletes attached rosters when their group is deleted', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'group_id' => $group->id]);

    $group->delete();

    $this->assertModelMissing($roster);
});

it('allows the owner to duplicate the roster with a cleared date', function () {
    $owner = User::factory()->create();
    $roster = Roster::factory()->create([
        'owner_id' => $owner->id,
        'title' => 'Meal Plan',
        'date' => '2026-01-01',
    ]);

    $response = $this->actingAs($owner)->post(route('rosters.duplicate', $roster));

    $copy = Roster::query()->where('title', 'Meal Plan (copy)')->firstOrFail();
    $response->assertRedirect(route('rosters.show', $copy));
    $response->assertSessionHas('success', 'List duplicated');
    expect($copy->owner_id)->toBe($owner->id);
    expect($copy->date)->toBeNull();
});

it('clones items and custom fields when duplicating a roster, but not claims', function () {
    $owner = User::factory()->create();
    $claimant = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'title' => 'Meal Plan']);
    $field = CustomField::factory()->create(['roster_id' => $roster->id, 'name' => 'Allergens']);
    $item = RosterItem::factory()->create([
        'roster_id' => $roster->id,
        'name' => 'Cake',
        'date' => now()->addDay()->toDateString(),
    ]);
    $item->customFieldValues()->create(['custom_field_id' => $field->id, 'value' => 'Nuts']);
    $item->claims()->create(['user_id' => $claimant->id, 'quantity' => null]);

    $this->actingAs($owner)->post(route('rosters.duplicate', $roster))->assertRedirect();

    $copy = Roster::query()->where('title', 'Meal Plan (copy)')->firstOrFail();
    expect($copy->customFields()->count())->toBe(1);
    $copiedItem = $copy->items()->where('name', 'Cake')->firstOrFail();
    expect($copiedItem->date)->toBeNull();
    expect($copiedItem->claims()->count())->toBe(0);
    $copiedField = $copy->customFields()->firstOrFail();
    expect($copiedItem->customFieldValues()->where('custom_field_id', $copiedField->id)->first()->value)->toBe('Nuts');
});

it('exposes the group and custom fields on the roster settings page', function () {
    $owner = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'group_id' => $group->id]);
    CustomField::factory()->create(['roster_id' => $roster->id, 'name' => 'Allergens']);

    $response = $this->actingAs($owner)->get(route('rosters.edit', $roster));

    $response->assertInertia(fn ($page) => $page
        ->where('form.group.id', $group->id)
        ->has('form.custom_fields', 1)
    );
});

it('forbids a non-owner from duplicating the roster', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);

    $response = $this->actingAs($outsider)->post(route('rosters.duplicate', $roster));

    $response->assertForbidden();
});

it('F-13: an event list names its event only to who may open it', function (bool $mayOpen) {
    [$group, $owner] = dashboardGroup();
    $listOwner = User::factory()->create();
    $event = dashboardEvent($group, $owner, null, null, ['title' => 'Hidden event']);
    // A list owner keeps the list after losing access to its event
    $roster = dashboardList($listOwner, ['event_id' => $event->id]);

    if ($mayOpen) {
        grantOn($event, $listOwner);
    }

    $response = $this->actingAs($listOwner)->get(route('rosters.show', $roster))->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('page.permissions.can_view_event', $mayOpen)
        ->where('page.roster.placement', 'event'));

    expect($response->inertiaProps('page.roster.event.slug'))->toBe($mayOpen ? $event->slug : null)
        ->and(str_contains(json_encode($response->inertiaProps()), 'Hidden event'))->toBe($mayOpen);
})->with([
    'may open the event' => [true],
    'may not open the event' => [false],
]);

it('F-13: deleting an event list whose event the person may not open skips the event', function () {
    [$group, $owner] = dashboardGroup();
    $listOwner = User::factory()->create();
    $roster = dashboardList($listOwner, ['event_id' => dashboardEvent($group, $owner)->id]);

    $this->actingAs($listOwner)->delete(route('rosters.destroy', $roster))->assertRedirect(route('dashboard'));
});

it('F-13: the list edit page counts the items and claims that go with the list', function (int $itemCount, int $claimCount) {
    $owner = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);
    $items = RosterItem::factory()->count($itemCount)->create(['roster_id' => $roster->id, 'quantity' => 4]);

    if ($claimCount > 0) {
        RosterItemClaim::factory()->count(2)->create(['roster_item_id' => $items[0]->id, 'quantity' => 1]);
        RosterItemClaim::factory()->create(['roster_item_id' => $items[1]->id, 'quantity' => 1]);
        RosterItemClaim::factory()->create(['roster_item_id' => RosterItem::factory()->create()->id]);
    }

    $this->actingAs($owner)->get(route('rosters.edit', $roster))
        ->assertInertia(fn (Assert $page) => $page
            ->where('form.delete_counts.items', $itemCount)
            ->where('form.delete_counts.claims', $claimCount));
})->with(['empty list' => [0, 0], 'items with claims' => [3, 3]]);
