<?php

use App\Actions\Comments\MarkThreadRead;
use App\Actions\Comments\PostComment;
use App\Models\AccessGrant;
use App\Models\Comment;
use App\Models\Event;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\RosterItem;
use App\Models\ThreadRead;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Build the link chain with lists and items, and give every item in it the records no foreign key removes.
 *
 * @return array<string, Model|null>
 */
function chainWithLooseRecords(User $user): array
{
    $chain = linkChain($user);
    $groupId = $chain['group']->id;

    $chain['eventList'] = Roster::factory()->create(['owner_id' => $user->id, 'group_id' => null, 'event_id' => $chain['child']->id]);
    $chain['groupList'] = Roster::factory()->create(['owner_id' => $user->id, 'group_id' => $groupId]);
    $chain['item'] = RosterItem::factory()->create(['roster_id' => $chain['groupList']->id]);
    $chain['sibling'] = RosterItem::factory()->create(['roster_id' => $chain['groupList']->id]);
    $chain['eventItem'] = RosterItem::factory()->create(['roster_id' => $chain['eventList']->id]);

    foreach (['poll', 'fixed', 'child', 'followUp', 'other', 'eventList', 'groupList', 'item', 'sibling', 'eventItem'] as $key) {
        addLooseRecords($chain[$key], $user);
    }

    return $chain;
}

/**
 * Give the model a comment and, where its type has them, a read mark and an access grant.
 */
function addLooseRecords(Model $model, User $user): void
{
    (new PostComment)->handle($model, $user, 'Hi');

    if ($model instanceof RosterItem) {
        return;
    }

    (new MarkThreadRead)->handle($model, $user);

    if ($model instanceof Event || $model instanceof Poll) {
        grantOn($model, $user);
    }
}

/**
 * Fill every morph type up to the same highest id with items outside the group.
 *
 * Each deleted id then also exists under every other type, so a cleanup that ignores the type removes too much.
 */
function createIdTwins(User $user): void
{
    // Lists come before items, so each item twin has a list to sit in.
    $types = [Poll::class, Event::class, Roster::class, RosterItem::class];
    $highest = collect($types)->max(fn (string $type) => $type::query()->max('id'));

    foreach ($types as $type) {
        foreach (range(1, $highest) as $id) {
            if ($type::query()->whereKey($id)->exists()) {
                continue;
            }

            $placement = $type === RosterItem::class ? ['roster_id' => $id] : ['group_id' => null];
            addLooseRecords($type::factory()->create(['id' => $id, ...$placement]), $user);
        }
    }
}

/**
 * All polymorphic rows, as "table type:id" strings.
 *
 * @return array<int, string>
 */
function looseRows(): array
{
    $morphs = [Comment::class => 'commentable', ThreadRead::class => 'thread', AccessGrant::class => 'accessible'];

    return collect($morphs)->flatMap(fn (string $morph, string $model) => $model::query()->get()
        ->map(fn (Model $row) => $row->getTable().' '.$row->getAttribute($morph.'_type').':'.$row->getAttribute($morph.'_id')))
        ->sort()
        ->values()
        ->all();
}

it('removes exactly the comments, read marks and access grants of what gets deleted', function (string $route, Closure $parameters, array $deleted) {
    $chain = chainWithLooseRecords(User::factory()->create());
    createIdTwins(User::factory()->create());
    $gone = array_map(fn (string $key) => $chain[$key]->getMorphClass().':'.$chain[$key]->getKey(), $deleted);
    $expected = array_values(array_filter(looseRows(), fn (string $row) => ! in_array(explode(' ', $row)[1], $gone, true)));

    $this->actingAs($chain['group']->owner)->delete(route($route, $parameters($chain)))->assertRedirect()->assertSessionHas('success');

    expect(looseRows())->toBe($expected);
})->with([
    'F-03: group' => ['groups.destroy', fn (array $chain) => $chain['group'], ['poll', 'fixed', 'child', 'followUp', 'other', 'eventList', 'groupList', 'item', 'sibling', 'eventItem']],
    'F-09: poll keeps its fixed events' => ['polls.destroy', fn (array $chain) => $chain['poll'], ['poll']],
    'F-10: event with lists, follow-up poll and child event' => ['events.destroy', fn (array $chain) => $chain['fixed'], ['fixed', 'child', 'followUp', 'eventList', 'eventItem']],
    'F-13: list with items' => ['rosters.destroy', fn (array $chain) => $chain['groupList'], ['groupList', 'item', 'sibling']],
    'F-14: list item' => ['rosters.items.destroy', fn (array $chain) => [$chain['groupList'], $chain['item']], ['item']],
]);
