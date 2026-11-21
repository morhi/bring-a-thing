<?php

namespace App\Actions\Comments;

use App\Models\Event;
use App\Models\Poll;
use App\Models\Roster;
use App\Models\ThreadRead;
use App\Models\User;

class MarkThreadRead
{
    /**
     * Record that the user has read the thread up to now (F-20).
     *
     * One row per user and thread, so marking again moves the time forward.
     */
    public function handle(Event|Poll|Roster $thread, User $user): ThreadRead
    {
        return ThreadRead::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'thread_type' => $thread->getMorphClass(), 'thread_id' => $thread->getKey()],
            ['last_read_at' => now()],
        );
    }
}
