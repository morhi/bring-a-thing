<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\CalendarFeedSettingsController;
use App\Http\Controllers\CredentialHintController;
use App\Http\Controllers\CustomFieldController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevComponentsController;
use App\Http\Controllers\EntityJoinController;
use App\Http\Controllers\EventCommentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventFollowUpPollController;
use App\Http\Controllers\EventInviteLinkController;
use App\Http\Controllers\EventParticipationController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupInviteLinkController;
use App\Http\Controllers\GroupJoinController;
use App\Http\Controllers\GroupMembershipRequestController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ListsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PersonRoleController;
use App\Http\Controllers\PollCommentController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PollInviteLinkController;
use App\Http\Controllers\PollOptionController;
use App\Http\Controllers\PollResponseController;
use App\Http\Controllers\PollRowController;
use App\Http\Controllers\PollsController;
use App\Http\Controllers\RosterCommentController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\RosterItemClaimController;
use App\Http\Controllers\RosterItemCommentController;
use App\Http\Controllers\RosterItemController;
use App\Http\Controllers\RosterSharingController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SharedRosterClaimController;
use App\Http\Controllers\SharedRosterController;
use App\Http\Controllers\SharedRosterItemController;
use App\Http\Controllers\ThreadReadController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\WithoutGroupController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('welcome');

// Public legal pages, reachable from the footer without an account.
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/legal-notice', [LegalController::class, 'notice'])->name('legal-notice');

// No standalone login page: the welcome page's hero form is the single
// entry point. This name only exists because Laravel's auth middleware
// bounces guests to route('login') by convention; GET-only so it doesn't
// shadow the POST /login endpoints below.
Route::get('/login', fn () => redirect()->route('welcome'))->name('login');

// Language switch is open to guests (start page); logged-in accounts persist it.
Route::patch('/language', [LanguageController::class, 'update'])->name('language.update');

Route::middleware('guest')->group(function () {
    Route::post('/login', [MagicLinkController::class, 'store'])->name('magic-link.store');
    Route::post('/login/password', [AuthenticatedSessionController::class, 'store'])->name('login.password');
    Route::get('/login/needs-name', [MagicLinkController::class, 'needsName'])->name('magic-link.needs-name');
});

// The signature is checked in the controller, so a bad link lands on the start page with a note.
Route::get('/login/{user}', [MagicLinkController::class, 'show'])
    ->name('login.consume');

// Shared list links: viewable and claimable by anyone with the link, logged
// in or not. No auth/guest middleware here on purpose.
Route::get('/shared/{token}', [SharedRosterController::class, 'show'])->name('shared-rosters.show');
Route::post('/shared/{token}/items/{item}/claim', [SharedRosterClaimController::class, 'store'])->name('shared-rosters.items.claim.store');
Route::delete('/shared/{token}/items/{item}/claim', [SharedRosterClaimController::class, 'destroy'])->name('shared-rosters.items.claim.destroy');
Route::post('/shared/{token}/items', [SharedRosterItemController::class, 'store'])->name('shared-rosters.items.store');

// Group invite links: open to guests on purpose, joining is the point (F-04).
// A revoked or replaced token is "Not found"; the controller resolves it so
// the join page can render that state inside the app's layout.
Route::get('/join/{token}', [GroupJoinController::class, 'show'])->name('groups.join.show');
Route::post('/join/{token}', [GroupJoinController::class, 'store'])->name('groups.join.store');

// Event and poll invite links: open to guests too, they grant access to the
// entity and its sub-entities without group membership (F-26, F-27).
Route::get('/join/event/{token}', [EntityJoinController::class, 'showEvent'])->name('events.join.show');
Route::post('/join/event/{token}', [EntityJoinController::class, 'storeEvent'])->name('events.join.store');
Route::get('/join/poll/{token}', [EntityJoinController::class, 'showPoll'])->name('polls.join.show');
Route::post('/join/poll/{token}', [EntityJoinController::class, 'storePoll'])->name('polls.join.store');
// Calendar feed: open to anyone with the secret token, like shared list links (F-34).
Route::get('/calendar/{token}.ics', CalendarFeedController::class)->name('calendar.feed');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::patch('/settings/email', [SettingsController::class, 'addEmail'])->name('settings.email');
    Route::get('/settings/email/confirm/{user}', [SettingsController::class, 'confirmEmail'])->middleware('signed')->name('settings.email.confirm');
    Route::patch('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::patch('/settings/timezone', [SettingsController::class, 'updateTimezone'])->name('settings.timezone');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/settings/friends', [FriendController::class, 'index'])->name('friends.index');
    Route::post('/settings/friends', [FriendController::class, 'store'])->name('friends.store');
    Route::delete('/settings/friends/{friend}', [FriendController::class, 'destroy'])->name('friends.destroy');

    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');
    Route::get('/groups/new', [GroupController::class, 'create'])->name('groups.create');
    Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::get('/groups/{group}/edit', [GroupController::class, 'edit'])->name('groups.edit');
    Route::patch('/groups/{group}', [GroupController::class, 'update'])->name('groups.update');
    Route::delete('/groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');
    Route::post('/groups/{group}/invite', [GroupController::class, 'invite'])->name('groups.invite');
    Route::post('/groups/{group}/invite-link', [GroupInviteLinkController::class, 'store'])->name('groups.invite-link.store');
    Route::patch('/groups/{group}/invite-link', [GroupInviteLinkController::class, 'update'])->name('groups.invite-link.update');
    Route::post('/groups/{group}/invite-link/regenerate', [GroupInviteLinkController::class, 'regenerate'])->name('groups.invite-link.regenerate');
    Route::delete('/groups/{group}/invite-link', [GroupInviteLinkController::class, 'destroy'])->name('groups.invite-link.destroy');
    Route::post('/groups/{group}/membership-request', [GroupMembershipRequestController::class, 'store'])->name('groups.membership-request.store');
    Route::post('/groups/{group}/membership-requests/{requester}', [GroupMembershipRequestController::class, 'accept'])->name('groups.membership-requests.accept');
    Route::delete('/groups/{group}/membership-requests/{requester}', [GroupMembershipRequestController::class, 'decline'])->name('groups.membership-requests.decline');
    Route::delete('/groups/{group}/leave', [GroupController::class, 'leave'])->name('groups.leave');
    Route::patch('/groups/{group}/members/{member}', [GroupController::class, 'updateMemberRole'])->name('groups.members.update');
    Route::delete('/groups/{group}/members/{member}', [GroupController::class, 'removeMember'])->name('groups.members.destroy');

    Route::post('/rosters', [RosterController::class, 'store'])->name('rosters.store');
    Route::get('/rosters/{roster}', [RosterController::class, 'show'])->name('rosters.show');
    Route::get('/rosters/{roster}/edit', [RosterController::class, 'edit'])->name('rosters.edit');
    Route::patch('/rosters/{roster}', [RosterController::class, 'update'])->name('rosters.update');
    Route::delete('/rosters/{roster}', [RosterController::class, 'destroy'])->name('rosters.destroy');
    Route::post('/rosters/{roster}/duplicate', [RosterController::class, 'duplicate'])->name('rosters.duplicate');

    Route::post('/rosters/{roster}/sharing', [RosterSharingController::class, 'store'])->name('rosters.sharing.store');
    Route::post('/rosters/{roster}/sharing/regenerate', [RosterSharingController::class, 'regenerate'])->name('rosters.sharing.regenerate');
    Route::delete('/rosters/{roster}/sharing', [RosterSharingController::class, 'destroy'])->name('rosters.sharing.destroy');

    Route::post('/rosters/{roster}/items', [RosterItemController::class, 'store'])->name('rosters.items.store');
    Route::patch('/rosters/{roster}/items/{item}', [RosterItemController::class, 'update'])->name('rosters.items.update');
    Route::delete('/rosters/{roster}/items/{item}', [RosterItemController::class, 'destroy'])->name('rosters.items.destroy');
    Route::post('/rosters/{roster}/items/{item}/claim', [RosterItemClaimController::class, 'store'])->name('rosters.items.claim.store');
    Route::delete('/rosters/{roster}/items/{item}/claim', [RosterItemClaimController::class, 'destroy'])->name('rosters.items.claim.destroy');

    Route::post('/rosters/{roster}/comments', [RosterCommentController::class, 'store'])->name('rosters.comments.store');
    Route::delete('/rosters/{roster}/comments/{comment}', [RosterCommentController::class, 'destroy'])->name('rosters.comments.destroy');
    Route::post('/rosters/{roster}/read', [ThreadReadController::class, 'roster'])->name('rosters.read');
    Route::post('/rosters/{roster}/items/{item}/comments', [RosterItemCommentController::class, 'store'])->name('rosters.items.comments.store');
    Route::delete('/rosters/{roster}/items/{item}/comments/{comment}', [RosterItemCommentController::class, 'destroy'])->name('rosters.items.comments.destroy');

    Route::post('/rosters/{roster}/custom-fields', [CustomFieldController::class, 'store'])->name('rosters.custom-fields.store');
    Route::patch('/rosters/{roster}/custom-fields/{customField}', [CustomFieldController::class, 'update'])->name('rosters.custom-fields.update');
    Route::delete('/rosters/{roster}/custom-fields/{customField}', [CustomFieldController::class, 'destroy'])->name('rosters.custom-fields.destroy');

    // "New" routes sit before the slug routes so {poll} and {event} never capture the segment.
    Route::get('/polls/new', [PollController::class, 'createWithoutGroup'])->name('polls.create-any');
    Route::post('/groups/{group}/polls', [PollController::class, 'store'])->name('polls.store');
    Route::post('/polls', [PollController::class, 'storeAny'])->name('polls.store-any');
    Route::get('/polls/{poll}', [PollController::class, 'show'])->name('polls.show');
    Route::get('/polls/{poll}/edit', [PollController::class, 'edit'])->name('polls.edit');
    Route::patch('/polls/{poll}', [PollController::class, 'update'])->name('polls.update');
    Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');
    Route::post('/polls/{poll}/close', [PollController::class, 'close'])->name('polls.close');
    Route::delete('/polls/{poll}/close', [PollController::class, 'reopen'])->name('polls.reopen');
    Route::delete('/polls/{poll}/withdraw', [PollController::class, 'withdraw'])->name('polls.withdraw');

    Route::post('/polls/{poll}/options', [PollOptionController::class, 'store'])->name('polls.options.store');
    Route::delete('/polls/{poll}/options/{option}', [PollOptionController::class, 'destroy'])->name('polls.options.destroy');

    Route::post('/polls/{poll}/options/{option}/responses', [PollResponseController::class, 'store'])->name('polls.responses.store');
    Route::put('/polls/{poll}/options/{option}/responses/note', [PollResponseController::class, 'note'])->name('polls.responses.note');
    Route::post('/polls/{poll}/options/{option}/responses/{member}', [PollResponseController::class, 'storeFor'])->name('polls.responses.store-for');
    Route::post('/polls/{poll}/responses/fill-open', [PollResponseController::class, 'fillOpen'])->name('polls.responses.fill-open');
    Route::put('/polls/{poll}/rows/order', [PollRowController::class, 'reorder'])->name('polls.rows.reorder');
    Route::post('/polls/{poll}/done', [PollRowController::class, 'markDone'])->name('polls.done.store');
    Route::delete('/polls/{poll}/done', [PollRowController::class, 'reopenDone'])->name('polls.done.destroy');
    Route::put('/polls/{poll}/people/{member}/role', [PersonRoleController::class, 'updateForPoll'])->name('polls.roles.update');
});

// Component catalogue for developers; never registered outside local.
if (app()->environment('local')) {
    Route::get('/dev/components', DevComponentsController::class)->name('dev.components');
}

// Events and participation (F-10, F-11).
Route::middleware('auth')->group(function () {
    Route::get('/groups/{group}/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/groups/{group}/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events', [EventsController::class, 'index'])->name('events.index');
    Route::get('/events/new', [EventController::class, 'createWithoutGroup'])->name('events.create-any');
    Route::post('/events', [EventController::class, 'storeAny'])->name('events.store-any');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::patch('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    Route::put('/events/{event}/participation', [EventParticipationController::class, 'update'])->name('events.participation.update');
    Route::delete('/events/{event}/participation', [EventParticipationController::class, 'withdraw'])->name('events.withdraw');
    Route::put('/events/{event}/participants/{member}', [EventParticipationController::class, 'updateFor'])->name('events.participants.update');
    Route::delete('/events/{event}/participants/{member}', [EventParticipationController::class, 'destroy'])->name('events.participants.destroy');
    Route::put('/events/{event}/people/{member}/role', [PersonRoleController::class, 'updateForEvent'])->name('events.roles.update');
});

// Poll create page and fixing dates (F-06, F-09).
Route::middleware('auth')->group(function () {
    Route::get('/groups/{group}/polls/create', [PollController::class, 'create'])->name('polls.create');
    Route::post('/polls/{poll}/fix', [PollController::class, 'fix'])->name('polls.fix');
});

// Lists: the "New list" page (F-13). Lives outside /rosters/ because
// /rosters/{roster} would capture a "create" segment.
Route::middleware('auth')->group(function () {
    Route::get('/lists/new', [RosterController::class, 'create'])->name('rosters.create');
});

// All lists with filters (F-28) and the virtual group "Without groups" (F-29).
Route::middleware('auth')->group(function () {
    Route::get('/lists', [ListsController::class, 'index'])->name('lists.index');
    Route::get('/polls', [PollsController::class, 'index'])->name('polls.index');
    Route::get('/without-group', WithoutGroupController::class)->name('without-group.show');
});

// Follow-up polls within an event (F-12).
Route::middleware('auth')->group(function () {
    Route::get('/events/{event}/polls/create', [EventFollowUpPollController::class, 'create'])->name('events.polls.create');
    Route::post('/events/{event}/polls', [EventFollowUpPollController::class, 'store'])->name('events.polls.store');
});

// Event and poll invite link management for their managers (F-26, F-27).
Route::middleware('auth')->group(function () {
    Route::post('/events/{event}/invite-link', [EventInviteLinkController::class, 'store'])->name('events.invite-link.store');
    Route::post('/events/{event}/invite-link/regenerate', [EventInviteLinkController::class, 'regenerate'])->name('events.invite-link.regenerate');
    Route::delete('/events/{event}/invite-link', [EventInviteLinkController::class, 'destroy'])->name('events.invite-link.destroy');
    Route::post('/events/{event}/invite-link/send', [EventInviteLinkController::class, 'send'])->middleware('throttle:6,1,invite-send')->name('events.invite-link.send');
    Route::post('/polls/{poll}/invite-link', [PollInviteLinkController::class, 'store'])->name('polls.invite-link.store');
    Route::post('/polls/{poll}/invite-link/regenerate', [PollInviteLinkController::class, 'regenerate'])->name('polls.invite-link.regenerate');
    Route::delete('/polls/{poll}/invite-link', [PollInviteLinkController::class, 'destroy'])->name('polls.invite-link.destroy');
    Route::post('/polls/{poll}/invite-link/send', [PollInviteLinkController::class, 'send'])->middleware('throttle:6,1,invite-send')->name('polls.invite-link.send');
});

// Event comment thread (F-20).
Route::middleware('auth')->group(function () {
    Route::post('/events/{event}/comments', [EventCommentController::class, 'store'])->name('events.comments.store');
    Route::delete('/events/{event}/comments/{comment}', [EventCommentController::class, 'destroy'])->name('events.comments.destroy');
    Route::post('/events/{event}/read', [ThreadReadController::class, 'event'])->name('events.read');
});

// Poll comment thread (F-20).
Route::middleware('auth')->group(function () {
    Route::post('/polls/{poll}/comments', [PollCommentController::class, 'store'])->name('polls.comments.store');
    Route::delete('/polls/{poll}/comments/{comment}', [PollCommentController::class, 'destroy'])->name('polls.comments.destroy');
    Route::post('/polls/{poll}/read', [ThreadReadController::class, 'poll'])->name('polls.read');
});

// Bell notifications (F-23): JSON for the header panel, scoped to the signed-in account.
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/credential-hint/dismiss', CredentialHintController::class)->name('credential-hint.dismiss');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

// Command palette search (F-25): JSON for the header palette, scoped to what the account may see.
Route::middleware('auth')->group(function () {
    Route::get('/search', SearchController::class)->name('search');
});

// Calendar feed management in the account settings (F-34).
Route::middleware('auth')->group(function () {
    Route::post('/settings/calendar', [CalendarFeedSettingsController::class, 'store'])->name('settings.calendar.store');
    Route::put('/settings/calendar', [CalendarFeedSettingsController::class, 'update'])->name('settings.calendar.update');
    Route::delete('/settings/calendar', [CalendarFeedSettingsController::class, 'destroy'])->name('settings.calendar.destroy');
});
