<?php

namespace App\Actions\Access;

use App\Actions\Auth\FindOrCreateUserByEmail;
use App\Actions\Auth\SendMagicLink;
use App\Actions\Friends\AddFriend;
use App\Models\Event;
use App\Models\Poll;
use App\Models\User;

class SendInviteLink
{
    public function __construct(
        private readonly FindOrCreateUserByEmail $findOrCreateUser,
        private readonly GrantEntityAccess $grantAccess,
        private readonly SendMagicLink $sendMagicLink,
        private readonly AddFriend $addFriend,
    ) {}

    /**
     * Invite an email address to the event or poll and mail a login link that lands on it (F-26, F-27).
     *
     * Access starts at once, like on a group invite, so an expired login
     * link costs nothing. The public invite link is neither needed nor
     * touched. Someone who may open the item already gets no grant, so
     * leaving the group still ends their access.
     */
    public function handle(Event|Poll $entity, string $email, ?string $name, User $inviter): void
    {
        $user = $this->findOrCreateUser->handle($email, $name);
        $hasAccess = $entity instanceof Event ? $entity->admits($user) : $entity->isOpenTo($user);

        if (! $hasAccess) {
            $this->grantAccess->handle($entity, $user);
        }

        $this->sendMagicLink->handle($user, returnTo: route($entity instanceof Event ? 'events.show' : 'polls.show', $entity, false));

        if ($user->isNot($inviter)) {
            $this->addFriend->handle($inviter, $email, $name);
        }
    }
}
