declare namespace App {
namespace Data {
export type AttendanceDayData = {
option_id: number,
poll_slug: string | null,
poll_title: string | null,
date: string | null,
starts_at: string | null,
label: string | null,
available_user_ids: number[],
unavailable_user_ids: number[],
};
export type AttendanceOptionData = {
id: number,
poll_title: string,
date: string | null,
starts_at: string | null,
label: string | null,
};
export type ClaimTargetData = {
user_id: number,
name: string | null,
};
export type CommentData = {
id: number,
body: string,
user_id: number,
user_name: string | null,
created_at: string,
can_delete: boolean,
};
export type CustomFieldData = {
id: number,
slug: string,
name: string,
};
export type CustomFieldValueData = {
custom_field_id: number,
value: string | null,
};
export type DashboardClaimData = {
roster_slug: string,
roster_title: string,
item_name: string,
quantity: number | null,
unit: string | null,
date: string | null,
};
export type DashboardData = {
waiting: App.Data.DashboardWaitingData[],
upcoming: App.Data.DashboardEventData[],
claims: App.Data.DashboardClaimData[],
polls: App.Data.DashboardPollData[],
lists: App.Data.DashboardListData[],
groups: App.Data.DashboardGroupData[],
withoutGroup: App.Data.DashboardWithoutGroupData | null,
};
export type DashboardEventData = {
slug: string,
title: string,
group_slug: string | null,
group_name: string | null,
date: string | null,
starts_at: string | null,
location: string | null,
is_past: boolean,
is_from_poll: boolean,
parent_event: App.Data.EventSummaryData | null,
accepted_count: number,
pending_count: number,
own_status: App.Enums.ParticipationStatus | null,
};
export type DashboardGroupData = {
slug: string,
name: string,
is_guest: boolean,
role: App.Enums.GroupRole | null,
member_count: number | null,
open_poll_count: number,
upcoming_event_count: number,
active_list_count: number,
};
export type DashboardListData = {
slug: string,
title: string,
date: string | null,
claimed_count: number,
item_count: number,
is_shared: boolean,
is_past: boolean,
group_name: string | null,
event_title: string | null,
event_slug: string | null,
};
export type DashboardPollData = {
slug: string,
title: string,
type: App.Enums.PollType,
uses_time_slots: boolean,
status: App.Enums.DashboardPollStatus | null,
group_name: string | null,
answered: number,
total: number,
answered_count: number,
audience_count: number,
is_closed: boolean,
is_fixed: boolean,
answer_deadline: string | null,
deadline_passed: boolean,
source_event: App.Data.EventLinkData | null,
};
export type DashboardWaitingData = {
kind: App.Enums.DashboardWaitingKind,
slug: string,
title: string,
poll_type: App.Enums.PollType | null,
uses_time_slots: boolean | null,
group_slug: string | null,
group_name: string | null,
answered: number | null,
total: number | null,
date: string | null,
starts_at: string | null,
accepted_count: number | null,
source_event: App.Data.EventSummaryData | null,
parent_event: App.Data.EventSummaryData | null,
};
export type DashboardWithoutGroupData = {
lists_count: number,
polls_count: number,
events_count: number,
};
export type EntityInviteLinkData = {
url: string | null,
};
export type EntityJoinData = {
token: string,
kind: string,
title: string,
organizer_name: string | null,
date: string | null,
starts_at: string | null,
is_authenticated: boolean,
has_email: boolean,
link_expires_in_minutes: number,
};
export type EventClaimData = {
item_name: string,
quantity: number | null,
unit: string | null,
roster_slug: string,
roster_title: string,
};
export type EventData = {
id: number,
slug: string,
title: string,
description: string | null,
location: string | null,
date: string | null,
starts_at: string | null,
end_date: string | null,
ends_at: string | null,
is_past: boolean,
group_slug: string | null,
group_name: string | null,
organizer_id: number,
organizer_name: string | null,
origin_poll_slug: string | null,
parent_event: App.Data.EventSummaryData | null,
is_child: boolean,
};
export type EventDeleteCountsData = {
lists: number,
follow_up_polls: number,
child_events: number,
};
export type EventFormData = {
group_slug: string | null,
group_name: string | null,
event: App.Data.EventData | null,
parent_event_id: number | null,
parent_event_title: string | null,
groups: App.Data.RosterParentData[] | null,
can_delete: boolean,
delete_counts: App.Data.EventDeleteCountsData | null,
parent_event_slug: string | null,
from_all: boolean,
from_without_group: boolean,
};
export type EventLinkData = {
slug: string,
title: string,
};
export type EventPermissionsData = {
can_edit: boolean,
can_respond: boolean,
can_set_status_for_others: boolean,
can_remove_participants: boolean,
can_create_follow_up_poll: boolean,
can_create_sub_event: boolean,
can_create_list: boolean,
can_manage_invite_link: boolean,
can_view_group: boolean,
can_view_parent: boolean,
can_withdraw: boolean,
can_manage_roles: boolean,
};
export type EventShowData = {
event: App.Data.EventData,
own_status: App.Enums.ParticipationStatus | null,
accepted_count: number,
pending_count: number,
declined_count: number,
participants: App.Data.ParticipationData[],
own_claims: App.Data.EventClaimData[],
lists: App.Data.DashboardListData[],
follow_up_polls: App.Data.DashboardPollData[],
child_events: App.Data.DashboardEventData[],
comments: App.Data.CommentData[],
unread_count: number,
permissions: App.Data.EventPermissionsData,
invite_link: App.Data.EntityInviteLinkData | null,
role_max_length: number,
is_own_standalone: boolean,
friends: App.Data.InviteFriendData[],
};
export type EventSummaryData = {
slug: string,
title: string,
date: string | null,
starts_at: string | null,
is_past: boolean,
};
export type EventsFiltersData = {
mine: boolean,
all: boolean,
};
export type EventsIndexData = {
events: App.Data.DashboardEventData[],
filters: App.Data.EventsFiltersData,
};
export type FriendData = {
slug: string,
name: string | null,
email: string | null,
invitation_pending: boolean,
shared_groups: string[],
};
export type FriendsData = {
items: App.Data.FriendData[],
};
export type GroupFormData = {
friends: App.Data.InviteFriendData[],
};
export type GroupInviteLinkData = {
url: string | null,
locked: boolean,
};
export type GroupJoinData = {
token: string,
group_name: string,
member_count: number,
members: App.Data.GroupJoinMemberData[],
is_authenticated: boolean,
needs_email: boolean,
has_email: boolean,
link_expires_in_minutes: number,
};
export type GroupJoinMemberData = {
id: number,
name: string | null,
};
export type GroupMemberData = {
id: number,
name: string | null,
email: string | null,
role: App.Enums.GroupRole,
is_pending: boolean,
joined_via_link: boolean,
};
export type GroupMembershipRequestData = {
id: number,
name: string | null,
email: string | null,
};
export type GroupPermissionsData = {
can_manage_settings: boolean,
can_invite: boolean,
can_create: boolean,
can_leave: boolean,
can_request_membership: boolean,
has_pending_membership_request: boolean,
};
export type GroupSettingsData = {
slug: string,
name: string,
members_can_set_status: boolean,
members: App.Data.GroupMemberData[],
permissions: App.Data.GroupSettingsPermissionsData,
friends: App.Data.InviteFriendData[],
membership_requests: App.Data.GroupMembershipRequestData[],
poll_count: number,
event_count: number,
list_count: number,
invite_link: App.Data.GroupInviteLinkData | null,
};
export type GroupSettingsPermissionsData = {
can_rename: boolean,
can_switch_option: boolean,
can_change_roles: boolean,
can_delete: boolean,
};
export type GroupShowData = {
slug: string,
name: string,
is_guest: boolean,
own_role: App.Enums.GroupRole | null,
members: App.Data.GroupMemberData[],
polls: App.Data.DashboardPollData[],
events: App.Data.DashboardEventData[],
lists: App.Data.DashboardListData[],
permissions: App.Data.GroupPermissionsData,
invite_link: App.Data.GroupInviteLinkData | null,
friends: App.Data.InviteFriendData[],
pending_request_count: number,
};
export type InviteFriendData = {
id: number,
name: string | null,
email: string,
};
export type ListsFiltersData = {
mine: boolean,
tasks: boolean,
all: boolean,
};
export type ListsIndexData = {
lists: App.Data.DashboardListData[],
filters: App.Data.ListsFiltersData,
};
export type NotificationData = {
id: string,
kind: App.Enums.NotificationKind,
key: string,
params: App.Data.NotificationParamsData,
text: string,
url: string | null,
read_at: string | null,
created_at: string,
};
export type NotificationListData = {
notifications: App.Data.NotificationData[],
unread: number,
per_page: number,
next_page: number | null,
};
export type NotificationParamsData = {
name: string | null,
title: string | null,
group: string | null,
list: string | null,
item: string | null,
date: string | null,
};
export type OperatorData = {
name: string | null,
address: string | null,
email: string | null,
};
export type ParticipationData = {
user_id: number,
name: string | null,
status: App.Enums.ParticipationStatus | null,
role: string | null,
};
export type PasskeyData = {
id: number,
name: string,
created_at: string,
last_used_at: string | null,
};
export type PollData = {
id: number,
slug: string,
title: string,
description: string | null,
type: App.Enums.PollType,
granularity: App.Enums.PollGranularity,
uses_time_slots: boolean,
is_closed: boolean,
closed_at: string | null,
answer_deadline: string | null,
auto_close: boolean,
has_passed_deadline: boolean,
group_slug: string | null,
group_name: string | null,
organizer_id: number,
organizer_name: string | null,
source_event: App.Data.EventSummaryData | null,
options: App.Data.PollOptionData[],
};
export type PollDeleteCountsData = {
fixed_events: number,
};
export type PollFormData = {
group_slug: string | null,
group_name: string | null,
source_event: App.Data.EventSummaryData | null,
poll: App.Data.PollData | null,
today: string,
default_slot_start: string,
default_slot_end: string,
groups: App.Data.RosterParentData[] | null,
from_all: boolean,
from_without_group: boolean,
delete_counts: App.Data.PollDeleteCountsData | null,
};
export type PollOptionData = {
slug: string,
date: string | null,
starts_at: string | null,
ends_at: string | null,
label: string | null,
yes_count: number,
maybe_count: number,
no_count: number,
is_best: boolean,
is_fixed: boolean,
has_answers: boolean,
is_schedule_locked: boolean,
can_remove: boolean,
event_slug: string | null,
};
export type PollPermissionsData = {
can_edit: boolean,
can_delete: boolean,
can_respond: boolean,
can_fix: boolean,
can_close: boolean,
can_reopen: boolean,
can_manage_invite_link: boolean,
can_view_group: boolean,
can_view_source_event: boolean,
can_withdraw: boolean,
can_edit_answers: boolean,
can_reorder: boolean,
can_manage_roles: boolean,
};
export type PollRespondentData = {
user_id: number,
name: string | null,
answers: Record<string, App.Enums.PollResponseStatus>,
notes: Record<string, string>,
is_complete: boolean,
in_audience: boolean,
role: string | null,
};
export type PollShowData = {
poll: App.Data.PollData,
respondents: App.Data.PollRespondentData[],
audience_count: number,
can_join_source_event: boolean,
own_answers: Record<string, App.Enums.PollResponseStatus>,
own_done: boolean,
best_option_slugs: string[],
show_no_counts: boolean,
fixed_events: App.Data.DashboardEventData[],
permissions: App.Data.PollPermissionsData,
invite_link: App.Data.EntityInviteLinkData | null,
comments: App.Data.CommentData[],
unread_count: number,
note_max_length: number,
event_title_max_length: number,
role_max_length: number,
is_own_standalone: boolean,
friends: App.Data.InviteFriendData[],
};
export type PollsFiltersData = {
unanswered: boolean,
mine: boolean,
all: boolean,
};
export type PollsIndexData = {
polls: App.Data.DashboardPollData[],
filters: App.Data.PollsFiltersData,
};
export type RosterClaimData = {
user_id: number | null,
user_name: string,
quantity: number | null,
is_own: boolean,
};
export type RosterData = {
id: number,
slug: string,
title: string,
description: string | null,
date: string | null,
is_past: boolean,
placement: App.Enums.RosterPlacement,
group: App.Data.RosterParentData | null,
event: App.Data.RosterParentData | null,
owner_id: number,
owner_name: string | null,
members_can_add_items: boolean,
attendance_poll_option_id: number | null,
attendance_day: App.Data.AttendanceDayData | null,
share_url: string | null,
};
export type RosterDeleteCountsData = {
items: number,
claims: number,
};
export type RosterFormData = {
roster: App.Data.RosterData | null,
groups: App.Data.RosterParentData[],
group: App.Data.RosterParentData | null,
event: App.Data.RosterParentData | null,
custom_fields: App.Data.CustomFieldData[],
attendance_options: App.Data.AttendanceOptionData[],
can_delete: boolean,
can_duplicate: boolean,
can_manage_fields: boolean,
from_all: boolean,
from_without_group: boolean,
delete_counts: App.Data.RosterDeleteCountsData | null,
};
export type RosterItemData = {
id: number,
slug: string,
name: string,
quantity: number | null,
unit: string | null,
notes: string | null,
date: string | null,
effective_date: string | null,
is_past: boolean,
is_task: boolean,
claimed_quantity: number,
remaining_quantity: number | null,
is_fully_claimed: boolean,
claims: App.Data.RosterClaimData[],
custom_field_values: App.Data.CustomFieldValueData[],
attendance_day: App.Data.AttendanceDayData | null,
attendance_warning: boolean,
can_claim: boolean,
comments: App.Data.CommentData[],
};
export type RosterParentData = {
id: number,
slug: string,
title: string,
};
export type RosterPermissionsData = {
can_edit: boolean,
can_delete: boolean,
can_duplicate: boolean,
can_add_items: boolean,
can_edit_items: boolean,
can_manage_claims: boolean,
can_share: boolean,
can_view_event: boolean,
};
export type RosterShowData = {
roster: App.Data.RosterData,
items: App.Data.RosterItemData[],
custom_fields: App.Data.CustomFieldData[],
comments: App.Data.CommentData[],
unread_count: number,
claim_targets: App.Data.ClaimTargetData[],
attendance_options: App.Data.AttendanceOptionData[],
is_all_taken: boolean,
permissions: App.Data.RosterPermissionsData,
is_own_standalone: boolean,
};
export type SearchData = {
query: string,
sections: App.Data.SearchSectionData[],
};
export type SearchResultData = {
id: string,
title: string,
context: string | null,
url: string,
poll_type: App.Enums.PollType | null,
};
export type SearchSectionData = {
type: string,
label: string,
results: App.Data.SearchResultData[],
};
export type SettingsData = {
name: string | null,
email: string | null,
pending_email: string | null,
has_password: boolean,
languages: App.Enums.Locale[],
password_min_length: number,
passkeys: App.Data.PasskeyData[],
calendar_feed_url: string | null,
timezone: string | null,
timezones: string[],
};
export type SharedAuthData = {
user: App.Data.SharedUserData | null,
};
export type SharedFlashData = {
success: string | null,
error: string | null,
};
export type SharedNotificationsData = {
unread: number,
};
export type SharedPendingActionData = {
kind: string,
name: string,
};
export type SharedPropsData = {
name: string,
auth: App.Data.SharedAuthData,
locale: App.Enums.Locale,
flash: App.Data.SharedFlashData,
notifications: App.Data.SharedNotificationsData,
reverb: App.Data.SharedReverbData | null,
credentialHint: App.Enums.CredentialHint | null,
};
export type SharedReverbData = {
key: string,
host: string,
port: number,
scheme: string,
};
export type SharedRosterData = {
token: string,
link_expires_in_minutes: number,
title: string,
description: string | null,
date: string | null,
is_past: boolean,
parent_title: string | null,
attendance_day: App.Data.AttendanceDayData | null,
can_add_items: boolean,
is_all_taken: boolean,
custom_fields: App.Data.CustomFieldData[],
items: App.Data.RosterItemData[],
pending_actions: App.Data.SharedPendingActionData[],
};
export type SharedUserData = {
id: number,
name: string | null,
email: string | null,
language: App.Enums.Locale | null,
timezone: string | null,
email_verified_at: string | null,
created_at: string | null,
updated_at: string | null,
};
export type WelcomeData = {
login_link_error: App.Enums.LoginLinkError | null,
link_expires_in_minutes: number,
};
export type WithoutGroupData = {
lists: App.Data.DashboardListData[],
polls: App.Data.DashboardPollData[],
events: App.Data.DashboardEventData[],
};
}
namespace Enums {
export type CredentialHint = 'email';
export type DashboardPollStatus = 'answered' | 'partial' | 'unanswered';
export type DashboardWaitingKind = 'poll' | 'event';
export type GroupJoinMethod = 'invite' | 'link';
export type GroupRole = 'owner' | 'admin' | 'member';
export type Locale = 'en' | 'de';
export type LoginLinkError = 'expired' | 'invalid';
export type NotificationKind = 'invited' | 'new_poll' | 'new_event' | 'fixed' | 'moved' | 'comment' | 'claimed_for' | 'released' | 'group_membership_requested';
export type ParticipationStatus = 'accepted' | 'pending' | 'declined';
export type PollGranularity = 'day' | 'hour';
export type PollResponseStatus = 'yes' | 'no' | 'maybe';
export type PollType = 'date_finder' | 'attendance';
export type RosterPlacement = 'standalone' | 'group' | 'event';
}
}
declare namespace Illuminate {
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
namespace LaravelData {
export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
}
