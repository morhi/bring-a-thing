<?php

use App\Actions\Auth\SendMagicLink;
use App\Mail\MagicLinkMail;
use App\Models\Roster;
use App\Models\RosterItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

it('F-01: creates a shadow user and sends a magic link when requesting a link for a new email with a name', function () {
    Mail::fake();

    $response = $this->post(route('magic-link.store'), ['name' => 'New Person', 'email' => 'new@example.com']);

    $response->assertRedirect();
    $this->assertDatabaseHas('users', [
        'email' => 'new@example.com',
        'name' => 'New Person',
        'password' => null,
    ]);
    Mail::assertQueued(MagicLinkMail::class);
});

it('requires a name when requesting a magic link for a new email', function () {
    $response = $this->post(route('magic-link.store'), ['email' => 'new@example.com']);

    $response->assertInvalid('name');
});

it('reuses the existing user when requesting a magic link for a known email with a name, without needing a name', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'known@example.com']);

    $response = $this->post(route('magic-link.store'), ['email' => 'known@example.com']);

    $response->assertValid('name');
    expect(User::query()->where('email', 'known@example.com')->count())->toBe(1);
    Mail::assertQueued(MagicLinkMail::class, fn ($mail) => $mail->hasTo($user->email));
});

it('backfills a name for an existing nameless shadow account requesting a magic link', function () {
    Mail::fake();
    $user = User::factory()->shadow()->create(['email' => 'shadow@example.com']);

    $response = $this->post(route('magic-link.store'), ['name' => 'Shadow Person', 'email' => 'shadow@example.com']);

    $response->assertRedirect();
    expect($user->fresh()->name)->toBe('Shadow Person');
});

it('rejects a magic link request with an invalid email', function () {
    $response = $this->post(route('magic-link.store'), ['name' => 'Someone', 'email' => 'not-an-email']);

    $response->assertInvalid('email');
});

it('F-01: logs in the user when visiting a valid signed magic link', function () {
    $user = User::factory()->create();

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id]);

    $response = $this->get($url);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    $this->assertNotNull($user->fresh()->remember_token);
    $response->assertCookie(Auth::guard()->getRecallerName());
});

it('F-01: rejects an expired magic link', function () {
    $user = User::factory()->create();

    $url = URL::temporarySignedRoute('login.consume', now()->subMinute(), ['user' => $user->id]);

    $response = $this->get($url);

    // Section 8: the start page shows the note with "Request new link" instead of a bare 403.
    $response->assertRedirect(route('welcome'))->assertSessionHas('login_link_error', 'expired');
    $this->assertGuest();
});

it('F-01: rejects a tampered magic link', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id]);
    $tamperedUrl = str_replace((string) $user->id, (string) $other->id, $url);

    $response = $this->get($tamperedUrl);

    $response->assertRedirect(route('welcome'))->assertSessionHas('login_link_error', 'invalid');
    $this->assertGuest();
});

it('reports that a name is needed for an unknown email', function () {
    $response = $this->getJson(route('magic-link.needs-name', ['email' => 'new@example.com']));

    $response->assertOk()->assertJson(['needsName' => true]);
});

it('reports that a name is needed for an existing nameless shadow account', function () {
    User::factory()->shadow()->create(['email' => 'shadow@example.com']);

    $response = $this->getJson(route('magic-link.needs-name', ['email' => 'shadow@example.com']));

    $response->assertOk()->assertJson(['needsName' => true]);
});

it('reports that a name is not needed for an existing user with a name', function () {
    $user = User::factory()->create(['email' => 'known@example.com']);

    $response = $this->getJson(route('magic-link.needs-name', ['email' => $user->email]));

    $response->assertOk()->assertJson(['needsName' => false]);
});

it('reports that a password is needed for an account that has one set', function () {
    $user = User::factory()->create(['email' => 'has-password@example.com']);

    $response = $this->getJson(route('magic-link.needs-name', ['email' => $user->email]));

    $response->assertOk()->assertJson(['hasPassword' => true]);
});

it('F-01: reports that no password is needed for a shadow account without one', function () {
    $user = User::factory()->shadow()->create(['email' => 'no-password@example.com']);

    $response = $this->getJson(route('magic-link.needs-name', ['email' => $user->email]));

    $response->assertOk()->assertJson(['hasPassword' => false]);
});

it('reports that no password is needed for an unknown email', function () {
    $response = $this->getJson(route('magic-link.needs-name', ['email' => 'unknown@example.com']));

    $response->assertOk()->assertJson(['hasPassword' => false]);
});

it('creates a first standalone roster when a roster name is submitted with the onboarding request', function () {
    Mail::fake();

    $response = $this->post(route('magic-link.store'), [
        'name' => 'New Person',
        'email' => 'onboarding@example.com',
        'roster_name' => 'Sunday Potluck',
    ]);

    $response->assertRedirect();
    $user = User::query()->where('email', 'onboarding@example.com')->firstOrFail();
    $this->assertDatabaseHas('rosters', [
        'title' => 'Sunday Potluck',
        'owner_id' => $user->id,
    ]);
});

it('does not create a roster when no roster name is submitted', function () {
    Mail::fake();

    $this->post(route('magic-link.store'), ['name' => 'New Person', 'email' => 'no-roster@example.com']);

    $user = User::query()->where('email', 'no-roster@example.com')->firstOrFail();
    expect(Roster::query()->where('owner_id', $user->id)->exists())->toBeFalse();
});

it('lands on the onboarding roster when the magic link carries one owned by the user', function () {
    $user = User::factory()->create();
    $roster = Roster::factory()->for($user, 'owner')->create();

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id, 'roster' => $roster->id]);

    $response = $this->get($url);

    $response->assertRedirect(route('rosters.show', $roster));
    $this->assertAuthenticatedAs($user);
});

it('falls back to the dashboard when the magic link roster is not owned by the user', function () {
    $user = User::factory()->create();
    $otherOwner = User::factory()->create();
    $roster = Roster::factory()->for($otherOwner, 'owner')->create();

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id, 'roster' => $roster->id]);

    $response = $this->get($url);

    $response->assertRedirect(route('dashboard'));
});

it('stashes a pending claim submitted from the shared-list login dialog and completes it once the link is followed', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);
    $roster->enableSharing();
    $item = RosterItem::factory()->create(['roster_id' => $roster->id, 'quantity' => null]);

    $this->from(route('shared-rosters.show', $roster->share_token))->post(route('magic-link.store'), [
        'name' => 'New Person',
        'email' => 'dialog-claimer@example.com',
        'pending_claim_roster_token' => $roster->share_token,
        'pending_claim_item_id' => $item->id,
    ])->assertRedirect(route('shared-rosters.show', $roster->share_token));

    $user = User::query()->where('email', 'dialog-claimer@example.com')->firstOrFail();

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id]);
    $response = $this->get($url);

    $response->assertRedirect(route('shared-rosters.show', $roster->share_token));
    $this->assertDatabaseHas('roster_item_claims', ['roster_item_id' => $item->id, 'user_id' => $user->id]);
});

it('returns a guest to the shared list after login with no claim to complete', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id, 'members_can_add_items' => true]);
    $roster->enableSharing();

    $this->from(route('shared-rosters.show', $roster->share_token))->post(route('magic-link.store'), [
        'name' => 'New Person',
        'email' => 'add-thing-guest@example.com',
        'pending_claim_roster_token' => $roster->share_token,
    ])->assertRedirect(route('shared-rosters.show', $roster->share_token));

    $user = User::query()->where('email', 'add-thing-guest@example.com')->firstOrFail();

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id]);
    $response = $this->get($url);

    $response->assertRedirect(route('shared-rosters.show', $roster->share_token));
});

it('completes a pending shared-list claim started before login', function () {
    $owner = User::factory()->create();
    $user = User::factory()->create();
    $roster = Roster::factory()->create(['owner_id' => $owner->id]);
    $roster->enableSharing();
    $item = RosterItem::factory()->create(['roster_id' => $roster->id, 'quantity' => null]);

    $this->withSession(['pending_shared_claim' => [
        'roster_token' => $roster->share_token,
        'item_id' => $item->id,
        'quantity' => null,
    ]]);

    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id]);

    $response = $this->get($url);

    $response->assertRedirect(route('shared-rosters.show', $roster->share_token));
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('roster_item_claims', ['roster_item_id' => $item->id, 'user_id' => $user->id]);
});

it('F-01: shows the expired login link note with a new link offer on the start page', function () {
    $user = User::factory()->create();
    $url = URL::temporarySignedRoute('login.consume', now()->subMinute(), ['user' => $user->id]);

    $this->followingRedirects()
        ->get($url)
        ->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->where('welcome.login_link_error', 'expired')
            ->where('welcome.link_expires_in_minutes', SendMagicLink::EXPIRES_IN_MINUTES));
    $this->assertGuest();
});

it('F-01: shows no login link note on a normal visit to the start page', function () {
    $this->get(route('welcome'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Welcome')->where('welcome.login_link_error', null));
});

it('F-01: returns to the page a guest was bounced from after a password login', function () {
    $user = User::factory()->create(['password' => 'correct-password']);

    $this->get('/events/some-event')->assertRedirect(route('login'));

    $this->post(route('login.password'), ['email' => $user->email, 'password' => 'correct-password'])
        ->assertRedirect(url('/events/some-event'));
});

it('F-01: returns to the page a guest was bounced from after using a login link, even in another browser', function () {
    Mail::fake();
    $user = User::factory()->create();

    $this->get('/events/some-event?tab=chat');
    $this->post(route('magic-link.store'), ['email' => $user->email]);

    $url = null;
    Mail::assertQueued(MagicLinkMail::class, function (MagicLinkMail $mail) use (&$url) {
        $url = $mail->url;

        return true;
    });

    $this->flushSession();

    $this->get($url)->assertRedirect('/events/some-event?tab=chat');
    $this->assertAuthenticatedAs($user);
});

it('F-01: ignores a return target that points to another site', function () {
    $user = User::factory()->create();
    $url = URL::temporarySignedRoute('login.consume', now()->addMinutes(30), ['user' => $user->id, 'return_to' => '//evil.example/x']);

    $this->get($url)->assertRedirect(route('dashboard'));
});
