<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A respondent's note on a poll option, with or without an answer there (F-06).
 *
 * Kept apart from PollResponse so a note alone never counts as an answer.
 *
 * @property int $id
 * @property int $poll_option_id
 * @property int $user_id
 * @property string $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'note'])]
class PollOptionNote extends Model
{
    /**
     * The longest note a respondent can add to an option (F-06).
     */
    public const int MAX_LENGTH = 200;

    /**
     * The option this note is on.
     *
     * @return BelongsTo<PollOption, $this>
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(PollOption::class, 'poll_option_id');
    }

    /**
     * The member who wrote this note.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
