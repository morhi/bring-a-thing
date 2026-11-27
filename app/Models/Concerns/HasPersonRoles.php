<?php

namespace App\Models\Concerns;

use App\Models\PersonRole;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasPersonRoles
{
    /**
     * The roles saved on this item; only a topmost event or poll has any (F-35).
     *
     * @return HasMany<PersonRole, $this>
     */
    public function personRoles(): HasMany
    {
        return $this->hasMany(PersonRole::class);
    }
}
