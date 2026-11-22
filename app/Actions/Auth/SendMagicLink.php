<?php

namespace App\Actions\Auth;

use App\Mail\MagicLinkMail;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendMagicLink
{
    /**
     * Minutes a magic link stays valid after being issued.
     */
    public const EXPIRES_IN_MINUTES = 30;

    /**
     * Build a signed login link for the user and queue it for delivery.
     *
     * When a roster is passed (e.g. the one created during onboarding), the
     * link carries it along so the login can land the user there directly
     * instead of the dashboard. A group passed from a closed invite link
     * (F-04) carries its invite token, so following the link joins the group.
     * An event or poll passed from its invite link (F-26, F-27) carries its
     * token the same way, so following the link grants access to it.
     * A path passed as `$returnTo` is the page the guest was bounced from;
     * the login lands there when nothing above applies.
     * Accounts without an email (name-only joiners) receive nothing.
     */
    public function handle(User $user, ?Roster $landOnRoster = null, ?Group $joinGroup = null, Event|Poll|null $grantAccessTo = null, ?string $returnTo = null): void
    {
        if ($user->email === null) {
            return;
        }

        $url = URL::temporarySignedRoute(
            'login.consume',
            now()->addMinutes(self::EXPIRES_IN_MINUTES),
            array_filter([
                'user' => $user->getKey(),
                'roster' => $landOnRoster?->getKey(),
                'join' => $joinGroup?->invite_token,
                'join_event' => $grantAccessTo instanceof Event ? $grantAccessTo->invite_token : null,
                'join_poll' => $grantAccessTo instanceof Poll ? $grantAccessTo->invite_token : null,
                'return_to' => $returnTo,
            ]),
        );

        Mail::to($user)->locale($user->language ?? app()->getLocale())->queue(new MagicLinkMail($url, self::EXPIRES_IN_MINUTES));
    }
}
