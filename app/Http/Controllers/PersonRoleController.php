<?php

namespace App\Http\Controllers;

use App\Actions\Access\SetPersonRole;
use App\Events\EventUpdated;
use App\Events\PollChanged;
use App\Http\Requests\Access\SetPersonRoleRequest;
use App\Models\Event;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class PersonRoleController extends Controller
{
    /**
     * Save a person's role from the poll page (F-35).
     */
    public function updateForPoll(SetPersonRoleRequest $request, Poll $poll, User $member, SetPersonRole $setPersonRole): RedirectResponse
    {
        $setPersonRole->handle($poll, $member, $request->validated('role'));

        PollChanged::dispatch($poll->id);

        return back(fallback: route('polls.show', $poll))->with('success', __('ui.role.saved'));
    }

    /**
     * Save a person's role from the event page (F-35).
     */
    public function updateForEvent(SetPersonRoleRequest $request, Event $event, User $member, SetPersonRole $setPersonRole): RedirectResponse
    {
        $setPersonRole->handle($event, $member, $request->validated('role'));

        EventUpdated::dispatch($event->id);

        return back(fallback: route('events.show', $event))->with('success', __('ui.role.saved'));
    }
}
