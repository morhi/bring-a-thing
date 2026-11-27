<?php

use App\Actions\Polls\FillOpenOptions;
use App\Actions\Polls\SaveAnswer;
use App\Actions\Polls\SaveNote;
use App\Enums\GroupRole;
use App\Enums\PollResponseStatus;
use App\Models\Group;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Create a group with an owner and a member, plus an open poll by the owner with three options.
 *
 * @return array{0: User, 1: User, 2: Poll, 3: PollOption, 4: PollOption, 5: PollOption}
 */
function maybePoll(): array
{
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = Group::factory()->create(['owner_id' => $owner->id]);
    $group->addMember($owner, GroupRole::Owner, now());
    $group->addMember($member, GroupRole::Member, now());

    $poll = Poll::factory()->create(['group_id' => $group->id, 'organizer_id' => $owner->id]);

    return [$owner, $member, $poll, ...PollOption::factory()->count(3)->create(['poll_id' => $poll->id])->all()];
}

function answerIn(PollOption $option, User $person): ?PollResponseStatus
{
    return $option->responses()->where('user_id', $person->id)->first()?->status;
}

function noteIn(PollOption $option, User $person): ?string
{
    return $option->notes()->where('user_id', $person->id)->value('note');
}

it('F-06: a maybe without a note is refused and the previous answer stays', function (array $payload) {
    [, $member, $poll, $first] = maybePoll();
    $first->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $first]), ['status' => 'maybe', ...$payload])
        ->assertSessionHasErrors('note');

    expect(answerIn($first, $member))->toBe(PollResponseStatus::Yes)
        ->and(noteIn($first, $member))->toBeNull();
})->with([
    'no note' => [[]],
    'empty note' => [['note' => '']],
    'blank note' => [['note' => '   ']],
    'note of 201 characters' => [['note' => str_repeat('a', 201)]],
]);

it('F-06: a maybe is saved together with its note, which replaces the own earlier one', function (?string $earlier) {
    [, $member, $poll, $first] = maybePoll();

    if ($earlier !== null) {
        $first->notes()->create(['user_id' => $member->id, 'note' => $earlier]);
    }

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $first]), ['status' => 'maybe', 'note' => 'depends on my shift'])
        ->assertSessionHasNoErrors();

    expect(answerIn($first, $member))->toBe(PollResponseStatus::Maybe)
        ->and(noteIn($first, $member))->toBe('depends on my shift');
})->with(['first note' => [null], 'existing note' => ['evenings only']]);

it('F-06: an existing maybe without a note stays until it is saved again, which needs a note', function () {
    [, $member, $poll, $first, $second] = maybePoll();
    $first->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Maybe]);

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $second]), ['status' => 'yes'])
        ->assertSessionHasNoErrors();
    $this->actingAs($member)->get(route('polls.show', $poll))
        ->assertInertia(fn (Assert $page) => $page->where("page.own_answers.{$first->slug}", 'maybe'));

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $first]), ['status' => 'maybe'])
        ->assertSessionHasErrors('note');

    expect(answerIn($first, $member))->toBe(PollResponseStatus::Maybe);
});

it('F-06: the note of a maybe answer can be changed and only be removed after the answer changes', function () {
    [, $member, $poll, $first] = maybePoll();
    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $first]), ['status' => 'maybe', 'note' => 'depends on my shift']);

    $this->actingAs($member)->put(route('polls.responses.note', [$poll, $first]), ['note' => ''])
        ->assertSessionHasErrors('note');
    expect(noteIn($first, $member))->toBe('depends on my shift');

    $this->actingAs($member)->put(route('polls.responses.note', [$poll, $first]), ['note' => 'ask me on Monday'])
        ->assertSessionHasNoErrors();
    expect(noteIn($first, $member))->toBe('ask me on Monday');

    $this->actingAs($member)->post(route('polls.responses.store', [$poll, $first]), ['status' => 'no'])->assertSessionHasNoErrors();
    $this->actingAs($member)->put(route('polls.responses.note', [$poll, $first]), ['note' => ''])
        ->assertSessionHas('success', 'Note removed');
    expect(noteIn($first, $member))->toBeNull();
});

it('F-06: "Edit answers" needs a note for maybe and saves it as that person\'s note', function () {
    [$owner, $member, $poll, $first] = maybePoll();
    $route = route('polls.responses.store-for', [$poll, $first, $member]);
    // The editor's own note on the option does not count for the other person
    $first->notes()->create(['user_id' => $owner->id, 'note' => 'my own']);

    $this->actingAs($owner)->post($route, ['status' => 'maybe'])->assertSessionHasErrors('note');
    expect(answerIn($first, $member))->toBeNull();

    $this->actingAs($owner)->post($route, ['status' => 'maybe', 'note' => 'told me on the phone'])->assertSessionHasNoErrors();

    expect(answerIn($first, $member))->toBe(PollResponseStatus::Maybe)
        ->and(noteIn($first, $member))->toBe('told me on the phone')
        ->and(noteIn($first, $owner))->toBe('my own');
});

it('F-06: "Edit answers" keeps the note a person already has', function () {
    [$owner, $member, $poll, $first] = maybePoll();
    $first->notes()->create(['user_id' => $member->id, 'note' => 'evenings only']);
    $route = route('polls.responses.store-for', [$poll, $first, $member]);

    $this->actingAs($owner)->post($route, ['status' => 'maybe', 'note' => 'words of the editor'])->assertSessionHasNoErrors();

    expect(answerIn($first, $member))->toBe(PollResponseStatus::Maybe)
        ->and(noteIn($first, $member))->toBe('evenings only');
});

it('F-06: "Fill open" with maybe needs a note and puts it on every filled option without one', function () {
    [, $member, $poll, $first, $second, $third] = maybePoll();
    $first->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::No]);
    $second->notes()->create(['user_id' => $member->id, 'note' => 'evenings only']);

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'maybe'])
        ->assertSessionHasErrors('note');
    expect(answerIn($second, $member))->toBeNull()
        ->and(answerIn($third, $member))->toBeNull();

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'maybe', 'note' => 'waiting for the roster'])
        ->assertSessionHasNoErrors();

    expect([answerIn($first, $member), answerIn($second, $member), answerIn($third, $member)])
        ->toBe([PollResponseStatus::No, PollResponseStatus::Maybe, PollResponseStatus::Maybe])
        ->and([noteIn($first, $member), noteIn($second, $member), noteIn($third, $member)])
        ->toBe([null, 'evenings only', 'waiting for the roster']);
});

it('F-06: "Fill open" with maybe needs no note when every open option has one', function () {
    [, $member, $poll, $first, $second, $third] = maybePoll();
    $first->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Yes]);
    collect([$second, $third])->each(fn (PollOption $option) => $option->notes()->create(['user_id' => $member->id, 'note' => 'evenings only']));

    $this->actingAs($member)->post(route('polls.responses.fill-open', $poll), ['status' => 'maybe'])
        ->assertSessionHasNoErrors();

    expect(answerIn($second, $member))->toBe(PollResponseStatus::Maybe)
        ->and(answerIn($third, $member))->toBe(PollResponseStatus::Maybe);
});

it('F-06: the note rule holds at write time, after a parallel request changed what was there', function (Closure $write) {
    [, $member, $poll, $first, $second] = maybePoll();
    // The state a request saw is gone: the note on the first option was removed, and the second one now has a maybe
    $second->responses()->create(['user_id' => $member->id, 'status' => PollResponseStatus::Maybe]);
    $second->notes()->create(['user_id' => $member->id, 'note' => 'evenings only']);

    expect(fn () => $write($poll, $first, $second, $member))->toThrow(ValidationException::class);

    expect($poll->options()->whereHas('responses')->pluck('id')->all())->toBe([$second->id])
        ->and(noteIn($second, $member))->toBe('evenings only');
})->with([
    'answer' => [fn (Poll $poll, PollOption $first, PollOption $second, User $member) => app(SaveAnswer::class)->handle($first, $member, PollResponseStatus::Maybe, null, true)],
    'fill open' => [fn (Poll $poll, PollOption $first, PollOption $second, User $member) => app(FillOpenOptions::class)->handle($poll, $member, PollResponseStatus::Maybe)],
    'note removal' => [fn (Poll $poll, PollOption $first, PollOption $second, User $member) => app(SaveNote::class)->handle($second, $member, '')],
]);
