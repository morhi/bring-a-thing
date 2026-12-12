<?php

use App\Enums\ParticipationStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Read the row with the slug from a page prop, as the user receives it.
 *
 * @return array<string, mixed>
 */
function rowOn(User $user, string $url, string $path, string $slug): array
{
    $rows = test()->actingAs($user)->get($url)->assertOk()->inertiaProps($path);
    $row = collect($rows)->firstWhere('slug', $slug);

    expect($row)->not->toBeNull("No row {$slug} in {$path} on {$url}");

    return $row;
}

/**
 * Assert that every given page sends the same row, and return it.
 *
 * @param  array<int, array{0: string, 1: string}>  $pages  URL and prop path
 * @return array<string, mixed>
 */
function sameRowOn(User $user, string $slug, array $pages): array
{
    $rows = array_map(fn (array $page) => rowOn($user, $page[0], $page[1], $slug), $pages);

    foreach ($rows as $index => $row) {
        expect($row)->toBe($rows[0], "{$pages[$index][1]} on {$pages[$index][0]} differs");
    }

    return $rows[0];
}

it('F-26: a row names no parent or source event the viewer cannot open', function (bool $isMember) {
    [$group, $owner, $member] = dashboardGroup();
    $source = dashboardEvent($group, $owner, attributes: ['title' => 'Hidden source']);
    [$followUp, $option] = followUpPoll($source, $owner);
    $fixed = dashboardEvent($group, $owner, attributes: ['title' => 'Fixed rehearsal', 'parent_event_id' => $source->id, 'origin_poll_option_id' => $option->id]);
    $viewer = $member;

    if (! $isMember) {
        $viewer = User::factory()->create();
        grantOn($followUp, $viewer);
    }

    $pollPage = $this->actingAs($viewer)->get(route('polls.show', $followUp))->assertOk();
    $index = $this->actingAs($viewer)->get(route('polls.index'))->assertOk();

    expect($pollPage->inertiaProps('page.fixed_events.0.slug'))->toBe($fixed->slug)
        ->and($pollPage->inertiaProps('page.fixed_events.0.parent_event.slug'))->toBe($isMember ? $source->slug : null)
        ->and($index->inertiaProps('polls.0.source_event.slug'))->toBe($isMember ? $source->slug : null)
        ->and(str_contains(json_encode([$pollPage->inertiaProps(), $index->inertiaProps()]), 'Hidden source'))->toBe($isMember);
})->with([
    'member' => [true],
    'outsider with a grant on the follow-up poll' => [false],
]);

it('F-22: a poll sends the same row on every page that shows it', function (string $placement) {
    [$group, $owner, $member] = dashboardGroup();
    $source = $placement === 'follow-up' ? dashboardEvent($group, $owner) : null;
    $viewer = $placement === 'standalone' ? $owner : $member;
    $poll = dashboardPoll($placement === 'standalone' ? null : $group, $owner, 3, $viewer, 1, [
        'event_id' => $source?->id,
        'answer_deadline' => now()->addWeek(),
    ]);
    $pages = [[route('dashboard'), 'polls'], [route('polls.index'), 'polls']];
    $pages = [...$pages, ...match ($placement) {
        'group' => [[route('groups.show', $group), 'page.polls']],
        'follow-up' => [[route('groups.show', $group), 'page.polls'], [route('events.show', $source), 'page.follow_up_polls']],
        'standalone' => [[route('without-group.show'), 'polls']],
    }];

    $row = sameRowOn($viewer, $poll->slug, $pages);

    expect($row['answered'])->toBe(1)->and($row['total'])->toBe(3);
})->with(['group', 'follow-up', 'standalone']);

it('F-22: an event sends the same row on every page that shows it', function (string $placement) {
    [$group, $owner, $member] = dashboardGroup();
    $viewer = $placement === 'standalone' ? $owner : $member;
    $groupId = $placement === 'standalone' ? null : $group;
    $attributes = [];

    if ($placement === 'sub-event') {
        $parent = dashboardEvent($group, $owner, $viewer, ParticipationStatus::Accepted);
        $attributes['parent_event_id'] = $parent->id;
    }

    if ($placement === 'fixed from a poll') {
        $poll = dashboardPoll($group, $owner, 1);
        $attributes['origin_poll_option_id'] = $poll->options()->first()->id;
    }

    $event = dashboardEvent($groupId, $owner, $viewer, ParticipationStatus::Accepted, $attributes);
    $event->participations()->create(['user_id' => User::factory()->create()->id, 'status' => ParticipationStatus::Pending]);
    $overviews = [[route('dashboard'), 'upcoming'], [route('events.index'), 'events']];

    $row = sameRowOn($viewer, $event->slug, match ($placement) {
        'group' => [...$overviews, [route('groups.show', $group), 'page.events']],
        'standalone' => [...$overviews, [route('without-group.show'), 'events']],
        'sub-event' => [[route('events.show', $parent), 'page.child_events'], [route('groups.show', $group), 'page.events']],
        'fixed from a poll' => [...$overviews, [route('polls.show', $poll), 'page.fixed_events'], [route('groups.show', $group), 'page.events']],
    });

    expect($row['own_status'])->toBe('accepted')
        ->and($row['pending_count'])->toBe(1)
        ->and($row['parent_event']['slug'] ?? null)->toBe($placement === 'sub-event' ? $parent->slug : null)
        ->and($row['is_from_poll'])->toBe($placement === 'fixed from a poll');
})->with(['group', 'standalone', 'sub-event', 'fixed from a poll']);

it('F-22: a list sends the same row on every page that shows it', function (string $placement) {
    [$group, $owner, $member] = dashboardGroup();
    $viewer = $placement === 'standalone' ? $owner : $member;
    $event = $placement === 'event' ? dashboardEvent($group, $owner) : null;
    $list = dashboardList($owner, ['group_id' => $placement === 'group' ? $group->id : null, 'event_id' => $event?->id], $viewer);
    $list->enableSharing();
    $pages = [[route('dashboard'), 'lists'], [route('lists.index'), 'lists']];

    $row = sameRowOn($viewer, $list->slug, [...$pages, ...match ($placement) {
        'event' => [[route('groups.show', $group), 'page.lists'], [route('events.show', $event), 'page.lists']],
        'group' => [[route('groups.show', $group), 'page.lists']],
        'standalone' => [[route('without-group.show'), 'lists']],
    }]);

    expect($row['claimed_count'])->toBe(1)
        ->and($row['item_count'])->toBe(2)
        ->and($row['is_shared'])->toBeTrue();
})->with(['event', 'group', 'standalone']);

it('F-31: the row pages need no additional queries for more rows', function (string $page) {
    [$group, $owner, $member] = dashboardGroup();
    $viewer = $page === 'without-group' ? User::factory()->create() : $member;
    $url = match ($page) {
        'polls' => route('polls.index'),
        'without-group' => route('without-group.show'),
        'group' => route('groups.show', $group),
    };
    $queryCount = function () use ($viewer, $url) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($viewer)->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };
    $populate = function (int $times) use ($page, $group, $owner, $viewer) {
        foreach (range(1, $times) as $ignored) {
            if ($page === 'polls') {
                $event = dashboardEvent($group, $owner);
                dashboardPoll($group, $owner, 2, $viewer, 1, ['event_id' => $event->id]);
                [$foreignGroup, $foreignOwner] = dashboardGroup();
                grantOn(dashboardPoll($foreignGroup, $foreignOwner, 2, $viewer, 1), $viewer);
                $foreignEvent = dashboardEvent($foreignGroup, $foreignOwner);
                dashboardPoll($foreignGroup, $foreignOwner, 1, null, 0, ['event_id' => $foreignEvent->id]);
                grantOn($foreignEvent, $viewer);

                continue;
            }

            if ($page === 'without-group') {
                dashboardPoll(null, $viewer, 2, $viewer, 1);
                dashboardEvent(null, $viewer, $viewer, ParticipationStatus::Accepted);

                continue;
            }

            $event = dashboardEvent($group, $owner, $viewer, ParticipationStatus::Accepted);
            $child = dashboardEvent($group, $owner, attributes: ['parent_event_id' => $event->id]);
            dashboardList($owner, ['event_id' => $event->id], $viewer);
            dashboardList($owner, ['event_id' => $child->id], $owner);
            dashboardList($owner, ['group_id' => $group->id], $viewer);
        }
    };

    $populate(1);
    $small = $queryCount();
    $populate(3);

    expect($queryCount())->toBe($small);
})->with(['polls', 'without-group', 'group']);
