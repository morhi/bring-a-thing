<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PollRowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What a poll keeps about one person's row: its place in the shared order and whether it is done (F-06).
 *
 * @property int $id
 * @property int $poll_id
 * @property int $user_id
 * @property int|null $position
 * @property CarbonImmutable|null $done_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'position', 'done_at'])]
class PollRow extends Model
{
    /** @use HasFactory<PollRowFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'done_at' => 'datetime',
        ];
    }
}
