<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What a person does, saved on a topmost event or poll and shown on everything below it (F-35).
 *
 * @property int $id
 * @property int|null $event_id
 * @property int|null $poll_id
 * @property int $user_id
 * @property string $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'role'])]
class PersonRole extends Model
{
    public const int MAX_LENGTH = 50;
}
