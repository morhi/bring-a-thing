<?php

namespace App\Models;

use Database\Factories\ThreadReadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * The moment a person last opened the comment thread of an event, poll or roster (F-20).
 *
 * @property int $id
 * @property int $user_id
 * @property string $thread_type
 * @property int $thread_id
 * @property Carbon $last_read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'thread_type', 'thread_id', 'last_read_at'])]
class ThreadRead extends Model
{
    /** @use HasFactory<ThreadReadFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_read_at' => 'datetime',
        ];
    }

    /**
     * Count the thread's comments by others that are newer than the user's last visit.
     *
     * A thread the user never opened counts every comment by others.
     */
    public static function unreadCount(Event|Poll|Roster $thread, User $user): int
    {
        $lastReadAt = static::query()
            ->where('user_id', $user->getKey())
            ->where('thread_type', $thread->getMorphClass())
            ->where('thread_id', $thread->getKey())
            ->value('last_read_at');

        return $thread->comments()
            ->reorder()
            ->where('user_id', '!=', $user->getKey())
            ->when($lastReadAt !== null, fn ($query) => $query->where('created_at', '>', $lastReadAt))
            ->count();
    }

    /**
     * The person who read the thread.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The event, poll or roster whose thread was read.
     *
     * @return MorphTo<Event|Poll|Roster, $this>
     */
    public function thread(): MorphTo
    {
        /** @var MorphTo<Event|Poll|Roster, $this> $relation */
        $relation = $this->morphTo();

        return $relation;
    }
}
