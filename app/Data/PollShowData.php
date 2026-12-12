<?php

namespace App\Data;

use App\Actions\Access\ResolveTopmostAncestor;
use App\Enums\ParticipationStatus;
use App\Enums\PollResponseStatus;
use App\Models\Comment;
use App\Models\Event;
use App\Models\PersonRole;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollOptionNote;
use App\Models\PollResponse;
use App\Models\ThreadRead;
use App\Models\User;
use Spatie\LaravelData\Data;

class PollShowData extends Data
{
    /**
     * @param  array<int, PollRespondentData>  $respondents
     * @param  array<string, PollResponseStatus>  $own_answers
     * @param  array<int, string>  $best_option_slugs
     * @param  array<int, DashboardEventData>  $fixed_events
     * @param  array<int, CommentData>  $comments
     * @param  array<int, InviteFriendData>  $friends
     */
    public function __construct(
        public PollData $poll,
        public array $respondents,
        public int $audience_count,
        public bool $can_join_source_event,
        public array $own_answers,
        public bool $own_done,
        public array $best_option_slugs,
        public bool $show_no_counts,
        public array $fixed_events,
        public PollPermissionsData $permissions,
        public ?EntityInviteLinkData $invite_link,
        public array $comments,
        public int $unread_count,
        public int $note_max_length,
        public int $event_title_max_length,
        public int $role_max_length,
        public bool $is_own_standalone,
        public array $friends,
    ) {}

    /**
     * Build the poll page for the given user (F-06 to F-09).
     *
     * respondents holds one row per person in the poll's audience plus former
     * members whose responses stay (F-04), in the shared row order that every
     * viewer gets; the page pins the own row. own_done is the viewer's own
     * done flag, which nobody else receives (F-06).
     * On a follow-up poll the audience is everyone who may open the source
     * event, whatever their participation; anyone who left it drops out of
     * the grid and the totals (F-12). can_join_source_event asks a viewer
     * without a participation or with "pending" whether to accept the
     * source event along with their first answer, as long as they may
     * still accept it (F-11, F-12).
     * show_no_counts is set when no answers decided between options tied on
     * yes, so the grid explains the best option (F-06). Guests with a grant
     * (F-26, F-27) belong to the audience; invite_link is only set for
     * editors (F-27), who also get their friends as suggestions for mailing
     * it. comments is the poll's own thread, which everyone who
     * sees the poll may read (F-20); unread_count is the number of comments
     * by others since the viewer last opened it, all of them if never (F-20).
     * note_max_length caps the notes on options, which every respondent row
     * carries for everyone; a note alone is not an answer (F-06).
     * event_title_max_length caps the event titles entered while fixing (F-09).
     * Every respondent carries the role saved on the topmost ancestor (F-35).
     * is_own_standalone marks the polls the page "Without groups" lists (F-29).
     */
    public static function forUser(Poll $poll, User $user): self
    {
        $poll->loadMissing('group.members', 'options.responses.user', 'options.notes', 'options.event', 'event.participations', 'comments.user', 'rows');
        $pollData = PollData::fromPoll($poll, $user);
        $optionCount = $poll->options->count();

        $answersByUser = $poll->options
            ->flatMap(fn (PollOption $option) => $option->responses->map(fn (PollResponse $response) => [
                'user_id' => $response->user_id,
                'option_slug' => $option->slug,
                'status' => $response->status,
            ]))
            ->groupBy('user_id')
            ->map(fn ($answers) => $answers->pluck('status', 'option_slug')->all());
        $notesByUser = $poll->options
            ->flatMap(fn (PollOption $option) => $option->notes->map(fn (PollOptionNote $note) => [
                'user_id' => $note->user_id,
                'option_slug' => $option->slug,
                'note' => $note->note,
            ]))
            ->groupBy('user_id')
            ->map(fn ($notes) => $notes->pluck('note', 'option_slug')->all());

        $audience = $poll->audience();
        $permissions = PollPermissionsData::forUser($poll, $user);

        $roles = app(ResolveTopmostAncestor::class)->handle($poll)->personRoles()->pluck('role', 'user_id');

        $respondents = $poll->rowPeople()->toBase()
            ->map(fn (User $person) => new PollRespondentData(
                user_id: $person->id,
                name: $person->name,
                answers: $answersByUser->get($person->id, []),
                notes: $notesByUser->get($person->id, []),
                is_complete: count($answersByUser->get($person->id, [])) >= $optionCount,
                in_audience: $audience->contains('id', $person->id),
                role: $roles->get($person->id),
            ));

        return new self(
            poll: $pollData,
            respondents: $respondents->all(),
            audience_count: $audience->count(),
            can_join_source_event: self::canJoinSourceEvent($poll, $user),
            own_answers: $answersByUser->get($user->id, []),
            own_done: $poll->rows->firstWhere('user_id', $user->id)?->done_at !== null,
            best_option_slugs: $poll->bestOptions()->pluck('slug')->all(),
            show_no_counts: $poll->bestIsDecidedByNoAnswers(),
            fixed_events: DashboardEventData::rowsFor($poll->fixedEvents()->get(), $user),
            permissions: $permissions,
            invite_link: $permissions->can_manage_invite_link ? EntityInviteLinkData::fromEntity($poll) : null,
            comments: $poll->comments->map(fn (Comment $comment) => CommentData::forUser($comment->setRelation('commentable', $poll), $user))->all(),
            unread_count: ThreadRead::unreadCount($poll, $user),
            note_max_length: PollOptionNote::MAX_LENGTH,
            event_title_max_length: Event::TITLE_MAX_LENGTH,
            role_max_length: PersonRole::MAX_LENGTH,
            is_own_standalone: $poll->group_id === null && $poll->event_id === null && $poll->organizer_id === $user->id,
            friends: $permissions->can_manage_invite_link ? InviteFriendData::listFor($user) : [],
        );
    }

    /**
     * Whether the viewer may accept the follow-up poll's source event and has neither accepted nor declined it yet (F-12).
     */
    private static function canJoinSourceEvent(Poll $poll, User $user): bool
    {
        if ($poll->event === null || ! in_array($poll->event->statusOf($user), [null, ParticipationStatus::Pending], true)) {
            return false;
        }

        return $user->can('respond', $poll->event);
    }
}
