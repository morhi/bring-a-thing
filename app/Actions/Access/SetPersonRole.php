<?php

namespace App\Actions\Access;

use App\Models\Event;
use App\Models\Poll;
use App\Models\User;

class SetPersonRole
{
    public function __construct(private ResolveTopmostAncestor $resolveTopmostAncestor) {}

    /**
     * Save or remove a person's role through any event or poll of a chain (F-35).
     *
     * The role is stored on the topmost ancestor, so everything below it shows the same one.
     */
    public function handle(Event|Poll $item, User $person, ?string $role): void
    {
        $roles = $this->resolveTopmostAncestor->handle($item)->personRoles();

        if ($role === null) {
            $roles->where('user_id', $person->getKey())->delete();

            return;
        }

        $roles->updateOrCreate(['user_id' => $person->getKey()], ['role' => $role]);
    }
}
