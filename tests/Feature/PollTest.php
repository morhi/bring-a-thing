<?php

use App\Enums\GroupRole;
use App\Enums\PollResponseStatus;
use App\Models\Event;
use App\Models\Group;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollResponse;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createGroupWithMembers(): array
{
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $group->addMember($member, GroupRole::Member, now());

    return [$group, $owner, $member];
}

it('creates a date-finder poll from explicit day options', function () {
    [$group, $owner] = createGroupWithMembers();

    $response = $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Dinner night',
        'type' => 'date_finder',
        'granularity' => 'day',
        // starts_at/ends_at/label sent as explicit nulls, matching what the
        // real create-poll form always submits regardless of granularity.
        'options' => [
            ['date' => '2026-10-01', 'starts_at' => null, 'ends_at' => null, 'label' => null],
            ['date' => '2026-10-02', 'starts_at' => null, 'ends_at' => null, 'label' => null],
        ],
    ]);

    $poll = Poll::query()->where('title', 'Dinner night')->firstOrFail();
    $response->assertRedirect(route('polls.show', $poll));
    $response->assertSessionHas('success', 'Poll created');
    expect($poll->organizer_id)->toBe($owner->id);
    expect($poll->group_id)->toBe($group->id);
    expect($poll->options()->count())->toBe(2);
    expect($poll->options()->first()->starts_at)->toBeNull();
});

it('creates a date-finder poll from explicit hour slots', function () {
    [$group, $owner] = createGroupWithMembers();

    $response = $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Call slots',
        'type' => 'date_finder',
        'granularity' => 'hour',
        'options' => [
            ['date' => '2026-10-01', 'starts_at' => '09:00', 'ends_at' => '10:00', 'label' => 'Morning'],
        ],
    ]);

    $response->assertRedirect();
    $poll = Poll::query()->where('title', 'Call slots')->firstOrFail();
    $option = $poll->options()->firstOrFail();
    expect($option->date)->toBeNull();
    expect($option->starts_at->format('Y-m-d H:i'))->toBe('2026-10-01 07:00');
    expect($option->ends_at->format('Y-m-d H:i'))->toBe('2026-10-01 08:00');
    expect($option->label)->toBe('Morning');
});

it('rejects an hour-granularity option whose end time is not after its start time', function () {
    [$group, $owner] = createGroupWithMembers();

    $response = $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Call slots',
        'type' => 'date_finder',
        'granularity' => 'hour',
        'options' => [
            ['date' => '2026-10-01', 'starts_at' => '10:00', 'ends_at' => '09:00'],
        ],
    ]);

    $response->assertSessionHasErrors('options.0.ends_at');
});

it('expands an attendance poll date range into one option per day', function () {
    [$group, $owner] = createGroupWithMembers();

    $response = $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Cabin week',
        'type' => 'attendance',
        'granularity' => 'day',
        'starts_on' => '2026-10-01',
        'ends_on' => '2026-10-03',
    ]);

    $response->assertRedirect();
    $poll = Poll::query()->where('title', 'Cabin week')->firstOrFail();
    expect($poll->options()->count())->toBe(3);
    expect($poll->options()->pluck('date')->map->toDateString()->all())
        ->toBe(['2026-10-01', '2026-10-02', '2026-10-03']);
});

it('creates an attendance poll with custom per-day hour slots', function () {
    [$group, $owner] = createGroupWithMembers();

    $response = $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Cabin week meals',
        'type' => 'attendance',
        'granularity' => 'hour',
        'options' => [
            ['date' => '2026-10-01', 'starts_at' => '12:00', 'ends_at' => '13:00', 'label' => 'Lunch'],
            ['date' => '2026-10-01', 'starts_at' => '18:00', 'ends_at' => '19:00', 'label' => 'Dinner'],
        ],
    ]);

    $response->assertRedirect();
    $poll = Poll::query()->where('title', 'Cabin week meals')->firstOrFail();
    expect($poll->options()->count())->toBe(2);
    expect($poll->options()->pluck('label')->all())->toBe(['Lunch', 'Dinner']);
});

it('forbids a non-member from creating a poll on a group', function () {
    [$group] = createGroupWithMembers();
    $outsider = User::factory()->create();

    $response = $this->actingAs($outsider)->post(route('polls.store', $group), [
        'title' => 'Dinner night',
        'type' => 'date_finder',
        'granularity' => 'day',
        'options' => [['date' => '2026-10-01']],
    ]);

    $response->assertForbidden();
});

it('allows a group member to view the poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    $response = $this->actingAs($member)->get(route('polls.show', $poll));

    $response->assertOk();
});

it('section 8: shows a non-member "Not found" for the poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $outsider = User::factory()->create();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    $response = $this->actingAs($outsider)->get(route('polls.show', $poll));

    $response->assertNotFound();
});

it('lets a member record and update their response to an option', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $option]), ['status' => 'yes'])
        ->assertSessionHas('success', 'Answer saved');
    expect($option->responses()->where('user_id', $member->id)->value('status'))->toBe(PollResponseStatus::Yes);

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $option]), ['status' => 'maybe', 'note' => 'depends on work']);

    expect($option->responses()->where('user_id', $member->id)->count())->toBe(1);
    expect($option->responses()->where('user_id', $member->id)->value('status'))->toBe(PollResponseStatus::Maybe);
});

it('F-06: fills only the open options of the respondent with the chosen status', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $options = PollOption::factory()->count(3)->create(['poll_id' => $poll->id]);
    $options[0]->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::No]);
    $options[1]->responses()->create(['user_id' => $owner->id, 'status' => PollResponseStatus::Yes]);

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'maybe', 'note' => 'depends on work'])
        ->assertSessionHas('success', 'Set 2 open options to Maybe');

    $statuses = $options->map(fn (PollOption $option) => $option->responses()->where('user_id', $member->id)->sole()->status);
    expect($statuses->all())->toBe([PollResponseStatus::No, PollResponseStatus::Maybe, PollResponseStatus::Maybe]);
    expect($options[1]->responses()->where('user_id', $owner->id)->value('status'))->toBe(PollResponseStatus::Yes);
});

it('F-06: reports when every option already has an answer', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    $option->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::No]);

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'yes'])
        ->assertSessionHas('error', 'Every option already has an answer');

    expect($option->responses()->where('user_id', $member->id)->value('status'))->toBe(PollResponseStatus::No);
});

it('F-06: refuses filling open options on a closed poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    $poll->close();

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'yes'])->assertSessionHasErrors('status');

    expect($option->responses()->count())->toBe(0);
});

it('F-06: refuses filling open options for someone outside the audience', function () {
    [$group, $owner] = createGroupWithMembers();
    $outsider = User::factory()->create();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);

    $this->actingAs($outsider)->post(route('polls.responses.fill-open', $poll), ['status' => 'yes'])->assertNotFound();

    expect($option->responses()->count())->toBe(0);
});

it('section 8: answers a non-member responding to an option with "Not found"', function () {
    [$group, $owner] = createGroupWithMembers();
    $outsider = User::factory()->create();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);

    $response = $this->actingAs($outsider)->post(route('polls.responses.store', [$poll, $option]), ['status' => 'yes']);

    $response->assertNotFound();
});

it('rejects a response to an option that does not belong to the given poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $otherPoll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $otherPoll->id]);

    $response = $this->actingAs($member)->post(route('polls.responses.store', [$poll, $option]), ['status' => 'yes']);

    $response->assertNotFound();
});

it('allows the organizer to rename the poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'title' => 'Old title']);

    $response = $this->actingAs($owner)->patch(route('polls.update', $poll), ['title' => 'New title']);

    $response->assertRedirect(route('polls.show', $poll));
    $response->assertSessionHas('success', 'Poll saved');
    expect($poll->fresh()->title)->toBe('New title');
});

it('allows a group admin to rename a poll they did not organize', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $group->members()->updateExistingPivot($member, ['role' => GroupRole::Admin]);
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'title' => 'Old title']);

    $response = $this->actingAs($member)->patch(route('polls.update', $poll), ['title' => 'New title']);

    $response->assertRedirect(route('polls.show', $poll));
    expect($poll->fresh()->title)->toBe('New title');
});

it('forbids a plain member from renaming the poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    $response = $this->actingAs($member)->patch(route('polls.update', $poll), ['title' => 'New title']);

    $response->assertForbidden();
});

it('allows the organizer to delete the poll, its options, and its responses', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    $option->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);

    $response = $this->actingAs($owner)->delete(route('polls.destroy', $poll));

    $response->assertRedirect(route('groups.show', $group));
    $response->assertSessionHas('success', 'Poll deleted');
    $this->assertModelMissing($poll);
    $this->assertModelMissing($option);
});

it('forbids a plain member from deleting the poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    $response = $this->actingAs($member)->delete(route('polls.destroy', $poll));

    $response->assertForbidden();
    $this->assertModelExists($poll);
});

it('lets the organizer add a day option to the poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'granularity' => 'day']);

    $response = $this->actingAs($owner)->post(route('polls.options.store', $poll), ['date' => '2026-11-01']);

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Option added');
    expect($poll->options()->count())->toBe(1);
});

it('lets the organizer add a day option when the form sends explicit null time fields', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'granularity' => 'day']);

    $response = $this->actingAs($owner)->post(route('polls.options.store', $poll), [
        'date' => '2026-11-01',
        'starts_at' => null,
        'ends_at' => null,
        'label' => null,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    expect($poll->options()->count())->toBe(1);
});

it('requires start and end times when adding an option to an hour-granularity poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'granularity' => 'hour']);

    $response = $this->actingAs($owner)->post(route('polls.options.store', $poll), ['date' => '2026-11-01']);

    $response->assertSessionHasErrors(['starts_at', 'ends_at']);
    expect($poll->options()->count())->toBe(0);
});

it('forbids a plain member from adding an option to the poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    $response = $this->actingAs($member)->post(route('polls.options.store', $poll), ['date' => '2026-11-01']);

    $response->assertForbidden();
});

it('lets the organizer remove an option and its responses', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    $option->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);

    $response = $this->actingAs($owner)->delete(route('polls.options.destroy', [$poll, $option]));

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Option removed');
    $this->assertModelMissing($option);
});

it('forbids a plain member from removing an option', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);

    $response = $this->actingAs($member)->delete(route('polls.options.destroy', [$poll, $option]));

    $response->assertForbidden();
    $this->assertModelExists($option);
});

it('rejects removing an option that does not belong to the given poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $otherPoll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $otherPoll->id]);

    $response = $this->actingAs($owner)->delete(route('polls.options.destroy', [$poll, $option]));

    $response->assertNotFound();
    $this->assertModelExists($option);
});

it('reports the option(s) with the most yes votes as best for a date-finder poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $winning = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2026-10-01']);
    $losing = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2026-10-02']);
    $winning->responses()->create(['user_id' => $owner->id, 'status' => PollResponseStatus::Yes]);
    $winning->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);
    $losing->responses()->create(['user_id' => $owner->id, 'status' => PollResponseStatus::Yes]);

    expect($poll->bestOptions()->pluck('id')->all())->toBe([$winning->id]);
});

it('F-08: a date finder poll closes by fixing dates, not by plain closing', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'date_finder']);
    PollOption::factory()->create(['poll_id' => $poll->id]);

    $response = $this->actingAs($owner)->post(route('polls.close', $poll), []);

    $response->assertSessionHasErrors(['poll' => 'A date finder poll closes by fixing dates.']);
    expect($poll->fresh()->isClosed())->toBeFalse();
});

it('F-09: rejects fixing an option that belongs to a different poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'date_finder']);
    $otherPoll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $otherPoll->id]);

    $response = $this->actingAs($owner)->post(route('polls.fix', $poll), ['options' => [$option->slug]]);

    $response->assertSessionHasErrors('options');
    expect($option->fresh()->isFixed())->toBeFalse();
});

it('F-08: closes an attendance poll without a selection', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);

    $response = $this->actingAs($owner)->post(route('polls.close', $poll), []);

    $response->assertRedirect(route('polls.show', $poll));
    $poll->refresh();
    expect($poll->isClosed())->toBeTrue();
});

it('forbids a plain member from closing the poll', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);

    $response = $this->actingAs($member)->post(route('polls.close', $poll), []);

    $response->assertForbidden();
    expect($poll->fresh()->isClosed())->toBeFalse();
});

it('allows a group admin to close and reopen a poll they did not organize', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $group->members()->updateExistingPivot($member, ['role' => GroupRole::Admin]);
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);

    $this->actingAs($member)->post(route('polls.close', $poll), [])->assertRedirect();
    expect($poll->fresh()->isClosed())->toBeTrue();

    $this->actingAs($member)->delete(route('polls.reopen', $poll))->assertRedirect(route('polls.show', $poll));
    expect($poll->fresh()->isClosed())->toBeFalse();
});

it('F-08: reopens a closed poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);
    $poll->close();

    $response = $this->actingAs($owner)->delete(route('polls.reopen', $poll));

    $response->assertSessionHas('success', 'Poll reopened');
    expect($poll->fresh()->isClosed())->toBeFalse();
});

it('rejects a response to a closed poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    $poll->close();

    $response = $this->actingAs($owner)->post(route('polls.responses.store', [$poll, $option]), ['status' => 'yes']);

    $response->assertSessionHasErrors('status');
    expect($option->responses()->count())->toBe(0);
});

it('rejects adding an option to a closed poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);
    $poll->close();

    $response = $this->actingAs($owner)->post(route('polls.options.store', $poll), ['date' => '2026-11-01']);

    $response->assertSessionHasErrors('date');
    expect($poll->options()->count())->toBe(0);
});

it('rejects removing an option from a closed poll', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);
    $option = PollOption::factory()->create(['poll_id' => $poll->id]);
    $poll->close();

    $response = $this->actingAs($owner)->delete(route('polls.options.destroy', [$poll, $option]));

    $response->assertSessionHas('error', 'This poll is closed.');
    $this->assertModelExists($option);
});

it('F-07: creates an attendance poll by day from the days picked in the option calendar', function () {
    [$group, $owner] = createGroupWithMembers();

    $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Band week',
        'type' => 'attendance',
        'granularity' => 'day',
        'options' => [['date' => '2027-08-03', 'label' => 'Arrival'], ['date' => '2027-08-05']],
    ])->assertSessionHasNoErrors();

    $poll = Poll::query()->where('title', 'Band week')->firstOrFail();
    expect($poll->options()->pluck('date')->map->toDateString()->all())->toBe(['2027-08-03', '2027-08-05'])
        ->and($poll->options()->first()->label)->toBe('Arrival');
});

it('F-08: closing from the poll page returns to the poll page', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'type' => 'attendance']);

    $this->actingAs($owner)
        ->from(route('polls.edit', $poll))
        ->post(route('polls.close', $poll))
        ->assertRedirect(route('polls.edit', $poll));
});

it('F-08: deleting a follow-up poll returns to its event', function () {
    [$group, $owner] = createGroupWithMembers();
    $event = Event::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id, 'event_id' => $event->id]);

    $this->actingAs($owner)->delete(route('polls.destroy', $poll))->assertRedirect(route('events.show', $event));
});

it('F-06: the poll pages carry the poll id for live updates and the calendar defaults', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    $this->actingAs($owner)->get(route('polls.show', $poll))
        ->assertInertia(fn (Assert $page) => $page->component('Polls/Show')->where('page.poll.id', $poll->id));

    $this->actingAs($owner)->get(route('polls.create', $group))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Polls/Create')
            ->where('form.today', now()->toDateString())
            ->where('form.default_slot_start', '19:30')
            ->where('form.default_slot_end', '22:00'));
});

it('F-08: saving the edit page removes the listed options with their answers', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $kept = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-01']);
    $removed = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-02']);
    $removed->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);

    $this->actingAs($owner)->patch(route('polls.update', $poll), [
        'title' => 'Renamed',
        'options' => [['slug' => $kept->slug, 'date' => '2027-03-01', 'label' => 'Evening']],
        'remove' => [$removed->slug],
    ])->assertSessionHasNoErrors()->assertRedirect(route('polls.show', $poll));

    $this->assertModelMissing($removed);
    expect($kept->fresh()->label)->toBe('Evening');
});

it('F-08: an organizer removes an option with answers on save and the totals stop counting them', function () {
    [$group, $owner, $member] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $kept = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-01']);
    $answered = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-02']);
    $kept->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);
    $answered->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);
    $answered->responses()->create(['user_id' => $owner->id, 'status' => PollResponseStatus::Maybe]);

    $this->actingAs($owner)->patch(route('polls.update', $poll), [
        'title' => $poll->title,
        'options' => [['slug' => $kept->slug, 'date' => '2027-03-01']],
        'remove' => [$answered->slug],
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $this->assertModelMissing($answered);
    expect(PollResponse::query()->where('poll_option_id', $answered->id)->count())->toBe(0)
        ->and(PollResponse::query()->whereIn('poll_option_id', $poll->options()->pluck('id'))->count())->toBe(1);
});

it('F-09: saving the edit page cannot remove a fixed option', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $fixed = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-01']);
    $this->actingAs($owner)->post(route('polls.fix', $poll), ['options' => [$fixed->slug]]);
    $this->actingAs($owner)->delete(route('polls.reopen', $poll));

    $this->actingAs($owner)->patch(route('polls.update', $poll), ['title' => $poll->title, 'remove' => [$fixed->slug]])
        ->assertSessionHasErrors(['remove.0' => 'A fixed option cannot be removed.']);

    $this->assertModelExists($fixed);
});

it('F-06: rejects creating a poll with the same date and time twice', function () {
    [$group, $owner] = createGroupWithMembers();

    $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Call slots',
        'type' => 'date_finder',
        'granularity' => 'hour',
        'options' => [
            ['date' => '2027-03-01', 'starts_at' => '19:00', 'ends_at' => '21:00'],
            ['date' => '2027-03-01', 'starts_at' => '19:00', 'ends_at' => '21:00'],
        ],
    ])->assertSessionHasErrors(['options.1.date' => 'This option is listed twice. Each date and time can appear only once.']);

    expect(Poll::query()->where('title', 'Call slots')->exists())->toBeFalse();
});

it('F-06: rejects saving the edit page with the same date and time twice', function () {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $option = PollOption::factory()->create(['poll_id' => $poll->id, 'date' => '2027-03-01']);

    $this->actingAs($owner)->patch(route('polls.update', $poll), [
        'title' => $poll->title,
        'options' => [
            ['slug' => $option->slug, 'date' => '2027-03-01'],
            ['date' => '2027-03-01'],
        ],
    ])->assertSessionHasErrors('options.1.date');

    expect($poll->options()->count())->toBe(1);
});

it('F-06: stores a description on create, shows it on the poll page and changes or clears it on edit', function () {
    [$group, $owner] = createGroupWithMembers();

    $this->actingAs($owner)->post(route('polls.store', $group), [
        'title' => 'Rehearsals',
        'description' => 'Pick every day you can make it.',
        'type' => 'date_finder',
        'granularity' => 'day',
        'options' => [['date' => '2026-10-01']],
    ])->assertSessionHasNoErrors();

    $poll = Poll::query()->where('title', 'Rehearsals')->firstOrFail();
    expect($poll->description)->toBe('Pick every day you can make it.');

    $this->actingAs($owner)->get(route('polls.show', $poll))
        ->assertInertia(fn (Assert $page) => $page->where('page.poll.description', 'Pick every day you can make it.'));

    $this->actingAs($owner)->patch(route('polls.update', $poll), ['title' => 'Rehearsals', 'description' => 'New text'])
        ->assertSessionHasNoErrors();
    expect($poll->fresh()->description)->toBe('New text');

    $this->actingAs($owner)->patch(route('polls.update', $poll), ['title' => 'Rehearsals', 'description' => ''])
        ->assertSessionHasNoErrors();
    expect($poll->fresh()->description)->toBeNull();

    $this->actingAs($owner)->patch(route('polls.update', $poll), ['title' => 'Rehearsals', 'description' => str_repeat('a', 5001)])
        ->assertSessionHasErrors('description');
});

it('F-08: the poll edit page counts the fixed events that survive deleting the poll', function (int $fixedCount) {
    [$group, $owner] = createGroupWithMembers();
    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $otherPoll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);
    $events = PollOption::factory()->count($fixedCount)->create(['poll_id' => $poll->id])
        ->map(fn (PollOption $option) => Event::factory()->create(['group_id' => $group->id, 'origin_poll_option_id' => $option->id]));

    if ($fixedCount > 0) {
        Event::factory()->create(['group_id' => $group->id, 'origin_poll_option_id' => PollOption::factory()->create(['poll_id' => $otherPoll->id])->id]);
    }

    $this->actingAs($owner)->get(route('polls.edit', $poll))
        ->assertInertia(fn (Assert $page) => $page->where('form.delete_counts.fixed_events', $fixedCount));

    $this->actingAs($owner)->delete(route('polls.destroy', $poll))->assertRedirect();

    $this->assertModelMissing($poll);
    $events->each(fn (Event $event) => $this->assertModelExists($event));
})->with(['no fixed event' => 0, 'two fixed events' => 2]);
