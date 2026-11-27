<?php

use App\Mail\MagicLinkMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

it('F-02: a name-only account keeps the warning banner data until the added email is confirmed', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => null, 'email_verified_at' => null, 'password' => null]);
    $assertEmail = fn (string $route, ?string $email) => $this->get(route($route))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.email', $email)
            ->where('credentialHint', $email === null ? null : 'email'));

    $this->actingAs($user);
    $assertEmail('dashboard', null);
    $assertEmail('welcome', null);

    $this->patch(route('settings.email'), ['email' => 'joiner@example.com'])->assertSessionHasNoErrors();
    $assertEmail('settings.edit', null);

    $this->get(Mail::queued(MagicLinkMail::class)->sole()->url)->assertRedirect(route('settings.edit'));
    // The guard still holds the instance from before the confirmation
    $this->actingAs($user->fresh());
    $assertEmail('dashboard', 'joiner@example.com');
});

it('F-02: shares the email of an account that has one, so no warning banner shows', function () {
    $user = User::factory()->create(['email' => 'a@example.com']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.email', 'a@example.com'));
});
