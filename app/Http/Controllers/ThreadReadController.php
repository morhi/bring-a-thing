<?php

namespace App\Http\Controllers;

use App\Actions\Comments\MarkThreadRead;
use App\Models\Event;
use App\Models\Poll;
use App\Models\Roster;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ThreadReadController extends Controller
{
    use AuthorizesRequests;

    /**
     * Mark the event's thread as read for the current member (F-20).
     */
    public function event(Request $request, Event $event, MarkThreadRead $markThreadRead): RedirectResponse
    {
        $this->authorize('view', $event);

        $markThreadRead->handle($event, $request->user());

        // No flash: the page marks the thread read silently in the background, a toast would only be noise.
        return back();
    }

    /**
     * Mark the poll's thread as read for the current member (F-20).
     */
    public function poll(Request $request, Poll $poll, MarkThreadRead $markThreadRead): RedirectResponse
    {
        $this->authorize('view', $poll);

        $markThreadRead->handle($poll, $request->user());

        // No flash: silent background mutation, see event().
        return back();
    }

    /**
     * Mark the roster's list-level thread as read for the current member (F-20).
     */
    public function roster(Request $request, Roster $roster, MarkThreadRead $markThreadRead): RedirectResponse
    {
        $this->authorize('view', $roster);

        $markThreadRead->handle($roster, $request->user());

        // No flash: silent background mutation, see event().
        return back();
    }
}
