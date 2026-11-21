<?php

use App\Actions\Comments\PostComment;
use App\Enums\GroupRole;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\ThreadRead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Build a group thread of the given type with a viewer, a second viewer, an author, the group owner and an outsider.
 *
 * @return array{thread: Event|Poll|Roster, viewer: User, other: User, author: User, owner: User, outsider: User}
 */
function unreadFixture(string $type, ?int $id = null): array
{
    $owner = User::factory()->create();
    [$viewer, $other, $author, $outsider] = User::factory()->count(4)->create()->all();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());

    foreach ([$viewer, $other, $author] as $member) {
        $group->addMember($member, GroupRole::Member, now());
    }

    $attributes = array_filter(['id' => $id, 'group_id' => $group->id]);
    $thread = match ($type) {
        'event' => Event::factory()->create($attributes + ['organizer_id' => $owner->id]),
        'poll' => Poll::factory()->create($attributes + ['organizer_id' => $owner->id]),
        'roster' => Roster::factory()->create($attributes + ['owner_id' => $owner->id]),
    };

    return compact('thread', 'viewer', 'other', 'author', 'owner', 'outsider');
}

function unreadCountFor(TestCase $test, Event|Poll|Roster $thread, User $user): int
{
    $page = null;
    $test->actingAs($user)->get(route($thread->getMorphClass().'s.show', $thread))
        ->assertOk()
        ->assertInertia(function (Assert $assert) use (&$page) {
            $page = $assert->toArray()['props']['page']['unread_count'];
        });

    return $page;
}

function markRead(TestCase $test, Event|Poll|Roster $thread, User $user): void
{
    $test->actingAs($user)->post(route($thread->getMorphClass().'s.read', $thread))->assertRedirect();
}

function readRows(Event|Poll|Roster $thread, User $user): int
{
    return ThreadRead::query()->where('user_id', $user->id)->where('thread_type', $thread->getMorphClass())->where('thread_id', $thread->id)->count();
}

dataset('threads', ['event', 'poll', 'roster']);

it('F-20: unread counts only comments by others, all of them when never opened', function (string $type) {
    ['thread' => $thread, 'viewer' => $viewer, 'author' => $author] = unreadFixture($type);
    ['thread' => $ownOnly] = unreadFixture($type);
    (new PostComment)->handle($thread, $author, 'One');
    (new PostComment)->handle($thread, $author, 'Two');
    (new PostComment)->handle($thread, $viewer, 'Mine');
    (new PostComment)->handle($ownOnly, $viewer, 'Mine');
    $ownOnly->group->addMember($viewer, GroupRole::Member, now());

    expect(unreadCountFor($this, $thread, $viewer))->toBe(2);
    expect(unreadCountFor($this, $ownOnly, $viewer))->toBe(0);
})->with('threads');

it('F-20: unread excludes comments at or before the last-read time', function (string $type) {
    ['thread' => $thread, 'viewer' => $viewer, 'author' => $author] = unreadFixture($type);
    $readAt = now()->startOfSecond();
    ThreadRead::factory()->create(['user_id' => $viewer->id, 'thread_type' => $thread->getMorphClass(), 'thread_id' => $thread->id, 'last_read_at' => $readAt]);

    foreach ([-1, 0, 1] as $offset) {
        $this->travelTo($readAt->copy()->addSeconds($offset));
        (new PostComment)->handle($thread, $author, 'At '.$offset);
    }

    $this->travelTo($readAt->copy()->addSeconds(2));

    expect(unreadCountFor($this, $thread, $viewer))->toBe(1);
})->with('threads');

it('F-20: marking read zeroes the count, a later comment counts again, marking again keeps one row', function (string $type) {
    ['thread' => $thread, 'viewer' => $viewer, 'author' => $author] = unreadFixture($type);

    foreach (['A', 'B', 'C'] as $body) {
        (new PostComment)->handle($thread, $author, $body);
    }

    markRead($this, $thread, $viewer);
    expect(unreadCountFor($this, $thread, $viewer))->toBe(0);

    $this->travel(1)->minute();
    (new PostComment)->handle($thread, $author, 'D');
    expect(unreadCountFor($this, $thread, $viewer))->toBe(1);

    markRead($this, $thread, $viewer);
    expect(unreadCountFor($this, $thread, $viewer))->toBe(0);
    expect(readRows($thread, $viewer))->toBe(1);
})->with('threads');

it('F-20: unread is kept per person', function (string $type) {
    ['thread' => $thread, 'viewer' => $viewer, 'other' => $other, 'author' => $author] = unreadFixture($type);
    (new PostComment)->handle($thread, $author, 'A');
    (new PostComment)->handle($thread, $author, 'B');
    markRead($this, $thread, $viewer);

    $this->travel(1)->minute();
    (new PostComment)->handle($thread, $viewer, 'Mine');

    expect(unreadCountFor($this, $thread, $viewer))->toBe(0);
    expect(unreadCountFor($this, $thread, $other))->toBe(3);
})->with('threads');

it('F-20: read state is keyed by thread type and id', function () {
    $event = unreadFixture('event', 77);
    $poll = unreadFixture('poll', 77);
    $roster = unreadFixture('roster', 77);
    $viewer = $event['viewer'];

    foreach ([$poll, $roster] as $fixture) {
        $fixture['thread']->group->addMember($viewer, GroupRole::Member, now());
    }

    foreach ([$event, $poll, $roster] as $fixture) {
        (new PostComment)->handle($fixture['thread'], $fixture['author'], 'Hi');
    }

    markRead($this, $event['thread'], $viewer);

    expect(unreadCountFor($this, $event['thread'], $viewer))->toBe(0);
    expect(unreadCountFor($this, $poll['thread'], $viewer))->toBe(1);
    expect(unreadCountFor($this, $roster['thread'], $viewer))->toBe(1);
});

it('F-20: marking read is refused for someone who may not view the thread', function (string $type) {
    ['thread' => $thread, 'author' => $author, 'outsider' => $outsider] = unreadFixture($type);
    (new PostComment)->handle($thread, $author, 'Hi');

    $this->actingAs($outsider)->post(route($thread->getMorphClass().'s.read', $thread))->assertNotFound();

    expect(ThreadRead::query()->count())->toBe(0);
})->with('threads');

it('F-20: roster unread counts the list-level thread only, not item comments', function () {
    ['thread' => $roster, 'viewer' => $viewer, 'author' => $author] = unreadFixture('roster');
    $item = $roster->items()->create(['name' => 'Cake']);
    (new PostComment)->handle($roster, $author, 'List');
    (new PostComment)->handle($item, $author, 'Item one');
    (new PostComment)->handle($item, $author, 'Item two');

    expect(unreadCountFor($this, $roster, $viewer))->toBe(1);
});

it('F-20: read state is removed with its thread or user', function (string $case) {
    ['thread' => $thread, 'viewer' => $viewer, 'owner' => $owner] = unreadFixture($case === 'user' ? 'event' : $case);
    markRead($this, $thread, $viewer);
    expect(ThreadRead::query()->count())->toBe(1);

    if ($case === 'user') {
        $viewer->delete();
    } else {
        $this->actingAs($owner)->delete(route($case.'s.destroy', $thread))->assertRedirect();
    }

    expect(ThreadRead::query()->count())->toBe(0);
})->with(['event', 'poll', 'roster', 'user']);
