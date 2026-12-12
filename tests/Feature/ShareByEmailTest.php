<?php

use App\Enums\GroupRole;
use App\Mail\MagicLinkMail;
use App\Models\AccessGrant;
use App\Models\Event;
use App\Models\Friend;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create an event or poll of a group, organized by a plain member, with a second plain member.
 *
 * @return array{0: Event|Poll, 1: User, 2: User}
 */
function sharedByMail(string $kind, bool $withLink = true): array
{
    $organizer = User::factory()->create(['language' => 'en']);
    $member = User::factory()->create();
    $group = Group::factory()->create();
    $group->addMember($organizer, GroupRole::Member, now());
    $group->addMember($member, GroupRole::Member, now());

    $factory = $kind === 'event' ? Event::factory() : Poll::factory();
    $entity = $factory->create(['group_id' => $group->id, 'organizer_id' => $organizer->id]);

    if ($withLink) {
        $entity->enableInviteLink();
    }

    return [$entity, $organizer, $member];
}

/**
 * Give the user one friend with an email.
 */
function friendOf(User $user, string $email): User
{
    $account = User::factory()->create(['email' => $email]);
    $friend = new Friend;
    $friend->user_id = $user->id;
    $friend->friend_user_id = $account->id;
    $friend->save();

    return $account;
}

it('F-26 F-27: friend suggestions reach the share dialog for managers only', function (string $kind, bool $manages) {
    [$entity, $organizer, $member] = sharedByMail($kind);
    $user = $manages ? $organizer : $member;
    $friend = friendOf($user, 'friend@example.com');

    $this->actingAs($user)->get(route("{$kind}s.show", $entity))->assertInertia(fn (Assert $page) => $manages
        ? $page->has('page.friends', 1)->where('page.friends.0.id', $friend->id)
        : $page->has('page.friends', 0));
})->with(['event', 'poll'])->with(['organizer' => true, 'plain member' => false]);

it('F-26 F-27: an emailed invite gives access right away, without group membership', function (string $kind) {
    Mail::fake();
    [$entity, $organizer] = sharedByMail($kind);
    $token = $entity->invite_token;
    $members = GroupMember::query()->count();

    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => 'new@example.com']]])
        ->assertRedirect()
        ->assertSessionHas('success', '1 invitation sent');

    $recipient = User::query()->where('email', 'new@example.com')->sole();
    Mail::assertQueuedCount(1);
    Mail::assertQueued(MagicLinkMail::class, fn (MagicLinkMail $mail) => $mail->hasTo('new@example.com') && ! str_contains($mail->url, 'join_'));
    expect($entity->fresh()->invite_token)->toBe($token)
        ->and($entity->accessGrants()->where('user_id', $recipient->id)->count())->toBe(1)
        ->and(GroupMember::query()->count())->toBe($members)
        ->and($organizer->friends()->where('friend_user_id', $recipient->id)->exists())->toBeTrue();
    $this->actingAs($recipient)->get(route("{$kind}s.show", $entity))->assertOk();
})->with(['event', 'poll']);

it('F-26 F-27: inviting twice grants once, and someone with access gets no grant', function (string $kind) {
    Mail::fake();
    [$entity, $organizer, $member] = sharedByMail($kind);
    $send = fn () => $this->actingAs($organizer)->post(route("{$kind}s.invite-link.send", $entity), [
        'invites' => [['email' => 'new@example.com'], ['email' => $member->email]],
    ]);

    $send();
    $send()->assertSessionHas('success', '2 invitations sent');

    $recipient = User::query()->where('email', 'new@example.com')->sole();
    expect(AccessGrant::query()->pluck('user_id')->all())->toBe([$recipient->id]);
    Mail::assertQueuedCount(4);
})->with(['event', 'poll']);

it('F-26 F-27: the mail to someone with access lands on the item and grants nothing', function (string $kind) {
    Mail::fake();
    [$entity, $organizer, $member] = sharedByMail($kind);
    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => $member->email]]]);
    $url = Mail::queued(MagicLinkMail::class)->sole()->url;
    auth()->logout();

    $this->get($url)->assertRedirect(route("{$kind}s.show", $entity));

    $this->assertAuthenticatedAs($member);
    expect(AccessGrant::query()->count())->toBe(0);
})->with(['event', 'poll']);

it('F-27: an emailed invite brings back a person who withdrew from the poll', function () {
    Mail::fake();
    [$poll, $organizer, $member] = sharedByMail('poll');
    $poll->withdrawals()->create(['user_id' => $member->id]);

    $this->actingAs($organizer)
        ->post(route('polls.invite-link.send', $poll), ['invites' => [['email' => $member->email]]]);

    $this->actingAs($member)->get(route('polls.show', $poll))->assertOk();
});

it('F-26 F-27: following the mailed link lands on the item', function (string $kind) {
    Mail::fake();
    [$entity, $organizer] = sharedByMail($kind);
    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => 'new@example.com']]]);
    $url = Mail::queued(MagicLinkMail::class)->sole()->url;
    auth()->logout();

    $this->get($url)->assertRedirect(route("{$kind}s.show", $entity));

    $this->assertAuthenticatedAs(User::query()->where('email', 'new@example.com')->sole());
    $this->get(route("{$kind}s.show", $entity))->assertOk();
})->with(['event', 'poll']);

it('F-26 F-27: a fresh login after the mailed link expired still opens the item', function (string $kind) {
    Mail::fake();
    [$entity, $organizer] = sharedByMail($kind);
    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => 'new@example.com']]]);
    $expired = Mail::queued(MagicLinkMail::class)->sole()->url;
    auth()->logout();
    $this->travel(31)->minutes();

    $this->get($expired)->assertRedirect(route('welcome'));
    $this->assertGuest();

    Mail::fake();
    $this->post(route('magic-link.store'), ['email' => 'new@example.com', 'name' => 'New']);
    $this->get(Mail::queued(MagicLinkMail::class)->sole()->url);

    $this->get(route("{$kind}s.show", $entity))->assertOk();
})->with(['event', 'poll']);

it('F-26 F-27: every recipient gets their own mail', function () {
    Mail::fake();
    [$event, $organizer] = sharedByMail('event');
    friendOf($organizer, 'friend@example.com');

    $this->actingAs($organizer)
        ->post(route('events.invite-link.send', $event), ['invites' => [
            ['email' => 'friend@example.com', 'name' => 'Fred'],
            ['email' => 'typed@example.com'],
        ]])
        ->assertSessionHas('success', '2 invitations sent');

    $mails = Mail::queued(MagicLinkMail::class);
    expect($mails)->toHaveCount(2)
        ->and($mails->map(fn (MagicLinkMail $mail) => array_column($mail->to, 'address'))->all())->toBe([['friend@example.com'], ['typed@example.com']])
        ->and($mails->every(fn (MagicLinkMail $mail) => $mail->cc === [] && $mail->bcc === []))->toBeTrue();
});

it('F-26 F-27: the invite mail uses the recipient\'s language, else the sender\'s', function (?array $account, string $locale) {
    Mail::fake();
    [$event, $organizer] = sharedByMail('event');

    if ($account !== null) {
        User::factory()->create(['email' => 'to@example.com', ...$account]);
    }

    $this->actingAs($organizer)
        ->post(route('events.invite-link.send', $event), ['invites' => [['email' => 'to@example.com']]]);

    Mail::assertQueued(MagicLinkMail::class, fn (MagicLinkMail $mail) => $mail->locale === $locale);
})->with([
    'German account' => [['language' => 'de'], 'de'],
    'account without language' => [['language' => null], 'en'],
    'no account' => [null, 'en'],
]);

it('F-26 F-27: invalid recipients send nothing', function (array $payload, string $errorKey) {
    Mail::fake();
    [$event, $organizer] = sharedByMail('event');
    $users = User::query()->count();

    $this->actingAs($organizer)
        ->post(route('events.invite-link.send', $event), $payload)
        ->assertSessionHasErrors($errorKey);

    expect(User::query()->count())->toBe($users);
    Mail::assertNothingQueued();
})->with([
    'missing' => [[], 'invites'],
    'empty' => [['invites' => []], 'invites'],
    'one invalid address' => [['invites' => [['email' => 'ok@example.com'], ['email' => 'nope']]], 'invites.1.email'],
    'same address twice' => [['invites' => [['email' => 'a@example.com'], ['email' => 'A@example.com']]], 'invites.0.email'],
    'too many' => [['invites' => array_map(fn (int $i) => ['email' => "p{$i}@example.com"], range(1, 51))], 'invites'],
]);

it('F-26 F-27: inviting by email creates no invite link', function (string $kind) {
    Mail::fake();
    [$entity, $organizer] = sharedByMail($kind, withLink: false);

    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => 'new@example.com']]]);

    expect($entity->fresh()->invite_token)->toBeNull()
        ->and($entity->accessGrants()->count())->toBe(1);
    Mail::assertQueued(MagicLinkMail::class, fn (MagicLinkMail $mail) => ! str_contains($mail->url, 'join_'));
})->with(['event', 'poll']);

it('F-26 F-27: inviting to a standalone item gives access to it and no group', function (string $kind) {
    Mail::fake();
    $organizer = User::factory()->create();
    $factory = $kind === 'event' ? Event::factory() : Poll::factory();
    $entity = $factory->create(['group_id' => null, 'organizer_id' => $organizer->id]);

    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => 'new@example.com']]]);

    $recipient = User::query()->where('email', 'new@example.com')->sole();
    expect(AccessGrant::query()->count())->toBe(1)
        ->and(GroupMember::query()->count())->toBe(0);
    $this->actingAs($recipient)->get(route("{$kind}s.show", $entity))->assertOk();
})->with(['event', 'poll']);

it('F-26 F-27: inviting to a child item gives access to its topmost ancestor too', function (string $kind) {
    Mail::fake();
    [$parent, $organizer] = sharedByMail('event', withLink: false);
    $child = $kind === 'event'
        ? Event::factory()->create(['group_id' => $parent->group_id, 'organizer_id' => $organizer->id, 'parent_event_id' => $parent->id])
        : Poll::factory()->create(['group_id' => $parent->group_id, 'organizer_id' => $organizer->id, 'event_id' => $parent->id]);

    $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $child), ['invites' => [['email' => 'new@example.com']]]);

    $recipient = User::query()->where('email', 'new@example.com')->sole();
    expect($parent->accessGrants()->where('user_id', $recipient->id)->exists())->toBeTrue()
        ->and($child->accessGrants()->where('user_id', $recipient->id)->exists())->toBeTrue();
    $this->actingAs($recipient)->get(route('events.show', $parent))->assertOk();
    $this->get(route("{$kind}s.show", $child))->assertOk();
})->with(['child event' => 'event', 'follow-up poll' => 'poll']);

it('F-26 F-27: only people who may manage the invite link can mail it', function (string $kind, string $role) {
    Mail::fake();
    [$entity, , $member] = sharedByMail($kind, withLink: false);
    $payload = ['invites' => [['email' => 'new@example.com']]];

    if ($role !== 'anonymous') {
        $user = $role === 'member' ? $member : User::factory()->create();

        if ($role === 'link guest') {
            grantOn($entity, $user);
        }

        $this->actingAs($user);
    }

    $response = $this->post(route("{$kind}s.invite-link.send", $entity), $payload);

    $role === 'anonymous' ? $response->assertRedirect(route('login')) : $response->assertForbidden();
    expect($entity->fresh()->invite_token)->toBeNull();
    Mail::assertNothingQueued();
})->with(['event', 'poll'])->with(['member', 'link guest', 'outsider', 'anonymous']);

it('F-26 F-27: mailing the invite link is limited to six requests per minute', function (string $kind) {
    Mail::fake();
    [$entity, $organizer] = sharedByMail($kind);
    $send = fn () => $this->actingAs($organizer)
        ->post(route("{$kind}s.invite-link.send", $entity), ['invites' => [['email' => 'new@example.com']]]);

    foreach (range(1, 6) as $attempt) {
        $send()->assertRedirect();
    }

    $send()->assertTooManyRequests();
    Mail::assertQueuedCount(6);
})->with(['event', 'poll']);
