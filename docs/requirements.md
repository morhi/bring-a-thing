# Requirements: Bring a Thing

## 1. Header

- **Project:** Bring a Thing
- **Type:** App
- **Version:** 1.50
- **Approved:** 12.12.2026

## 2. Goal

Bands, clubs, groups of friends and teams organize shared dates with several tools today: Doodle to find a date, a messenger for accepting and declining, and a shared list for who brings or does what. Once a date is fixed, the connection is lost: follow-up dates such as rehearsals and the lists of what to bring live in separate tools, so the people who help with the preparation lose track of them.

Bring a Thing connects these steps in one chain: find a date, fix it, determine the participants, schedule follow-up dates, and then distribute tasks and things to bring among everyone who helps. The app stays general and fits a band gig as well as a club event, a trip or a dinner. The goal is reached when an organizer creates a poll for an occasion, fixes the date after the responses and opens a list for the participants in under 5 minutes, without needing another tool.

## 3. Stage and scope

**Stage: MVP.** A backend with login, groups, lists, polls, comments and live updates already exists. The frontend gets a complete redesign. The MVP covers all features in section 5, including the event chain (F-09 to F-12) that the existing backend does not cover yet.

**Later stages:**
- Feedback to the platform team: group owners and admins rate their satisfaction and suggest improvements. A global super user role manages the responses with the statuses "planned" and "rejected".

## 4. Users and roles

- **Guest:** person without login who holds a share link. Sees the shared list without other people's email addresses. Claiming or adding opens a login on the same page (F-19).
- **Account:** any logged-in person, including a shadow account (F-01). Creates groups, standalone polls, standalone events and standalone lists (F-29) and manages their own friends.
- **Group owner:** creator of a group. May do everything in the group, including deleting it and granting or revoking the admin role.
- **Group admin:** member appointed by the owner. Invites and removes members (not the owner), edits all polls, events and lists of the group, adds items regardless of F-14 and claims items for others. May not delete the group, change admin roles or switch the group option (F-03).
- **Member:** sees all polls and events of the group and the group lists, responds to polls, accepts or declines events, comments and claims items.
- **Organizer:** whoever creates a poll or an event. Edits, closes and fixes dates like an admin, but only for their own polls and events. For a standalone poll or event (F-29) the organizer is the only person who manages it.
- **List owner:** whoever creates a list. Manages settings, items, custom fields and the share link of that list.
- **Link guest:** account that joined through an invite link of an event or poll or was invited by email from its "Share" dialog, or logged in through the share link of an event list, without group membership (F-19, F-26, F-27). Has the rights of a member for the topmost parent of the shared item, everything below it and the shared item itself, and never manages them. Participation sets no further limit down the chain. Sees the item's group only as a restricted guest group page (F-22, F-26, F-27), never its members or other items. A standalone item has no group to show.
- **Participants:** members and link guests with the participation status "accepted" or "pending" for an event. Participants create lists on the event and participants with "accepted" create its follow-up polls (F-12, F-13). The follow-up polls, child events, lists, claims and attendance days below an event are open to everyone who may open the event, whatever their participation status (F-11 to F-13).

## 5. Features

### MVP

#### F-01 Login via magic link (Core)

**User goal:** Join without a registration barrier, even when only invited.

**Rules:**
- The start page carries a single form for login and registration. The person enters their email and receives a login link by email. If the account has no name yet, the form asks for it. If the account has a password, the person can log in with the password instead.
- An invitation by email (F-04) creates a shadow account immediately. It appears as a member right away, and the invited person logs in through a login link without registering.
- A person who joins through a group invite link (F-04) logs in like on the start page. With a login link the join completes when they use it, and with a password or passkey it completes at once. The group link creates no account without an email, so nobody loses access after logging out. Event and poll invite links also allow a name-only join (F-26, F-27).
- A guest who opens a page that needs a login, for example an event link, returns to that page after the login, whether by login link, password or passkey. A login link opened in another browser leads there too. A pending claim or invite join takes priority.
- The login link is signed and expires.
- A password is optional and can be set in the settings (F-02). The login link stays available afterwards.
- A passkey is optional and can be saved in the settings (F-02). The start page offers a "Log in with passkey" button that logs in without entering an email. The login link and the password stay available.
- Every login is remembered on the device: login link, password, passkey and the name-only join of an invite link, also for accounts without a password. A session that ended after idle time is restored silently from the remember cookie. The password login always remembers and has no checkbox.
- Setting or changing the password keeps the current device logged in (F-02).
- A request with an expired page token after a long idle time shows a notice and returns to the page instead of an error page.
- The app sends only three kinds of emails: the login link, the link that confirms an email address and the summary email for fixed dates (F-30).

**Acceptance criteria:**
- A new email address receives a login link after entering email and name, and the link leads to the dashboard.
- An expired or altered link shows an error and does not log in.
- An email address invited twice results in exactly one account.
- A guest who opens a group invite link and enters no email gets a validation error and no account.
- An account without a password shows no password field.
- A guest can request passkey login options on the start page, and a passkey login without a credential does not log in.
- A guest who opens a protected page lands on the start page and, after the login, on the page they opened first.
- After a passkey login, the person lands on the dashboard, or back on the shared list when a claim is pending (F-19).
- A person who logged in through a login link and has no password is logged in again from the remember cookie after the session is gone.
- A person who logged in with email and password and entered nothing else is logged in again the same way.
- An account without a password cannot log in with a password, and the app shows the normal login failure.
- An Inertia request with an expired page token goes back to the page with a notice.

#### F-02 Account and settings (Secondary)

**User goal:** Manage one's own name, password, passkeys and time zone.

**Rules:**
- The settings contain name, set or change password, saved passkeys, and logout. Common practice applies.
- The settings and the "Friends" page show every section as a card with its heading inside. Their buttons, like those of the login forms, share one shape.
- Passkeys: the person saves a passkey under a name of their choice, sees each one with its creation and last-use date, and removes it after a confirmation. Saving needs no password, so accounts that only use the login link can add one. A passkey belongs to one account and cannot be removed by another.
- Hint: an account without a password and without a passkey sees a dismissible hint beneath the header on every app page except the settings. It recommends setting a password or saving a passkey. Dismissing hides the hint for good on all devices of that account. An account without an email never sees this hint, because the warning banner replaces it.
- Warning banner: a logged-in account without an email sees a warning beneath the header on every page, including the settings, the start page, join pages and shared lists. It says in one short sentence that without a password or passkey the person loses access to the account after logging out or switching devices, and it links to the email field in the settings. Nobody can close or dismiss it. It stays while an added email waits for confirmation, and it is gone once the account has the email.
- Passkey gate: saving or removing a passkey needs a login younger than 15 minutes for every account, except one without password, passkey and email, which saves its first passkey at any time. A login through login link, password, passkey or the name-only join of an invite link starts the 15 minutes, and a session restored from the remember cookie does not.
- Setting or changing the password keeps the current device logged in and does not start the 15 minutes.
- Time zone: the settings contain the person's time zone as a searchable list of IANA zones, for example Europe/Zurich. An account without a stored time zone takes the browser's time zone on its next app visit, and Europe/Zurich when the browser reports none or an unknown one.

**Acceptance criteria:**
- After setting a password, login with email and password succeeds.
- After setting a password, the current device stays logged in and the 15 minutes do not start.
- An account with an email, without a password and without a passkey sees the hint with the password or passkey recommendation.
- An account without an email gets the warning banner and no hint, also while an added email waits for confirmation. After confirming the email, the banner is gone. An account with an email never sees the banner.
- An account with a password, an account with a passkey and a guest see no hint.
- Dismissing the hint stores the dismissal on the account, and the hint stays hidden afterwards.
- Saving a passkey works right after a login through login link, password, passkey and the name-only join.
- On a session restored from the remember cookie, an account without password, passkey and email saves its first passkey.
- On a session restored from the remember cookie, an account with a password, a passkey or an email is refused and sees the next step.
- A login older than 15 minutes blocks saving and removing a passkey, except for an account without password, passkey and email, and removing shows the message.
- The settings list the saved passkeys of the account.
- An account without a password can start saving a passkey.
- Removing a passkey deletes it and shows a confirmation message.
- A passkey of another account cannot be removed.
- An account without a time zone whose browser reports America/New_York stores America/New_York. Without a valid browser time zone it stores Europe/Zurich.
- After a change to Europe/London, an event entered at 19:00 in Europe/Zurich shows 18:00.

#### F-03 Groups (Core)

**User goal:** Create a fixed circle of people once and reuse it for all polls, events and lists.

**Rules:**
- A group has a name and members with the roles owner, admin or member (section 4).
- The owner appoints members as admins and revokes the role again. The owner cannot be removed and can only delete the group.
- Only the owner renames the group.
- The group has the option "Members can set the participation status for others", off by default. Only the owner switches it. Owners and admins can always set the status themselves.
- A new group is created on its own page with name and invitations (F-04). Inviting can be skipped and done later.
- Deleting a group deletes all its polls, events and lists after a confirmation. The delete action sits only in the group settings, never in the group page header.
- The group settings show every section as a card with its heading inside. Options and roles are saved as soon as they change, and the options section says so; the name is saved with its "Save" button.
- The group page and the group settings show a member the same way: name, "You", "Invitation pending", "Joined via link" and email. Removing a person (member, participant or friend) is the same icon button everywhere.
- Groups, events, polls and lists are deleted the same way: a section "Delete group", "Delete event", "Delete poll" or "Delete list" on their settings or edit page, and a confirmation titled "Delete group?", "Delete event?", "Delete poll?" or "Delete list?" that names the item and counts what goes with it, leaving out counts of zero. The group counts members, polls, events and lists, including the lists of its events.
- The group page shows its polls, then its events, then its lists (F-22). The lists are the group lists and the lists of the group's events, each row naming its event; past lists come last. The rows do not repeat the group's name. A section shows only when it has entries; there are no empty panels per section. Everyone who may create finds "New poll", "New event" and "New list" in the action bar below the header. A group without any poll, event or list shows a single group-level empty state in place of the sections.
- Members and admins leave a group with "Leave group" in the group page header, after a confirmation. The owner cannot leave. Leaving ends the membership only; participations, claims and responses stay.
- A guest of the group (F-26, F-27) asks for regular membership with "Request membership" in the group page header. The button then shows "Request sent" and cannot be used again. The owner gets a bell notification (F-23) and accepts or declines the request in the group settings. Accepting makes the guest a member; declining removes the request and the guest stays a guest. Only the owner resolves requests.
- While requests are pending, the "Settings" button in the group page header carries their number for the owner. Nobody else sees a number.

**Acceptance criteria:**
- An admin sees no action to delete the group and no action to change roles, and cannot switch the group option.
- After deleting a group, its lists are no longer reachable.
- The group page header shows no delete action; the owner finds it in the group settings.
- The delete confirmation of a group with one group list, one list on an event and one list on a sub-event counts three lists.
- A member or admin who leaves a group lands on the dashboard with a confirmation message and no longer reaches the group.
- The owner and a link guest see no "Leave group" action, and leaving is refused for them.
- A guest who requests membership sees "Request sent"; a second request is refused and stores nothing. A member sees no request action.
- The owner sees the pending requests in the group settings and accepts or declines each; an admin cannot resolve them. An accepted guest is a member and the request is gone.
- With two pending requests the group page badges "Settings" with 2 for the owner; an admin, a member and a link guest get no number.
- A member of a group without polls, events and lists sees no poll, event or list section, and may create all three from the action bar.
- The group page lists include the lists of the group's events, past and sub-events too, and no other list; the group card counts as many active lists as the page shows lists that are not past.

#### F-04 Inviting members (Core)

**User goal:** Bring people into the group by email or by a shared link without them registering first.

**Rules:**
- Owners and admins invite by email. The app creates a shadow account if needed (F-01) and saves the person as a friend of the inviting person (F-05).
- Until their first login, the member carries the label "Invitation pending".
- One invite field takes an email address or a name. It suggests matching friends by name or email, and an email that matches a friend selects that friend. Text that is neither a friend nor an email address offers no invitation. Selected people appear as removable chips. The same component is used when creating a group, on the group page, in group settings and in the "Share" dialog of events and polls (F-26, F-27).
- Owners and admins remove members. Admins cannot remove the owner.
- Removing a member ends the membership only. Participations, claims and responses stay.
- The group page header and the members section of the group settings carry a "Share" button that opens a dialog. The dialog shows the invite link with "Copy". Owners and admins create one invite link per group in this dialog, copy it and share it through any messenger, and they revoke or regenerate it there. The page has no separate invite link section. Every invite link is created with "Create invite link" and turned off with "Revoke".
- Members without the admin role see no "Share" button, because only owners and admins manage and copy the group invite link.
- The join pages of group, event and poll invite links share one layout: title and details beside the box to join with.
- An unknown, revoked or replaced invite or share link (F-19) shows one page: the heading "Not found", a text saying whom to ask for a new link, and a button to the dashboard or, without a login, to the start page.
- The join page shows the regular login (F-01): email with login link, password or passkey. A guest logs in before joining; the link has no name-only join. After a password or passkey login, an account with a verified email joins at once and lands on the group; otherwise the join page asks for the missing email step. A logged-in account with a verified email joins with one click. The member is labeled "Joined via link".
- A person who joins through the link has the same access as any other member.
- After revoking or regenerating, the old link shows "Not found".

**Acceptance criteria:**
- An invited person appears in the member list immediately with "Invitation pending", and the label disappears after their first login.
- Typing the first letters of a saved friend shows them as a suggestion.
- Typing a friend's email address selects that friend and creates no second invitation.
- A member without the admin role sees no invite form.
- A guest appears as a member only after logging in with an email.
- A guest who enters no email on the join page gets a validation error and is not added.
- After revoking, the old link shows "Not found".
- A member without the admin role sees no "Share" button.
- The owner opens the "Share" dialog in the group page header, creates the link and copies it from the dialog.
- The group settings carry the invite link for the "Share" dialog of owner and admin.
- An account with a password or passkey logs in on the join page and lands on the group as a member.

#### F-05 Friends (Secondary)

**User goal:** Avoid retyping frequent contacts for every invitation.

**Rules:**
- Every invitation saves the invited person as a friend, also one sent from an event or poll (F-26, F-27). On the "Friends" page, the person adds friends by email and removes them.
- Removing a friend does not change any group membership.

**Acceptance criteria:**
- After an invitation, the person appears on the "Friends" page.
- A removed friend stays a member of the groups they were in.

#### F-06 Date finder poll (Core)

**User goal:** Find the right date among several proposals.

**Rules:**
- Members create a poll in a group. The respondents are all group members, on a follow-up poll as well (F-12). Any account also creates a standalone poll without a group; its respondents are the organizer and the people who joined through its invite link (F-27, F-29).
- A poll has an optional description of up to 5000 characters, entered in the create form and on the poll edit page like for events. It shows under the header meta, and web addresses in it are clickable.
- The poll works by day or with time slots. Each option consists of a date. With time slots it also has start and end. Every option can carry an optional label (for example "Lunch" or "Room free until 22:00"), and the grid header shows it on one line. Several slots on the same day are possible.
- With two or more slots, "Use this time for all" applies one slot's start and end to all other slots. Locked options (F-08) keep their time.
- Each respondent answers each option with yes, maybe or no and can change their answers while the poll is open.
- A maybe answer needs a note, because nobody else knows whether the date works for that person. Saving maybe without a note, new or already saved on the option, is refused on every path. The page asks for the note in a dialog and saves answer and note together; "Cancel" keeps the previous answer. Maybe answers saved without a note stay as they are until someone saves them again.
- The note of a maybe answer can be changed and cannot be removed while the answer is maybe. The note dialog then offers no "Remove".
- A legend directly above the table or calendar of date finder and attendance polls explains the answers, showing labels with their icons only and no hint lines: yes "I'm in", maybe "I still need to check something", no "I'm not coming".
- Answering works by keyboard: each option is one tab stop, and the arrow keys move between yes, maybe and no and save the selected answer right away. On an option without a note, the arrow keys move onto maybe without saving it or opening a dialog, so the previous answer stays and the next arrow key moves on. A hint names the keys, and Enter or Space opens the note dialog, which returns the focus to the option when it closes.
- "Fill open" sets yes, maybe or no on every option the person has not answered yet, in one step. Existing answers stay, so the person marks the exceptions first and fills the rest afterwards. The button sits in the toolbar in both views and is hidden while the own row is marked done. The control is disabled once every option has an answer and while fix mode is active. It works in the table and the calendar view and is refused on a closed poll and for people outside the audience, like a single answer. With maybe it asks for one note and puts it on every filled option without a note; existing notes stay. It asks for none when every open option already has a note.
- The answers area of the poll page is a plain toolbar with a single card below it. The toolbar is the same in the table and the calendar view: it carries the view toggle styled as tabs (the heading with the response count is for screen readers only), then "Fill open", then "Mark as done" or "Edit my answers", then "Edit answers", then "Fix date" (F-09); the grid or the calendar is the only card, because wide grids need the width. In fix mode, a second card with the event preview follows below the table (F-09). "Edit answers" and "Fix date" are two modes that exclude each other, so at most one is active; both stay available whether the own row is done or not. All three buttons share one look and height. An inactive mode button is an outline button with its icon and label. The active one is a filled primary button, marked as pressed, whose label names the way out: "Done" with a check icon ends "Edit answers", "Cancel" with a cross icon ends fix mode, which clears the selection and returns focus to the button. While a mode is active, the other mode button and "Mark as done" or "Edit my answers" are disabled. "Mark as done" or "Edit my answers" is no mode: it stays an outline button in every state, and entering or leaving a mode saves nothing and leaves the own done state unchanged.
- In the table view, each person resizes the name column by dragging its right edge with mouse or touch, or with the left and right arrow keys on the focused edge. The browser saves one width in local storage for all poll tables (date finder and attendance polls), and resizing works without storage until the next reload. Without a saved width the column follows its content. The width has a minimum and a maximum; on a narrow screen the table shows a smaller width that leaves date columns visible and keeps the saved one. Long names truncate, and resizing changes no row height.
- The view shows a grid with all responses. In the table view, the options with the most yes answers carry the label "Best option". On a tie in yes answers, only the options with the fewest no answers keep the label. Options still tied all carry the label. The calendar view shows each option's yes count and no "Best option" label.
- The table uses compact columns with a month header row above the day columns. The person's own cell, unless the row is done or the poll is closed, and every cell in "Edit answers" show the vertical answer group (yes, maybe, no) with the note button as fourth button. Other people's answers show as plain icons. The own name cell is top-aligned. The total row sits directly under the date header. The name column, the date header, the total row and the selection row (F-09) stay sticky. In date finder and attendance polls, each name shows the person's role (F-35). The best options carry a tinted column with a star. Saturday and Sunday columns carry a faint background tint, weaker than the highlight of best and fixed options.
- In the calendar view (week blocks, month cells and day panel) the own answer group has the same four buttons including the note button as in the table. A block or cell too small for the group falls back to the day panel.
- Both calendar views share one card. Its title shows the month or the week range in bold and the year in regular weight, separated by a space. Previous and next controls sit beside it, with a "go to first option" icon button between them that is disabled while the earliest option is shown. Weekday names are right-aligned, and the grid runs edge to edge inside the card.
- Month cells show the day number at the top right and the answer totals and the note badge at the top left. On mobile, a month cell gets a border in the colour of the person's own answer.
- The slot blocks of the week grid are raised surfaces with the answer group at the bottom. The week grid shows the hours from one hour before the earliest to one hour after the latest slot of the shown week, at least 5 hours.
- Below 640px width, or when the calendar cells are too narrow for the selector, the calendar shows per day the day number, the own answer as a dot and the yes count. Tapping a day opens a panel below the grid with the yes/maybe/no selector, the totals and the note button.
- Each respondent adds one note of at most 200 characters to their own cell on an option, through a dialog. A note does not need an answer and does not count as one: answered counts, totals, the best option, the "No answer yet" label in "Edit answers" and "Fill open" ignore it. Setting an answer keeps the note; only a note sent along with the own maybe replaces it. Deleting the note on a cell without an answer removes it. The note button is always enabled: without a note it is gray like the unselected options and turns bright on hover and focus, with a note it shows the filled bright message icon. Other people's notes show as a small bright badge offset at the corner of the answer icon. Hovering or focusing the whole cell or option shows the text, and tapping the badge toggles it on touch devices. The day panel lists the notes of the selected day as text. Removing a note asks for a confirmation. Notes work in the table, the calendar and the day panel. Saving a note is refused on a closed poll and for people outside the audience, like an answer.
- Organizer, owner and admins switch the table to "Edit answers". It lets them set yes, maybe or no per person and option, until they leave the mode with "Done". A maybe for a person without a note on the option asks the editor for one and saves it as that person's note; a note the person already has stays. It is refused on a closed poll and for everyone else.
- The poll saves one row order that every viewer sees, in date finder and attendance polls. People without a saved position follow the placed ones, sorted by name. Organizer, owner and admins, the people who may edit the poll, move person rows with a drag handle or with the arrow keys on the focused handle, on open and closed polls. Nothing is hidden; only the pinned own row sits outside moves and keeps its place. Everyone else gets no handle, and reordering is refused for them. A live update that arrives during a drag applies after the drop.
- The own row stays first until the person marks it done. A done row takes its place in the shared order. On a closed poll the own row always takes its shared place.
- Everyone who can answer marks their own row with "Mark as done", saved per person and poll. A done own row shows plain icons like other rows, without answer buttons or note buttons, and the toolbar offers no "Fill open". Marking works with unanswered options, changes no answers and stays when options are added, and nobody else sees the state. "Edit my answers" reopens the row. The button shows in both views and not on closed polls, and the change is refused there. The calendar view is the same for done and not done rows, and in "Edit answers" a done row is editable like all others. In fix mode (F-09) the own row is read-only, without answer buttons or note buttons, and keeps its position; leaving the mode restores its previous state.
- Withdrawing from the poll (F-08) removes the person's done state and position.
- Every audience member has a row in the table, including people without any answer; their cells show the empty placeholder. A new member without a saved position appears among the unplaced rows. When nobody has answered yet, the empty state shows below the grid.
- The mode (by day or time slots) cannot change after creation.
- A poll can also be created from outside a group ("New poll" at /polls/new): the placement picker offers "Standalone" and the user's own groups, and the poll is created in the chosen group or standalone. A group the person is not a member of is refused.
- A "Table / Calendar" toggle switches the view. The page remembers the chosen view per browser in local storage and works without storage. "Edit answers" always switches to the table and leaves the saved choice unchanged. The calendar shows a week grid for a time-slot poll and a month grid for a by-day poll. The time-slot blocks of the week grid stay neutral; only the answer group carries the colour. Options can be answered in both views, and the tab order follows the options chronologically.

**Acceptance criteria:**
- A poll with three time slots on the same date shows three separate columns.
- The people count of a poll row (F-22) counts each audience person with an answer once and leaves out former members and people who withdrew.
- When a person changes their answer from no to yes, the grid shows one yes answer and no additional row.
- Two options with three yes and one no answer each both carry "Best option". Of two options with three yes answers, the one with fewer no answers alone carries it.
- The calendar view shows the yes count on each option and no "Best option" label.
- In the table, the own cell shows the answer group with the note button; other people's cells show icons only and the best options carry a tinted column.
- At 500px width, the calendar shows per day the day number, the own answer as a dot and the yes count; tapping a day opens the panel with the selector, the totals and the note button.
- A respondent saves a note of 200 characters on a yes answer; another member sees the marker and the text on hover. A note of 201 characters is refused, and so is a note on a closed poll or from a person outside the audience.
- A note on an option without an answer is saved and visible to others, does not count as an answer, is kept when an answer is set and is removed by deleting it.
- An admin switches to "Edit answers", sees a member without any answer as a row and sets maybe with a note for them; a member without the admin role sees no "Edit answers" and the action is refused for them and on a closed poll.
- A member without any answer has a row in the table with empty cells next to the members who answered.
- An admin moves one person above another and a member sees the same order; a regular member gets no drag handle and the reorder request is refused.
- A person widens the name column in one poll; after a reload this poll and another poll show the same width, and at 390px width date columns stay visible.
- A done row is still done after a reload and sits at its shared position; "Edit my answers" restores the buttons.
- "Use this time for all" with 18:00 to 20:00 on five slots sets all five to these times.
- An option with a label shows it in the grid header.
- A poll created with a description stores it and shows it on the poll page; changing it on the edit page updates it and clearing it removes it.
- On the page opened outside a group, a member of two groups picks one and the poll is created in that group; only the member's own groups are offered.
- A poll created as "Standalone" has no group; picking a group the person is not a member of is refused and creates nothing.
- In an edited poll, "Use this time for all" leaves options with answers unchanged.
- An answer chosen with the arrow keys is saved right away and shown after a reload.
- The calendar view of a time-slot poll shows a week grid and of a by-day poll a month grid; options can be answered there, and tabbing moves through them in chronological order.
- A member who answered no on one option and has no answer on two others uses "Fill open" with maybe and one note; the first option still shows no, the two others show maybe, and the answers of other people stay unchanged. On a closed poll the action is refused.
- Saving maybe with no note, a blank note or a note of 201 characters is refused and the previous answer stays; with a note, answer and note are saved. With a note already on the option, maybe is saved without sending another one.
- A maybe saved without a note still shows as maybe; saving it again without a note is refused.
- Removing the note of a maybe answer is refused, changing it works, and after the answer changes to no it can be removed.
- An admin who sets maybe for a member without a note is refused without one; the note sent along is saved as the member's note, and a note the member already has stays.
- "Fill open" with maybe without a note is refused while an open option has no note. With one, it goes on every filled option without a note and the other notes stay. When every open option has a note, none is needed.

#### F-07 Attendance poll (Secondary)

**User goal:** See over a period who is around on which day or in which slot, for example at a camp or a holiday week.

**Rules:**
- By day, the app creates one option per day from a date range. With time slots, the organizer enters each slot individually as in F-06.
- Responses follow F-06. The poll has no best option and cannot be fixed (F-09). It stays open until the organizer closes it.

**Acceptance criteria:**
- The range 03.08. to 07.08. results in five options.
- An attendance poll offers no "Fix date" action.

#### F-08 Editing and closing polls (Core)

**User goal:** Adjust a poll afterwards and stop responses.

**Rules:**
- Organizer, owner and admins rename the poll, change its description, add options, remove options together with their responses and delete the poll. The delete action sits only on the poll edit page, never in the poll header. Its confirmation (F-03) counts the answers that go with the poll and says how many events fixed from it stay.
- An option that has answers keeps its date and time. Removing it, together with its answers, is the only way to change them, and asks for a confirmation.
- They close the poll and reopen it with "Close poll" and "Reopen poll" in the poll header, the only place for both. A closed poll accepts no responses and allows no changes to options. On an open date finder without a fixed option the header offers no "Close poll" and says instead that the poll closes when dates are fixed.
- The poll editor has an optional answer deadline (date and time). The app stores it in UTC and shows it in the viewer's time zone in the poll header and in the row of every open poll (F-22). After the deadline the header and the row show "Deadline passed" and answers stay possible.
- The option "Close automatically at the deadline" closes the poll when the deadline passes. On a date finder, fixing dates stays possible afterwards, also when some options are fixed already. Reopening a poll whose deadline has passed turns auto-close off.
- A date finder poll closes by fixing dates (F-09), unless the organizer fixes without closing. An attendance poll closes without a selection.
- Reopening keeps events that were already created.
- A person in the poll's audience who was invited by accident withdraws with "Withdraw" in the poll header, after a confirmation. Their responses are deleted, they leave the audience, and the poll no longer shows to them: not on the dashboard, not on the group page, and opening it shows "Not found". Organizer, owner and admins cannot withdraw, and nobody can from a closed poll or a poll with a fixed option. Joining the poll again through its invite link (F-27) lifts the withdrawal.

**Acceptance criteria:**
- A response to a closed poll is rejected with the message "This poll is closed."
- A member without the admin role sees no edit actions on other people's polls.
- The poll header shows no delete action; organizer, owner and admins find it on the poll edit page.
- The delete confirmation of a poll with two events fixed from it says that two events stay, and both exist after the deletion.
- After reopening a fixed poll, its events still exist.
- On an option with answers, the date and time fields are disabled; on an option without answers they can be edited.
- A member who withdraws from an open poll lands on the dashboard with a confirmation message; their responses are gone, the totals and best option no longer count them, and the poll is missing from their dashboard.
- Organizer, owner, admins, a person outside the audience and everyone on a closed poll see no "Withdraw" action, and withdrawing is refused for them.
- A poll with the deadline 20.12.2026 18:00 in Berlin shows 18:00 to a viewer in Berlin and 12:00 to a viewer in New York; after the deadline the header shows "Deadline passed" and answering still works.
- A poll with auto-close closes when its deadline passes and then rejects responses; a date finder still allows fixing dates.
- An auto-closed date finder with a partly fixed option list still allows fixing the remaining options, and fixing it never reopens it or changes its closing time.
- A date finder closed by hand after a partial fix refuses fixing.
- Reopening a poll with a passed deadline and auto-close leaves it open and turns auto-close off.

#### F-09 Fixing dates (Core)

**User goal:** Turn the responses into one or more binding dates, for example three rehearsals out of ten proposals.

**Rules:**
- "Fix date" switches to the table and adds a row with one checkbox per option directly under the total row. Options that are already fixed are disabled. Organizer, owner and admins select one or more options of a date finder poll and confirm below the preview of the events to create with one of two buttons: "Fix dates and close poll" creates the events and closes the poll, "Only fix dates" creates the events and leaves the poll open. The request carries a `close` flag, which defaults to closing. "Cancel" changes nothing.
- On an open poll, fixing can be repeated for the options that are not fixed yet. A poll that is closed already stays closed, whichever button is used, and keeps its closing time; fixing never reopens a poll. A closed poll accepts fixing only if it closed at its deadline (F-08).
- The answers on a fixed option are locked while the poll is open, on every path: the own answer, the note, "Edit answers" for other people and "Fill open". "Fill open" skips fixed options, also in the note rule for "maybe", and says so when only fixed options are left.
- Fixed options do not count for the best option, for the "decided by no answers" hint, or on the dashboard for the answer status and the "Waiting for you" list while the poll is open.
- A repeated fixing creates and notifies only the new events, and mails them (F-30).
- "Fix date" and "Edit answers" (F-06) exclude each other: while one is active, the button of the other is disabled until the active one ends with "Done" or "Cancel". Switching to the calendar view leaves either mode and the selection.
- Each event gets the title entered in the preview. The title field is prefilled with the poll's title, takes at most 255 characters, and an empty field uses the poll's title.
- Each selected option creates an event (F-10) with this title, the option's date as start date and as end date, the option's time if any, and a reference to the poll.
- The app derives participation per event from the responses: yes results in "accepted", maybe results in "pending", no or no response results in no participation status.
- For a follow-up poll (F-12), the events get the source event as their parent event.
- A fixed option (one that has an event) cannot be removed, and its date and time cannot be changed on the poll.

**Acceptance criteria:**
- Fixing three options creates three events with the options' dates.
- An event fixed from an option dated 12.03. has 12.03. as start date and as end date.
- A person with yes on option A and maybe on option B is "accepted" for event A and "pending" for event B.
- A person without a response appears as a participant in none of the events.
- With `close` false, fixing creates the events and the poll stays open.
- With `close` true or without it, fixing closes the poll and shows a different message than with `close` false.
- A `close` value that is not a boolean is refused and creates nothing.
- Fixing on an auto-closed poll, with or without `close`, leaves it closed with its closing time unchanged.
- A second fixing of other options on an open poll creates only the new events and leaves the first ones as they are.
- Fixing an option that is fixed already on an open poll is refused and creates no event, also for the other options of the same request.
- On an open poll, the own answer, the own note and "Edit answers" refuse a fixed option with "This date is already fixed." and accept an unfixed one.
- "Fill open" skips fixed options, ignores them in the "maybe" note rule and reports when only fixed options are left.
- The best option and the "decided by no answers" hint ignore fixed options.
- On the dashboard and on "All polls", an open poll counts only unfixed options for the own answer status; a closed poll counts all options. An open poll with nothing left to answer shows neither own progress nor own status, is not listed by "Not answered", and its page does not ask for an answer.
- Fixing two options with one changed title and one empty title creates one event with the changed title and one with the poll's title. A title of 256 characters is refused and creates nothing.

#### F-10 Events (Core)

**User goal:** Track a fixed date with acceptances and declines, also without a prior poll.

**Rules:**
- An event belongs to a group, or is standalone without one (F-29), and has a title, description, location, start (date, optional time) and end (end date, optional end time). The end date is required and defaults to the start date, so a time range on one day needs only the times. An event fixed from a poll (F-09) gets the option's date as end date.
- An event results from fixing a date (F-09) or is created directly: a member creates it and thereby asks all group members to accept or decline. This replaces a poll with only one date.
- For a directly created event, every member starts as "pending". The organizer is "accepted". A standalone event starts with the organizer alone as "accepted"; others join through its invite link (F-26). Only its organizer manages it, and nobody else sets statuses for others.
- Organizer, owner and admins edit and delete the event. The delete action sits only on the event edit page, never in the event header. Deleting removes its lists, follow-up polls and child events after a confirmation. The confirmation (F-03) counts everything that goes with the event, including the lists and follow-up polls of its child events, and leaves out kinds with nothing to delete.
- The source event is the parent of a sub-event. For a person who may open it, the back link of the sub-event page, cancel on "Add sub-event" and the page after deleting the sub-event, also when somebody else deletes it while the page is open, lead to the parent. Without a parent they lead to the group, or for a standalone event to the dashboard (F-29 for one's own). The app calls child events "Sub-events".
- Cancel and back on "New event", "New poll" and "New list" opened from "All events", "All polls", "All lists" or "Without groups" return to that page.
- Only a real change of the date or the start time can reset acceptances. Saving with an unchanged date and start time, for example after changing only the description, keeps all answers.
- When the date or start time changes, the edit form asks before saving whether to reset all acceptances to "pending", because the acceptance applied to the old date, or to keep them.
- The event shows acceptances, pending responses and declines with counts, then its follow-up polls, its child events and its lists, in this order (F-22). Each name in these lists shows the person's role (F-35).
- Organizer, owner and admins of an event add a sub-event directly under it with "Add sub-event", without a follow-up poll. The sub-event is an event of the same group, or standalone under a standalone event, with the source event as parent. Its participants start as the source event's participants ("accepted" and "pending") with "pending", and the organizer is "accepted". A child event has no sub-events of its own.
- In event rows (F-22), a child event shows a quiet line under its title: a branch icon and "Part of: <parent event>, <parent date>", with the parent's time when it has one, for example "Part of: Wedding, Sat, 16 Jan 2027, 14:00". Several parents can share a title, so the date is always part of it. The line is plain text, not a badge and not a separate link. A top-level event shows none, and the parent's own page leaves the line out. The line appears only for a person who may open the parent, so no page names a parent the viewer cannot open.
- The event page shows only the sections that have entries, and one empty state like the group page when it has no follow-up poll, sub-event or list. Its text names only what the viewer can create, and there is none when the viewer can create nothing. The action bar below the header offers "New follow-up poll" (F-12), "Add sub-event" and "New list" (F-13), each only to people who may use it.
- Every event date the app shows includes the year: event rows and tiles, the date block, the parent reference, the event page and its child events, the events fixed from a poll, the dashboard rows and "All events" (F-22, F-32). Rows write a date in one short form with weekday and year ("Sat, 16 Jan 2027"), page headers in one long form ("Saturday, 16 January 2027"). Poll option headers and calendar grids are not event dates and keep their format.
- An event whose start has passed counts as past. There is no other status.
- An event can also be created from outside a group ("New event" at /events/new): the placement picker offers "Standalone" and the user's own groups, and the event is created in the chosen group or standalone. A group the person is not a member of is refused.

**Acceptance criteria:**
- A directly created event in a group with five members shows one accepted organizer and four pending responses.
- After moving the event from 12.03. to 19.03. and choosing "reset", all acceptances are "pending" again.
- After moving the event from 12.03. to 19.03. and choosing "keep", all acceptances stay as they were.
- After changing only the description, all acceptances stay and the form asks nothing.
- An event saved with a start date and no end date gets the start date as end date; an event with start 18:00 and end 20:00 on one day needs no end date input.
- The event header shows no delete action; organizer, owner and admins find it on the event edit page.
- The event page shows follow-up polls before child events and child events before lists.
- Deleting an event with a list also removes the list.
- The delete confirmation of an event with a list and a child event with another list counts two lists.
- On the page opened outside a group, a member of two groups picks one and the event is created in that group; only the member's own groups are offered.
- An event created as "Standalone" has no group; picking a group the person is not a member of is refused and creates nothing.
- A sub-event of a standalone event is created only by its organizer and only under a standalone parent.
- A manager who adds a sub-event to an event with three participants gets a child event with those three participants. A plain member and a child event do not offer "Add sub-event".
- A person who may not open the parent of a sub-event sees neither its title nor a link to it.
- Deleting a sub-event of a group event or of a standalone event leads to the parent event with a confirmation message; a person who may not open the parent lands on the dashboard.
- The "Add sub-event" page knows its parent event, so cancel returns there.
- "New event", "New poll" and "New list" are marked to return to their "All ..." page only when opened from it.
- The group page names the parent event with the parent's date, and its time when it has one, on a child event and on no top-level event; the restricted group page carries no parent title or date the guest may not open.
- An event without follow-up polls, sub-events and lists shows none of the three sections, and its organizer may create all three.
- A member without participation, a declined member and a link guest without participation see no create action on the event page.

#### F-11 Participation (Core)

**User goal:** Accept or decline bindingly without leaving claimed items hanging.

**Rules:**
- Every group member and every link guest of the event (F-26, F-27) accepts or declines while the event is not past, also without a previous participation status.
- Organizer, owner and admins remove participants and set the status for others. Members can set the status for others only when the group option allows it (F-03). Everyone who may use these sets them in a dialog that the "Manage" action on the participation block opens, for every person but themselves; changes apply immediately, and removing asks for a confirmation. The block itself has no inline edit mode. Each person's role (F-35) stays editable in the block.
- The participation block shows the groups "Accepted", "Pending", "Declined" and "No answer" with their counts, to everyone who may open the event.
- While a person has no participation status or "pending", the participation block shows "Accept" and "Decline" buttons. Once they have "accepted" or "declined", the block header shows the own status as a chip ("You're in" / "You declined") with a menu that offers the other status, and the buttons disappear.
- Every switch of the own status through the menu asks for a confirmation. A decline lists the person's claimed items in that confirmation and releases them after confirming. The first answer from no status or "pending" needs no confirmation, except a decline while the person holds claims.
- A status set for someone else, and removing a participant, never releases their claims. Only the person's own decline does.
- Everyone who may open the event sees its follow-up polls, child events and lists, whatever their participation status (F-12, F-13). Only participants with "accepted" and the event's managers see the action to create follow-up polls (F-12). The event's chat is open to the same people (F-20).
- A person with a participation status who was invited by accident withdraws with "Withdraw" in the event header, after a confirmation that lists their claimed items. Their participation is removed and their claims on the event's lists are released, so the event leaves their dashboard. Group members still reach the event page and see it like a member without participation. Organizer, owner and admins cannot withdraw, and nobody can from a past event.

**Acceptance criteria:**
- A decline with two claimed items shows both items in the confirmation, and both are free again afterwards.
- An accepted person sees the chip "You're in" and no "Accept" or "Decline" buttons.
- Switching from "accepted" to "declined" and back to "accepted" each needs a confirmation.
- A person without a participation status sees both buttons.
- A plain member and a link guest see the people without a participation status under "No answer".
- When an admin sets a member to "declined", the member's claims stay.
- A member who declined still sees the event's lists and follow-up polls.
- A past event allows no accepting or declining.
- A participant who withdraws from an upcoming event lands on the dashboard with a confirmation message; their participation is gone, their claims are free again, and the event is missing from their dashboard.
- Organizer, owner, admins and everyone on a past event see no "Withdraw" action, and withdrawing is refused for them.

#### F-12 Follow-up poll (Core)

**User goal:** Schedule rehearsals or preparation dates for an event with everyone who helps.

**Rules:**
- Within the event, participants with "accepted" and the event's managers create a date finder or attendance poll.
- Respondents and visibility cover everyone who may open the event: the group members, or for a standalone event its organizer, and the link guests of the event's chain (F-26, F-27). The participation status plays no part, so people without one and people with "pending" or "declined" see and answer the poll as well. Creating the poll notifies this audience like a new poll (F-23).
- When a person without a participation status or with "pending" sets their first answer in a follow-up poll, the poll page asks once per visit whether they also accept the source event. "Accept and answer" accepts the event (F-11) and saves the answer, "Just answer" saves only the answer, and closing the question saves nothing. "Fill open" (F-06) counts as a first answer. For a maybe, the note dialog (F-06) comes before the question, and both choices save the note with the answer. People who accepted or declined are never asked, and nobody is asked once the event has started.
- A person who leaves the group drops out of the poll's audience, and their responses no longer count.
- Fixing dates follows F-09, and the new events attach to the source event.
- Child events do not offer follow-up polls. Follow-up polls exist only on events without a parent event.
- Child events also arise from "Add sub-event" (F-10). Both kinds sit in the source event under the child events, one level deep.
- Joining through the link of a follow-up poll or a child event also grants access to the topmost parent of the source event (F-26, F-27).
- Follow-up polls, sub-events and events fixed from a poll take the group of their source; under a standalone poll or event they are standalone too (F-29).
- The source event is the parent of a follow-up poll. The poll header names it as a linked "Follow-up for <event>", and for a person who may open it the back link, cancel and the page after deleting the poll lead there.

**Acceptance criteria:**
- A group member without participation, with "pending" and with "declined" sees the follow-up poll in the group, on the dashboard and on the event page, and answers it.
- A person with "pending" sees the follow-up polls but not the "New follow-up poll" action.
- Only a person without participation or with "pending" is asked to accept the source event with the first answer; a person who answers first and accepts the source event afterwards keeps the answer.
- A link guest of a follow-up poll answers it and every other follow-up poll of the source event without accepting the source event.
- A decline keeps the person's answers counted, while a member who left the group drops out of totals, best option and fixing.
- An event fixed from a follow-up poll appears in the source event under the child events.
- A child event shows no "New follow-up poll" action.
- A follow-up poll and a sub-event of a standalone event, and an event fixed from a standalone poll, are standalone.
- The follow-up poll page carries the title, date and link of its source event.
- A person who may not open the source event sees neither its title nor a link to it, and deleting the follow-up poll does not lead there.

#### F-13 Lists (Core)

**User goal:** Collect who brings or takes on what.

**Rules:**
- A list has a title, a description and an optional date. It is standalone, belongs to a group or belongs to an event.
- A standalone list is visible only to its owner, to people with a share link (F-19) and to people with claims. A group list is visible to all members. An event list is visible to everyone who may open the event, whatever their participation status (F-11, F-26).
- A list has no status of its own. It is past when its date has passed. An event list without a date shows the event's date and is past once the event has started.
- List owner, group owner and group admins edit and delete the list; for an event list, the list owner and the people who manage the event do. The delete action sits only on the list edit page, never in the list header. Its confirmation (F-03) counts the items and claims that go with the list.
- "New list" asks first where the list lives, like "New poll" and "New event". It says that custom fields (F-16), and for a group list also the attendance day (F-18), can be added after creating the list.
- The event is the parent of an event list. The list header names it as a linked "For <event>", and for a person who may open it the back link, cancel and the page after deleting the list lead there.

**Acceptance criteria:**
- A group member does not see another member's standalone list.
- A list row says whether the list is past or shared and shows the list's own date, else the event's.
- An event list appears for an accepted person, a person who declined and a group member without participation.
- The list header shows no delete action; list owner, group owner and admins find it on the list edit page.
- The delete confirmation of a list with three items and three claims counts three items and three claims; an empty list shows no count.
- A person who may not open the event of a list sees neither its title nor a link to it, and deleting the list does not lead there.

#### F-14 Items (Core)

**User goal:** Describe what needs to be brought or done precisely enough that it is clear what is needed.

**Rules:**
- An item has a name, an optional quantity and unit (for example "2 kg potatoes"), notes, a date and values for custom fields (F-16).
- An item without a quantity is a task and has at most one person claiming it.
- An item's date overrides the list's date. A list can thus contain "Dinner Monday" and "Dinner Tuesday", each with its own date. Items with a date appear grouped by date.
- The list owner can always add items. With the setting "Members can add items", everyone who sees the list and people with a share link can do so as well. Group owner and admins can do so regardless of the setting.
- Only the people who may edit the list (F-13) edit and delete items.

**Acceptance criteria:**
- Without the setting, a member sees no add action; an admin does.
- An item dated 14.03. in a list dated 12.03. appears under 14.03.

#### F-15 Claiming (Core)

**User goal:** Say "I'll bring this" or "I'll do this", also for part of the quantity.

**Rules:**
- For an item with a quantity, several people each claim a partial quantity. The total may not exceed the quantity.
- Every person changes and removes their own claim.
- The people who may edit the list (F-13) claim for another person who can see the list, and remove other people's claims after a confirmation that names the person.
- The own claim has one remove control, "Remove my claim", and needs no confirmation.
- On event lists everyone who sees the list claims, whatever their participation status in the event.
- The item shows who claimed how much and what is still missing.

**Acceptance criteria:**
- For "10 chairs" with claims of 6 and 4, the app rejects a further claim.
- A task with one claiming person offers no claim to others.
- An admin claims an item for a member, and the item shows the member as claiming.
- A person with "pending", without participation or who declined claims an item on an event list.

#### F-16 Custom fields (Secondary)

**User goal:** Adapt items to the occasion, for example with "Allergens" or "Color".

**Rules:**
- The list owner creates, renames and deletes text fields per list. Every item shows the fields with their values.
- Deleting a field removes its values after a confirmation.
- On the list edit page the custom fields sit in their own section, outside the form with "Save" and "Cancel", which says that changes are saved immediately.

**Acceptance criteria:**
- A field "Allergens" appears in the form of every item of the list and not in other lists.

#### F-17 Duplicating lists (Secondary)

**User goal:** Reuse a proven list as a template, for example last week's meal plan.

**Rules:**
- The list owner duplicates a list. The copy takes over title, description, items and custom fields, but no claims, no comments and no date.

**Acceptance criteria:**
- The copy of a list with three items and two claims contains three items without claims and without a date.

#### F-18 Attendance link (Secondary)

**User goal:** See when claiming whether one is around on the day in question.

**Rules:**
- A group list or an item optionally references an option of an attendance poll of the same group. An item's reference overrides the list's.
- List and item show the day with a link to the poll. The shared list (F-19) shows the day as plain text, without a link and without naming the poll.
- A person who answered no or nothing for that day sees a warning and must confirm a claim ("Claim anyway"). The app never blocks the claim. This also applies when claiming for others.

**Acceptance criteria:**
- A person with no for the linked day sees a confirmation before claiming; a person with yes does not.
- A guest with the share link sees the day of the list and of each item, and nobody's answers.
- A logged-in viewer of the shared list is warned by their own answer for each item's day and can still claim.
- A shared list without a linked day shows no day and no warning.
- The selection offers only attendance polls of the same group.

#### F-19 Share link (Secondary)

**User goal:** Let people outside the group take on items without adding them to the group.

**Rules:**
- The list page header carries a "Share" button that opens a dialog. The dialog shows the share link with "Copy". The people who may edit the list (F-13) create it with "Create share link", regenerate it or turn it off with "Revoke" there, and regenerating invalidates the old link. The page has no separate share link section. Other people see no "Share" button.
- Anyone with the link sees the list without logging in. Other people's email addresses do not appear.
- The shared list names the event or, without an event, the group of the list in a "For …" line with the title alone and no link.
- The shared list shows the attendance days of list and items (F-18). A logged-in viewer is warned by their own answer and confirms a claim with "Claim anyway". Other people's answers never appear.
- With the setting from F-14, the shared list adds items in the same dialog as the list page, including the date and without the attendance day.
- Claiming and, with the setting from F-14, adding open the login on the same page. After login, the app completes the action automatically and returns to the list.
- Whoever may see the list anyway lands on the normal list view.
- When a guest logs in through the share link to claim or add, the guest also gets access to the topmost parent of the list: the event the list belongs to, or the poll that event was fixed from, by the rule of F-26. A list without an event grants nothing beyond the list. Viewing the list without a login grants nothing.

**Acceptance criteria:**
- A guest claims an item, logs in through the login link and then sees their claim in the list.
- The shared list of an event list names the event, that of a group list the group, and that of a standalone list neither.
- A date entered for an item on the shared list is stored with the item, also after a guest's login; an invalid date is rejected.
- The share link never links an item to an attendance day of another group.
- After regenerating, the old link shows a note that it is no longer valid.
- A guest of an event list claims an item through the share link and logs in; the guest then opens the event.
- A guest of a list without an event claims an item through the share link and logs in; the guest gets no other access.
- The list owner opens the "Share" dialog in the list header and copies the link there.

#### F-20 Comments (Secondary)

**User goal:** Clarify details without switching to another channel.

**Rules:**
- Lists, items, events and polls each have a comment thread, shown as a chat. Events, polls and the list thread of a roster carry a "Chat" button in the header; items keep their own comment threads.
- The button shows an unread badge with the number of other people's messages since the person last opened the chat. Own messages never count.
- Opening the chat marks the thread read for that person only.
- The chat panel docks next to the page from 1100px width and narrows the page. Between 720px and 1100px it floats over the right edge, and below 720px it is a full-height sheet.
- Messages show as bubbles. A "New" divider marks where the unread messages start. The composer sends with Enter and adds a line with Shift+Enter. A thread without messages shows an empty state.
- New messages appear live while the chat is open (F-21).
- Author, group owner and admins delete comments. On lists and items the list owner does too. On events and polls nobody else does, not even the organizer.

**Acceptance criteria:**
- A comment on an item appears only on the item, not in the list's thread.
- A comment on an event appears only on that event.
- Everyone who may open an event reads and writes in its thread, whatever their participation status, including a person who declined.
- A comment on a poll appears only on that poll.
- The unread count of a thread counts only comments by others, all of them when the person never opened the chat, and none at or before the last time they opened it.
- Marking a thread read zeroes the count, a later comment counts again, and marking again keeps one read mark.
- The unread count is kept per person and per thread, and a thread of a roster counts only its list-level comments, not those of its items.
- Marking a thread read is refused for a person who may not view it.
- A member who is neither author, group owner nor admin sees no delete action on an event comment.
- On a standalone event only the author deletes a comment, not the organizer.
- A member who is neither author, group owner nor admin sees no delete action on a poll comment; on a standalone poll only the author deletes a comment, not the organizer.

#### F-21 Live updates (Secondary)

**User goal:** See what others are doing without reloading.

**Rules:**
- Claims, items, comments, poll responses and acceptances appear in all open views without reloading.
- Lists and polls show who is currently viewing them.

**Acceptance criteria:**
- When a person claims an item, a second open session shows the claim within 2 seconds.
- A change to a standalone poll or event refreshes the dashboards of its organizer and the people with access through its link only.

#### F-22 Dashboard (Core)

**User goal:** See at a glance where one needs to respond or get something done.

**Rules:**
- The dashboard shows these sections in this order:
  1. "Waiting for you": open polls without a complete response and events with the status "pending".
  2. "Polls": open polls the person may see, each with the own status "answered", "partly answered" or "not answered", plus a "Show all" link to "All polls" (F-31) and a "Create" button "New poll" that leads to the placement picker ("Standalone" or one of the own groups) for a new poll.
  3. "Übernahmen": one's own claims (things and tasks) on upcoming lists.
  4. "Events": upcoming events the person accepted, full width, one event row each with a badge for the days until the event instead of the own status, plus a "Show all" link to "All events" (F-32) and a "Create" button "New event" that leads to the placement picker ("Standalone" or one of the own groups) for a new event.
  5. "Lists": active lists the person may open, plus a "Show all" link to "All lists" (F-28) and a "Create" button "New list". Past lists are missing; event lists show only while the event is not past.
  6. Groups: the groups the person is a member of, the guest groups, and the card "Without groups" (F-29). A guest group is a group whose items the person reached only through an event or poll invite link (F-26, F-27). It carries a guest mark and shows only counts of the polls, events and lists the person may open; it opens the restricted group page (F-26). A person who is a member of the group sees it as a normal group. "Without groups" appears only when the person owns at least one poll, event or list without a group.
- A collapsed section box opens from a click anywhere on the box. Controls inside it keep their own action.
- Every section has the same structure: a title, an icon-only collapse toggle to the left of the title and, where applicable, a "Show all" link and a "Create" button.
- On a narrow screen the "Show all" link keeps the short label "All".
- A row wraps a long group name instead of cutting it off.
- A section without content starts collapsed and a section with content starts expanded. A section that gains or loses content through a live update (F-21) switches to that state.
- Every section without content shows the same empty state, modelled on the empty state of "Waiting for you": an icon, a short heading and a short text. "Waiting for you" shows a check icon, every other section the icon of its type.
- One row per kind: polls, events and lists each have one compact row, the same on the dashboard, the "All ..." pages, the group page, "Without groups", the event page and the fixed dates of the poll page. The whole row opens the item and ends in a chevron. Past events and lists are dimmed and marked "Past".
- A poll row shows the icon of its type (the same as in search, F-25), the title, the group or "Standalone" (not on the page of that group or of one of its events), the answer deadline of an open poll, the own progress with its unit ("You: 3 of 8 dates", for time slots "options"), the people who answered ("4 of 7 people"), the status "Open", "Fixed" or "Closed" and, while open, the own status. An open poll with nothing left to answer shows neither own progress nor own status. The poll header shows the same status.
- An event row shows the title, the parent of a sub-event (F-10, not on the parent's own page), the group or "Standalone" (the group not on its own page or that of one of its events) with the location, date with year and time, the accepted and pending counts, "From a poll", "Past" and the own status ("You're in", "Your answer is open", "You declined"). Pending counts and the own status show only for upcoming events.
- A list row shows the title, the event, else the group, else "Standalone" (leaving this out when it names the page's own event or group), the date, the claim progress, "Past" and "Shared by link".
- The claims on the dashboard use the same compact row (item, "for <list>", date, quantity or "Task").
- Wherever polls, events and lists appear together, they appear in the order polls, then events, then lists. This applies to the dashboard sections and the counts on group cards, the group page, the restricted group page, the "Without groups" page, the event page (follow-up polls, then child events, then lists) and search results (F-25).
- The sections show the person's own standalone polls and events (F-29) like those of a group, without a group name.
- The row of a follow-up poll names its source event ("Follow-up for <event>") when the person may open it, except on that event's own page.
- "Polls" also shows follow-up polls (F-12) to the people who see them. Accepted child events get no rows of their own; they appear on their parent event page. A child event with the status "pending" shows in "Waiting for you", and its tile names the parent event with the parent's date, and its time when it has one ("Part of: <parent event>, <parent date>"), when the person may open the parent.
- Past events and lists are missing from the dashboard and stay reachable through group and event.
- A poll the person withdrew from (F-08) is missing from every section and from the open poll count of its group card. An event they withdrew from (F-11) is missing from "Waiting for you" and the upcoming events.

**Acceptance criteria:**
- A poll, an event and a list each send the same row to every page that shows them.
- An open poll in which a person answered two of five options appears under "Waiting for you" and, with the status "partly answered", under the current polls.
- After accepting, the event disappears from "Waiting for you" and appears under the upcoming events.
- With nothing waiting, "Waiting for you" shows the empty state with a check icon, a heading and a text.
- A section without content, for example "Lists" without active lists, shows the same empty state as "Waiting for you".
- Every dashboard section shows an icon-only collapse toggle to the left of its title.
- The dashboard shows the sections "Polls", "Events" and "Lists" in this order, and a group card shows its counts in the order polls, events, lists.
- An accepted child event has no dashboard row. A pending child event shows under "Waiting for you" and names its parent event there; a top-level event there names none.
- An open follow-up poll shows under "Polls" for an accepted participant of its event, a person with "pending" and a group member without participation.
- A follow-up poll row on the dashboard and on "All polls" names its event; a top-level poll row names none.
- A list of a past event is missing from the lists section.
- The sections "Polls", "Events" and "Lists" show their "Show all" link and their "Create" button also when they are empty, and the targets of these links open.
- Collapsing a section hides its content; the content shows again after expanding.- After joining one event of a group through its link, the group shows under "Groups" with the guest mark and the counts 0 for polls, 1 for events and 0 for lists the person may not open.
- A group with three polls of which the person may open one shows the poll count 1 on the guest card.
- After the person joins the group as a member (F-04), the guest mark disappears from its card and the group shows its full counts.
- Without an own poll, event or list without a group, the card "Without groups" is missing.
- The card "Without groups" counts only open polls, upcoming events and active lists.
- An own standalone poll and event appear under "Polls" and "Events" for the organizer and for nobody outside its link.
- After withdrawing from a poll, it is missing from "Waiting for you", from the current polls and from the open poll count of its group card.

#### F-23 Notifications (Secondary)

**User goal:** Learn what has happened without checking everything.

**Rules:**
- A bell in the header shows in-app notifications for: invitation to a group, new poll, new event, fixed date, moved event, new comment in a list with one's own claim, claim or release by another person on one's behalf, membership request of a guest (to the group owner).
- New notifications appear live. The person marks them as read.
- The app sends no emails for these, except the summary email for fixed dates (F-30).

**Acceptance criteria:**
- After fixing a date, the bell shows an unread notification to every accepted person.
- "Mark all as read" sets the counter to zero.
- Creating a standalone poll or event notifies no group member.

#### F-24 Interface language (Secondary)

**User goal:** Use the app in English or German.

**Rules:**
- On a first visit, the app picks the language from the browser. If the browser asks for neither English nor German, or sends no language, it uses German. German is the default language of the app.
- A language switch on the start page and in the settings (F-02) changes the language.
- A logged-in account keeps its choice across devices.
- The login email uses the account's language.
- Content that people write (titles, items, comments) is not translated.

**Acceptance criteria:**
- A browser set to German shows the start page in German on the first visit.
- A browser set to French shows German.
- A browser set to English shows the start page in English on the first visit.
- A browser that sends no language shows German.
- After switching to German in the settings, a login on another device shows German.
- The login email for an account set to German is in German.

#### F-25 Search and quick actions (Secondary)

**User goal:** Jump to a group, poll, event or list, or start a common action, without clicking through pages.

**Rules:**
- The header carries a search field in the middle; on narrow screens it shows as a search icon. Cmd+K on Mac and Ctrl+K elsewhere opens and closes the palette, Esc closes it.
- Without input, the palette shows the quick actions "New group", "New poll", "New event", "New list", "All polls", "All events", "All lists", "Dashboard", "Settings" and "Friends". Typing filters them.
- From two letters on, the palette also searches the titles of groups, polls, events and lists, grouped by type with a heading in this order (F-22). Groups cover member groups and guest groups (F-22). Each type shows at most five results. A poll carries the icon of its type, and an event its date in the short row form.
- Results only contain records the person may open: their groups and guest groups, the polls and events of those groups by the rules of F-06, F-10 and F-12, their own standalone polls and events (F-29), the events and polls reached through an invite link (F-26, F-27) with their group as guest group, and the lists by the rules of F-13.
- The arrow keys move through the entries and Enter opens the selected one. While searching, the palette shows a loading state; without results it says so.

**Acceptance criteria:**
- Searching requires a login.
- An empty query or a single letter returns no records, only the quick actions.
- "gig" finds the group, poll, event and list with "gig" in their title, each with its heading and link.
- A poll, event or list of a group the person is not a member of never appears, unless the person reached it through an invite link or by the rules of F-13.
- An event list or follow-up poll appears for every member of the event's group, whatever their participation, and for nobody outside it.
- With seven matching polls, the palette shows five.
- The palette shows the headings in the order groups, polls, events, lists.
- An own standalone poll and event appear for the organizer and for nobody else without a link.
- A guest group reached through an event or poll link is found by its name; a group the person does not reach never appears.
- Member and guest groups together show at most five, each group once.

#### F-26 Event invite link (Secondary)

**User goal:** Bring people into a single event without adding them to the group.

**Rules:**
- The event page header carries a "Share" button that opens a dialog. The dialog shows the invite link with "Copy". Organizer, owner and admins of an event create one invite link per event there, copy it, regenerate it and revoke it. The page has no separate invite link section. Other people see no "Share" button. The old link shows "Not found" after revoking or regenerating. People who already joined keep their access.
- The "Share" dialog of an event also invites by email: the invite field of F-04 takes friends and email addresses, up to 50 at once. Every recipient gets their own login link mail (F-01); no other email type is used. The app creates a shadow account if needed and saves the person as a friend (F-05). Sending neither needs nor creates the invite link, and the mail carries no invite token. Access starts at once, without following the mail and as through the invite link: to the topmost ancestor and the shared item, without group membership. A person who withdrew from a poll is back in its audience. Someone who may open the item already gets no new access. The mailed link lands on the item and works for 30 minutes; after that, a new login link still opens it. Revoking or regenerating the invite link keeps the access. Who may manage the invite link may invite by email, at most six times per minute.
- The link is always open. A logged-in account joins with one click. A guest joins with a name only, or logs in through the regular login (F-01): email with login link, password or passkey. A password or passkey login joins at once and lands on the event. The join page warns that a name-only account loses access at logout.
- The hierarchy is: poll, the events fixed from it (F-09), their child events and follow-up polls (F-12), and the lists of an event. Joining through any invite link (this one or F-27, including the link of a follow-up poll or a child event) grants access to the topmost ancestor of the shared item, without group membership: a child event or follow-up poll leads to its source event, an event fixed from a poll leads to that poll, and the chain continues up to an item without a parent. The guest opens that ancestor and everything below it like a member: events fixed from a poll, child events, follow-up polls, lists, claims and attendance days, whatever their participation status.
- The guest also keeps direct access to the shared item itself and lands on it.
- A link guest accepts or declines, comments, answers follow-up polls and claims items like a member. They never edit or delete, never see the group's other items or its members, and see the group only as the restricted group page.
- The event shows link guests among its participants. The event belongs to its real group, which the link guest sees as a guest group under "Groups" (F-22). A standalone event (F-29) has no group: only its organizer and its link guests open it, and it shows no guest group. Their events and polls appear in "Waiting for you" and the dashboard sections of F-22 where those rules apply, and in search (F-25).

**Acceptance criteria:**
- A member without the manager role cannot create, regenerate or revoke the link and sees no "Share" button on the event.
- The organizer opens the "Share" dialog in the event header, creates the link and copies it from the dialog.
- A guest who joins with a name only lands on the event and stays logged in on this browser.
- A guest who joined with a name only stays logged in after the session ended.
- A guest who joins with an email gets access only after following the login link.
- A link guest opens a child event and the event's follow-up polls and lists without accepting the event.
- A child event link guest lands on the child event and opens its parent event, and the poll the parent was fixed from, if any.
- A link guest sees no event outside the granted ancestor chain, neither on the restricted group page nor by direct address (it shows "Not found").
- The restricted group page shows the group name and only the polls, events and lists the person may open, in this order. It shows no members list, no settings, no "Share" button and no actions "New poll", "New event" and "New list".
- Items outside the person's access never appear on the restricted page, not even their count or title.
- Opening a group without access to any of its items shows "Not found".
- A link guest never edits the group or its items.
- An owner or admin who invites the link guest as a member (F-04) turns the guest into a member; the guest mark disappears and the full group page opens.
- After revoking or regenerating, the old link shows "Not found".
- A link guest can accept the event but not edit it.
- A standalone event shows "Not found" to everyone except its organizer and its link guests; a link guest opens it after joining, without edit rights.
- An account with a password or passkey logs in on the join page and lands on the event with access.
- A manager invites by email: every recipient gets one login link mail in their language, else the sender's, and opens the event right away without group membership. Following the mail lands on the event.
- After the mailed login link has expired, a new login still opens the event.
- Mailing the same person twice grants access once, and mailing a person who may already open the event grants nothing.
- Inviting by email creates no invite link.
- Inviting by email to a standalone item gives access to it, and to a child event or follow-up poll also to its topmost ancestor.
- A member without the manager role, a link guest, an outsider and a guest without login cannot invite by email.
- An invalid or repeated address or more than 50 recipients sends nothing.
- A seventh send within a minute is refused.
- Friend suggestions reach the "Share" dialog for managers only.

#### F-27 Poll invite link (Secondary)

**User goal:** Let people answer a single poll without adding them to the group.

**Rules:**
- The poll page header carries a "Share" button that opens a dialog, as in F-26. Organizer, owner and admins of a poll create, copy, regenerate and revoke one invite link per poll there. Other people see no "Share" button.
- The dialog also invites to the poll by email, by the rules of F-26: same invite field, login link mail, friend entry, access at once, limit and permission.
- Joining follows F-26: one click when logged in, otherwise name only or the regular login (F-01) with login link, password or passkey; a password or passkey login joins at once and lands on the poll.
- Joining grants access to the topmost ancestor of the poll by the rule of F-26 and to everything below it, whatever the guest's participation status. For a poll that is the topmost poll, its fixed events with their child events, follow-up polls and lists. For a follow-up poll it is the source event and the poll that event was fixed from, if any. The guest also keeps direct access to the poll itself and lands on it. A link guest belongs to the poll's respondents and counts in totals and the best option.
- A link guest answers the poll but never edits, closes or fixes it, and sees the group only as the restricted group page (F-26).
- A person who withdrew from the poll (F-08) and joins again through its link is back in the audience and opens the poll.
- A standalone poll (F-29) has no group: only its organizer and its link guests open it, and it shows no guest group.

**Acceptance criteria:**
- A logged-in account without group membership answers the poll right after joining through the link.
- A link guest opens an event fixed from the poll, but no other event of the group.
- A revoked link shows "Not found".
- A link guest opens a child event of a fixed event and the fixed event's follow-up polls and lists without accepting it.
- A guest who joins through the link of a follow-up poll lands on the follow-up poll, opens the source event and the poll the source event was fixed from, and answers the follow-up poll without accepting the source event.
- The poll owner opens the "Share" dialog in the poll header, creates the link and copies it from the dialog.
- The poll and its fixed events appear on the restricted group page of their group (F-26), in the dashboard sections of F-22 and in search.
- The restricted group page shows the poll and its fixed events, and no other poll or event of the group.
- A member who withdrew from the poll and joins through its link opens the poll again.
- A standalone poll shows "Not found" to everyone except its organizer and its link guests; a link guest opens it after joining, without edit rights.
- An account with a password or passkey logs in on the poll's join page and lands on the poll with access.
- A manager invites to the poll by email under the criteria of F-26: the recipient opens the poll right away, and the mailed login link lands on it.
- A person who withdrew from the poll and is invited to it by email opens the poll again.

#### F-28 All lists (Secondary)

**User goal:** Find any list one may open, also past ones, in one place.

**Rules:**
- The page "All lists", reached from the dashboard link (F-22), shows the list rows (F-22) of all lists the person may open by the rules of F-13, active and past. A row names no event the person may not open. The empty page offers "New list".
- Filters: "Owned or claimed by me" (the person owns the list or has a claim on it), "Tasks only", and a switch between active and all lists. The default is active.
- Lists the person may not open never appear.

**Acceptance criteria:**
- A past list appears only after switching to "all".
- "Owned or claimed by me" hides a list that the person neither owns nor has a claim on.
- "Tasks only" hides a list without tasks.
- A list of a group the person is not a member of never appears.

#### F-29 Without groups (Secondary)

**User goal:** Reach one's own polls, events and lists that belong to no group.

**Rules:**
- Polls, events and lists can be standalone, without a group. A standalone poll or event is visible only to its organizer and to people who joined through its invite link (F-26, F-27); only the organizer manages it. The follow-up polls and lists of a standalone event open to the same people, whatever their participation status.
- The dashboard shows the virtual group "Without groups" as a card in the groups section (F-22). It appears only when the person owns at least one poll, event or list without a group. It appears nowhere else: the placement picker when creating a poll, event or list offers "Standalone", not "Without groups".
- The card counts open polls, upcoming events and active lists. It stays when only closed or past items are left, since its page is the way back to them.
- Its page has an action bar with "New poll", "New event" and "New list" and shows one empty state like the group page when it has no item. Upcoming events come soonest first, past events latest first.
- Its page lists only the person's own standalone polls, events and lists, in this order (F-22), follow-up polls and child events excluded. Items reached through invite links (F-26, F-27) do not appear there, also not standalone ones of other people.
- Deleting a standalone poll or event returns to the dashboard.
- On a person's own poll, event or list that has no group and no parent event, the label "Standalone" links to "Without groups", and the back link leads there.
- Hidden items stay "Not found".

**Acceptance criteria:**
- An own standalone poll and event appear on the page "Without groups"; a standalone poll or event of another person joined through its link does not.
- A list of the person without a group appears on the page "Without groups"; a list of another person does not.
- The page "Without groups" shows polls before events and events before lists.
- The page "Without groups" shows upcoming events soonest first, then past events latest first.
- "New event", "New poll" and "New list" opened from "Without groups" are marked to return there, and only then.
- The card "Without groups" stays with counts of zero when only a closed poll, a past event or a past list is left.
- Without an own poll, event or list without a group, the dashboard shows no card "Without groups".
- After joining an event through its link, the event does not appear on the page "Without groups".
- The placement picker when creating a poll, event or list offers "Standalone" and the person's own groups, never "Without groups".
- Deleting a standalone poll or event leads to the dashboard with a confirmation message.
- Only an own standalone poll, event or list links to "Without groups"; another person's, a group item, a sub-event, a follow-up poll and an event list do not.
- Opening an item of a revoked or unreached link shows "Not found".

#### F-30 Email on fixed dates (Secondary)

**User goal:** Learn the final date without opening the app.

**Rules:**
- When an organizer fixes one or more dates of a date finder (F-09), the app queues one summary email per recipient that lists the dates of that fixing action in calendar order, however many dates were fixed. A repeated fixing on an open poll mails only the dates it newly fixed.
- Recipients are the accepted and pending participants (F-09) with an email address. The person who fixed the dates gets no email, and neither does a person who may not view the event (section 8).
- People without an email address are skipped. Without a remaining recipient, no email is sent.
- The email is in the recipient's interface language (F-24) and links to the poll. The bell notification (F-23) stays as is.
- A rejected fixing sends no email.

**Acceptance criteria:**
- After fixing one date, each accepted and pending participant with an email receives one email; declined, unanswered people and the acting person receive none.
- After fixing three dates, each recipient receives one email that lists all three dates in calendar order.
- After a second fixing of other dates on an open poll, each recipient receives a second email that lists only the newly fixed dates, and each gets one notification per event.
- A participant without an email address receives nothing and fixing still succeeds.
- Fixing a date with no recipient left sends no email.
- A recipient with language German receives the email in German, one with English in English.
- A closed poll, an option of another poll, an already fixed option or a missing permission sends no email.
- A participant who left the group before the fixing receives no email.

#### F-31 All polls (Secondary)

**User goal:** Find any poll one may open, also closed ones, in one place and start a new poll from there.

**Rules:**
- The page "Polls" shows the polls the person may open by the rules of F-06 and F-22, including their own standalone polls (F-29) and the follow-up polls they see (F-12): polls they withdrew from (F-08) are left out. The default is open polls.
- Filters: "Unanswered" (the person answered none or only some options), "Organized by me" (the person organizes the poll), and a switch between open and all polls, which adds closed ones.
- Filters combine. The page has a button "New poll" that leads to the placement picker ("Standalone" or one of the own groups) for a new poll, and the empty page offers it too.
- The page shows the poll rows of F-22; the row of a follow-up poll names its source event when the person may open it.
- Polls the person may not open never appear.

**Acceptance criteria:**
- A closed poll appears only after switching to "all".
- A poll row carries its type, whether it has a fixed date, the own progress and the source event, and says whether its answer deadline has passed.
- A row and the fixed dates of a poll name no parent or source event the viewer cannot open.
- "Unanswered" shows a poll with no or partial answers and hides a fully answered one.
- "Organized by me" hides a poll that another person organizes.
- A poll of a group the person is not a member of and a poll the person withdrew from never appear.
- A follow-up poll appears for a member of its group, whatever their participation in the event.
- Active filters combine with AND.
- An own standalone poll appears; a standalone poll of another person without a link does not.

#### F-32 All events (Secondary)

**User goal:** Find every event one takes part in, also past ones, in one place and start a new one from there.

**Rules:**
- The page "All events" shows the events the person may open by the rules of F-22 (events of their groups, their own standalone events (F-29) and events reached through an invite link) and where their participation is "accepted" or "pending". Withdrawn and declined events and child events do not appear.
- Filters: "Accepted only" (the person accepted), and a switch between upcoming and all events. The default is upcoming.
- The button "New event" leads to the placement picker ("Standalone" or one of the own groups) for creating an event, and the empty page offers it too.
- The page shows the event rows of F-22 with the own status, past events dimmed and marked.

**Acceptance criteria:**
- Events of a group the person is not a member of never appear.
- Every row carries the own status, and a past event is marked.
- A past event appears only after switching to "all".
- "Accepted only" hides an event the person has not accepted yet.
- An event the person declined or withdrew from, and a child event, does not appear.
- An own standalone event appears; a standalone event of another person without a link does not.

#### F-33 Privacy policy and legal notice (Secondary)

**User goal:** Learn who runs the app and how it handles personal data, without logging in.

**Rules:**
- The privacy policy at /privacy and the legal notice at /legal-notice are public. Guests see them in the website layout, logged-in accounts in the app layout.
- The site footer links to both pages, so the start page links to both.
- Both texts exist in English and German and follow the language switch (F-24). They use formal legal language, and the German text uses the formal address. The German pages are titled "Impressum" and "Datenschutzerklärung".
- The operator's name has a configured default, the site owner. Address and email come from the configuration only (LEGAL_OPERATOR_NAME, LEGAL_OPERATOR_ADDRESS, LEGAL_OPERATOR_EMAIL). The legal notice shows only the values that are set. The privacy policy names the operator's email as contact when it is configured, otherwise it refers to the operator named in the legal notice.
- The privacy policy is short and has seven blocks: controller, personal data processed, purpose and legal basis, recipients, cookies and local storage, retention and deletion, and data subject rights under the revFADP and GDPR including the complaint to the Swiss FDPIC or the local authority.
- The data covered are email, name, language, the password stored only as a hash, for each passkey its public key, the name the person gave it and the date of last use, the personal calendar feed link (F-34), entered content, and the email address or name that other people enter about a person when they invite them or add them as a friend. Technical data are the IP address and browser details in login sessions and server logs.
- The policy names the only three kinds of emails: login link, email address confirmation link and the summary of fixed dates (F-30). Cookies and browser storage are strictly necessary, with no tracking and no third-party content. Browser storage consists of the theme setting and the technical page state of the framework, both strictly necessary.
- The policy states who sees what: other users of the person's groups, lists, polls and events and people who hold a share or invite link see the person's name, while only group owners and admins see email addresses.
- Data stays while the account exists, and hosting and email providers process it on behalf of the operator. Because the app has no account deletion yet, a person asks for deletion by email to the operator.

**Acceptance criteria:**
- A guest and a logged-in account can open the privacy policy and the legal notice.
- Both pages receive the operator's name, address and email from the configuration.
- With no operator details configured, both pages still open and receive no operator details.

#### F-34 Calendar feed (Secondary)

**User goal:** See own events and reserved poll dates in the personal calendar app.

**Rules:**
- In the settings, the person turns on a personal feed link, copies it or subscribes through a webcal link, regenerates it (the old link stops working) and revokes it.
- The feed works without login. Anyone with the link reads its content, so the settings hint says to keep the link private.
- Events the person can see with participation "accepted" appear as confirmed, and events with participation "pending" appear as tentative. Child events count like other events.
- Each option of an open poll that the person answered "yes" or "maybe" appears as a tentative entry titled "Reserved: {poll title}" (German "Reserviert: {poll title}") as long as the option is not fixed. This applies to date finder and attendance polls. Closing the poll, fixing the option or withdrawing from the poll removes the entry.
- Timed entries carry the person's time zone (F-02), and the feed declares it as the calendar's time zone. Options and events without a start time appear as all-day entries. Entry texts follow the person's language (F-24).

**Acceptance criteria:**
- An unknown or revoked link returns 404, and after regenerating, the old link returns 404.
- An accepted event appears as confirmed, a pending one as tentative, and a declined one does not appear.
- An event the person no longer has access to does not appear.
- A "yes" option and a "maybe" option of an open poll appear as reserved, and a "no" option does not.
- Closing the poll or fixing the option removes the reserved entry. The fixed event appears instead when the person accepted it or has it pending.
- An option without a time appears as an all-day entry.
- For a person in Europe/Zurich, an event at 19:00 Zurich time appears at 19:00 with time zone Europe/Zurich, and the feed declares Europe/Zurich.

#### F-35 Roles (Secondary)

**User goal:** See who does what, for example who plays drums and who plays keyboard.

**Rules:**
- Each person has at most one free-text role of at most 50 characters per topmost parent. A follow-up poll belongs to its source event, a sub-event to its parent event and a fixed event to its origin poll, and this chain leads up until an item has no parent. The group is never a parent. A poll without a parent holds its own roles.
- All polls and events under the same topmost parent show the same role.
- A muted line under the name shows the role in date finder and attendance poll tables and in the participant lists of the event page. The calendar view shows no roles.
- Owner, admins and organizer of the topmost parent set the role of everyone on the lists of the page; for a standalone topmost parent, only its organizer sets other people's roles. Everyone else who may open the item sets only their own. A role is set only for a person on the lists of that poll or event.
- People who may edit a line click it and type. Enter or leaving the field saves, Esc cancels, and an empty field removes the role. They see a faint "Add role" on an empty line, everyone else sees an empty line. Editing and saving keep the row height.
- Roles can also be set on closed polls, done rows (F-06) and past events.
- Deleting a topmost parent poll or event also deletes its roles, even when events fixed from a poll remain. Deleting an item below it keeps them.
- Other viewers of the same page see a change right away (F-21). A live update that arrives while someone types a role applies after they leave the field.

**Acceptance criteria:**
- A role set on a concert event also shows in its follow-up poll and its sub-event and not in an unrelated poll of the same group.
- A role set in a poll without a parent shows on an event fixed from it.
- A regular member sets their own role and is refused for someone else's, and a manager of the topmost parent can change it.
- A role of 51 characters is refused.
- Saving an empty field removes the role.

## 6. Structure

**Navigation:** header with logo (leads to the dashboard), search and quick actions (F-25), notifications (F-23) and user menu (settings, friends, logout). There is no permanent sidebar; groups, events and lists link to each other on their pages.

**Detail page header:** the group, event, poll and list pages share one header: back link, date block (events), status badges, title, linked parent, one line with details, the group (events, polls and lists), the organizer (events and polls), description and the actions. The actions have one size and style and keep this order: "Chat", "Share", "Edit" (groups: "Settings"), the page's main action ("Close poll" or "Reopen poll", "Add item", "Request membership"), then "Withdraw" or "Leave group". Each page shows the actions it has and the person may use.

**Action bar:** the group, event and "Without groups" pages share one bar of create actions below the header, with one style: "New poll", "New event" and "New list", on events "New follow-up poll", "Add sub-event" and "New list". It holds only what the person may create. Sections carry no create buttons of their own.

**Pages:**
- **Start page:** public page with login form (F-01) and language switch (F-24). The heading reads "Find dates, organize events and share bring lists." (German "Termine finden, Events organisieren und Bringlisten teilen."), followed by a subtitle on finding dates, follow-up dates, tasks and the personal calendar (F-34). A fixed illustration shows the chain in three steps: "Find a date" (poll table with roles, row order and the fix selection row, F-06, F-09, F-35), "Create the event" (editable event title, acceptances, calendar entry, F-09, F-34) and "Take on a task" (list with claims, F-15). Below, a feature showcase presents one card each, with a headline and a short text on what the person achieves, for the calendar feed (F-34), big groups (F-06, F-35), the calendar view (F-06), the attendance poll (F-07), follow-up polls (F-12), groups (F-03, F-23) and lists (F-13 to F-15). Every card carries a small static demo shaped like the real screen: a subscribed calendar, a poll table with roles and totals, the poll week view next to a separate mock agenda that the app does not read, an attendance poll with daily totals, an event with its follow-up poll and child events, a group with a notification, and list items with claims. A maybe answer in a demo always carries a note badge. The demos make no requests, take no focus and are hidden from screen readers.
- **Dashboard:** F-22, actions "New group", "New poll", "New event" and "New list", links "All polls", "All events" and "All lists".
- **All polls:** list of all polls the person may open, with filters and the button "New poll" (F-31).
- **All events:** list of all events the person may open, with filters and the button "New event" (F-32).
- **All lists:** rows of all lists the person may open, with filters (F-28).
- **Without groups:** virtual group page with the action bar and the person's own polls, events and lists without group (F-29).
- **New group:** name and invitations (F-03, F-04).
- **Group:** header action bar with "Share" (F-04), members with invite (F-04), action bar, polls, upcoming and past events, group and event lists. Link guests see a restricted version with the group name and only the items they may open, without members, settings, "Share" and create actions (F-26, F-27).
- **Group settings:** name, option, membership requests, members with roles and "Share", delete (F-03, F-04).
- **Poll:** description, response grid with row order and "Mark as done", best option, "Fix date" in the answers toolbar, "Chat" button, "Share" in the header action bar (F-06, F-07, F-09, F-27).
- **Poll edit:** the "New poll" page in edit mode with the same components: title, description, options, delete (F-08).
- **Event:** key details, action bar, participation with one's own accept or decline, follow-up polls, child events, lists, "Share" in the header action bar, edit (F-10 to F-12, F-26).
- **Event edit:** the "New event" page in edit mode with the same components, delete (F-10).
- **List:** items with claims, comments, "Chat" button, attendance day, "Share" in the header action bar (F-13 to F-15, F-18 to F-20).
- **List edit:** the "New list" page in edit mode with the same components: title, description, date, add setting, custom fields, attendance link, duplicate, delete (F-14, F-16 to F-18).
- **Shared list:** view for guests with login on the same page (F-19).
- **New poll:** title, description, type, granularity, option calendar and option rows; from a group or, as a follow-up, from an event (F-06, F-07, F-12).
- **New event:** title, date, time, end date, end time, location, description (F-10).
- **New list:** placement, title, description, date, add setting (F-13, F-14).
- **Settings** and **Friends:** F-02, F-05, language switch (F-24).
- **Privacy policy** and **Legal notice:** public pages at /privacy and /legal-notice, linked from the site footer (F-33).

Editing items happens in a dialog. Creating a group, a poll, an event or a list has its own page, reached from the group, the event, the dashboard or an "All ..." page, with a cancel action that returns to where the person came from.

**Main flows:**
1. **Find a gig date:** open the group, "New poll", create a date finder with four dates. Members respond. The organizer chooses "Fix date", selects one date and confirms. The event is created with the acceptances.
2. **Rehearsals for the gig:** open the event, "New follow-up poll", date finder with time slots on several evenings. The group members respond; whoever answers for the first time without having accepted the gig is asked whether to accept it too. The organizer fixes three slots; three rehearsals appear under the event.
3. **Distribute tasks and things to bring:** open the event, "New list", enter items such as "PA system", "Extension reel" or "Drinks, 2 crates". Everyone who opens the event claims; the organizer assigns the remaining items.
4. **Single date:** open the group, "New event" with date and time. Members accept or decline on the dashboard or in the event.
5. **Decline after accepting:** open the event, open the status chip, "Decline…", confirmation with one's own claims, confirm. The items are free again.
6. **Taking part from outside:** open the list, create the share link and share it. A guest claims an item and logs in on the same page.

## 7. Data

- **Account:** email (text, required, unique), name (text, required from the first login), password (optional), language (choice: English, German, required), time zone (IANA zone, F-02), calendar feed link (text, optional, F-34).
- **Friend:** account (required), befriended account (required), display name (text).
- **Group:** name (text, required), owner (account, required).
- **Membership:** group, account, role (choice: owner, admin, member, required), accepted at (date, empty until the first login).
- **Membership request:** group, account (both required). At most one per account and group; removed when the owner accepts or declines (F-03).
- **Poll:** group (optional; standalone without one, F-29), organizer (account, required), title (text, required), description (text, optional, up to 5000 characters), type (choice: date finder, attendance, required), mode (choice: by day, time slots, required), closed at (date), event (optional, for follow-up polls), answer deadline (UTC timestamp, optional), auto-close (yes/no).
- **Poll option:** poll (required), date (required for by-day options), start and end (UTC timestamps, required for time slots), label (text), fixed (yes/no).
- **Response:** option, account, answer (choice: yes, maybe, no, required). At most one response per account and option.
- **Poll option note:** option, account (both required), note (text, at most 200 characters), separate from the answer. At most one per account and option (F-06).
- **Poll withdrawal:** poll, account (both required). At most one per account and poll (F-08).
- **Poll row:** poll, account (both required), position in the shared row order (number, optional), done since (timestamp, optional). At most one per account and poll (F-06).
- **Person role:** event or poll as topmost parent (exactly one, required), account (required), role (text, required, at most 50 characters). At most one per account and topmost parent (F-35).
- **Event:** group (optional; standalone without one, F-29), organizer (account, required), title (text, required), description (text), location (text), start (date, or UTC timestamp when it has a time, required), end (date or UTC timestamp, required, defaults to the start), origin (poll option, optional), parent event (optional, one level).
- **Participation:** event, account, status (choice: accepted, pending, declined, required). At most one participation per account and event.
- **List:** title (text, required), description (text), owner (account, required), group or event (each optional, at most one), date (date), members can add items (yes/no), share link (text, optional), attendance day (option of an attendance poll, optional).
- **Item:** list (required), name (text, required), quantity (number, optional), unit (text), notes (text), date (date), attendance day (optional), custom field values.
- **Claim:** item, account, quantity (number, required for items with a quantity). At most one claim per account and item.
- **Custom field:** list (required), name (text, required).
- **Comment:** list, item, event or poll (exactly one, required), author (account, required), text (required), timestamp.
- **Thread read mark:** account, thread (list, event or poll, required), last read at (timestamp). At most one per account and thread (F-20).
- **Notification:** account, type (choice per F-23), reference, read at (date).
- **Access grant:** account (required), event or poll (exactly one, required), joined via (link). At most one grant per account and event or poll (F-26, F-27). A join through any invite link, an email invite from the "Share" dialog, or a login through a list share link (F-19), creates a grant for the topmost ancestor and one for the shared item itself. Events and polls carry an optional invite link.

Groups, lists, items, polls, events and custom fields appear in URLs with random identifiers instead of sequential numbers, so nobody finds other people's content by trying numbers.

## 8. States and edge cases

- **No groups and lists:** the dashboard explains both entry points and offers "New group" and "New list".
- **Nothing waiting:** "Waiting for you" shows the common empty state with a check icon and the heading "All caught up." (F-22).
- **Group without other members:** the group shows the invite form prominently.
- **Empty list:** shows the action "Add first item" or, without the right to add, a note that the owner has not added anything yet.
- **Everything claimed:** the list shows "All taken".
- **Poll without responses:** fixing is possible; the events then have only the organizer as participant if they answered yes.
- **Poll closed:** the grid is read-only and shows the fixed options highlighted.
- **Fixing without a selection:** the confirmation stays disabled.
- **Event without acceptances:** lists and follow-up polls can be created by the people who may create them, and the page shows no note.
- **Event past:** accepting and declining are disabled, lists stay readable.
- **Child event:** shows no "New follow-up poll" action; lists can still be created.
- **Group settings without admin role:** a member sees "Not found".
- **Event moved:** the edit form asks whether to reset acceptances to "pending" or keep them; claims stay in both cases.
- **Decline without claims:** the first answer needs no confirmation; switching a given answer always asks (F-11).
- **Status set for another person:** claims stay, also on "declined".
- **Withdrawn from a poll or event:** the poll shows "Not found" to the person; the event stays reachable for group members and link guests without a participation status (F-08, F-11).
- **Claim above the remaining quantity:** rejected with the remaining quantity in the message.
- **No access:** a list, poll or event without permission shows "Not found", so its existence stays hidden. An event or poll invite link gives permission for the topmost ancestor of the shared item, everything below it and the shared item itself, never for the group's other items or members. The group appears to the link guest as a restricted page with only the permitted items, and a group without any permitted item shows "Not found" (F-26, F-27).
- **Revoked event or poll invite link:** the join page shows "Not found"; people who joined keep their access.
- **Invalid share link:** shows a note that the link is no longer valid.
- **Expired login link:** shows a note with the action "Request new link".
- **Attendance link without an attendance poll in the group:** the field does not appear.
- **Live update connection lost:** the app shows a note and refreshes after reconnecting.
- **Link in free text:** a web address (http, https or www) in an event or list description, an item note or a comment shows as a link that opens in a new tab. Sentence punctuation after the address stays outside the link, and other schemes such as javascript: stay plain text.

## 9. Non-functional requirements

- **Language:** English and German (F-24). Dates follow the active language: 15.10.2026 in German, 15 Oct 2026 in English. Event dates always carry the year, for example "Mi, 13. Jan. 2027, 19:00" in German and "Wed, 13 Jan 2027, 19:00" in English (F-10). Times in 24-hour format in both.
- **Time zones:** the app stores times as UTC and shows them in the viewer's time zone. That is the account setting when logged in and the browser's time zone otherwise, for example on invite join pages. Entered times count in the time zone of the person entering them, and emails (F-30) use the recipient's time zone. Dates without a time (all-day events, by-day options, item dates) carry no time zone and show the same day everywhere. A time slot appears on the day of its start in the viewer's time zone.
- **Devices:** mobile first from 375 px width for all functions, desktop up to 1440 px without functional differences. No horizontal scrolling except in the poll's response grid.
- **Accessibility:** WCAG 2.2 level AA, including the response grid.
- **Legal:** Swiss Federal Act on Data Protection (revFADP) and GDPR, privacy policy and legal notice as public pages (F-33).
- **Volume:** groups up to 50 members, polls up to 60 options, lists up to 200 items. Expected usage: about 5 groups per account and about 5 polls, events and lists each per group per year. Pages load in under 1 second, live updates appear in under 2 seconds.
- **Hosting:** the app runs on https under bringathing.com behind one TLS-terminating proxy. Production forces https and the host of APP_URL for generated links, and the session cookie is secure. By default only the connecting proxy is trusted for client IPs. Passkeys are bound to the host of APP_URL. The www host must redirect to the apex host at the proxy or DNS level.

## 10. Out of scope

- Two-way calendar synchronization and importing from calendars
- Private messages outside the threads of events, polls and lists
- Costs, fees and splitting expenses
- Setlists and other occasion-specific content
- Native apps
- Poll responses without an account; an invite link guest always gets an account, if only with a name (F-26, F-27)
- Recurring events and automatically recurring lists (duplication only)
- Emails other than the login link, the email address confirmation link and the summary of fixed dates (F-30). Automatic reminders are listed under "Later".
- Status fields for lists and items; past is derived from the date
- More than one level of child events
- **Later:** QR codes for share and invite links, automatic deletion of old polls and lists, list expiry after the event, Excel export of poll results, event participation and list items, a participant limit per poll option that counts only yes answers and not maybe, participant lists hidden from everyone but admins, and automatic reminders.

## 11. Open questions

- **Logout on one device:** logging out ends the remembered login of the account on its other devices as well, because the account holds a single remember token. Per-device tokens would avoid this (F-01).
- **Account deletion by the person themselves:** the privacy policy sends deletion requests to the operator by email because the app has no self-service account deletion (F-33).
