<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';
import {
    CalendarDays,
    Check,
    ChevronDown,
    Clock,
    ListChecks,
    LogOut,
    MapPin,
    Pencil,
    Users,
    Vote,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy as destroyComment,
    store as storeComment,
} from '@/actions/App/Http/Controllers/EventCommentController';
import {
    create as createEvent,
    createWithoutGroup as createEventAny,
    edit as editEvent,
    show as showEvent,
} from '@/actions/App/Http/Controllers/EventController';
import { create as createFollowUpPoll } from '@/actions/App/Http/Controllers/EventFollowUpPollController';
import {
    destroy as removeParticipant,
    update as updateOwnParticipation,
    updateFor as updateParticipation,
    withdraw as withdrawFromEvent,
} from '@/actions/App/Http/Controllers/EventParticipationController';
import {
    destroy as revokeInviteLink,
    regenerate as regenerateInviteLink,
    store as storeInviteLink,
} from '@/actions/App/Http/Controllers/EventInviteLinkController';
import { show as showGroup } from '@/actions/App/Http/Controllers/GroupController';
import { event as readEventThread } from '@/actions/App/Http/Controllers/ThreadReadController';
import { show as showPoll } from '@/actions/App/Http/Controllers/PollController';
import { updateForEvent as updateRole } from '@/actions/App/Http/Controllers/PersonRoleController';
import { create as createList } from '@/actions/App/Http/Controllers/RosterController';
import ActionBar from '@/components/app/action-bar.vue';
import ChatDock from '@/components/app/chat-dock.vue';
import ChatPanel from '@/components/app/chat-panel.vue';
import EmptyState from '@/components/app/empty-state.vue';
import RoleLine from '@/components/app/role-line.vue';
import EventRow from '@/components/app/event-row.vue';
import ListRow from '@/components/app/list-row.vue';
import PollRow from '@/components/app/poll-row.vue';
import {
    dayOf,
    formatLongDate,
    localDay,
    localTime,
} from '@/components/app/poll/dates';
import EntityHeader from '@/components/app/entity-header.vue';
import SectionBox from '@/components/app/section-box.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import LinkifiedText from '@/components/app/linkified-text.vue';
import { useChatPanel } from '@/composables/use-chat-panel';
import { useI18n } from '@/composables/use-i18n';
import { useHeldReload } from '@/composables/use-held-reload';
import { useRoleSaving } from '@/composables/use-role-saving';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { show as showWithoutGroup } from '@/routes/without-group';

defineOptions({ layout: AppLayout });

const props = defineProps<{ page: App.Data.EventShowData }>();

const { t, tc, locale } = useI18n();
const currentUserId = computed(() => usePage().props.auth.user?.id ?? null);

const event = computed(() => props.page.event);
const permissions = computed(() => props.page.permissions);
// A date fixed from a poll carries the tilted tag until it has passed (F-09)
const isFixed = computed(
    () => event.value.origin_poll_slug !== null && !event.value.is_past,
);
// A parent the viewer may not open is neither named nor a target (F-10)
const parent = computed(() =>
    permissions.value.can_view_parent ? event.value.parent_event : null,
);

const back = computed(() => {
    if (parent.value) {
        return {
            href: showEvent(parent.value.slug).url,
            label: t('nav.backTo', { name: parent.value.title }),
        };
    }

    if (!event.value.group_slug) {
        return props.page.is_own_standalone
            ? {
                  href: showWithoutGroup().url,
                  label: t('nav.backTo', { name: t('withoutGroup.title') }),
              }
            : { href: dashboard().url, label: t('nav.backToDashboard') };
    }

    if (!permissions.value.can_view_group || !event.value.group_name) {
        return null;
    }

    return {
        href: showGroup(event.value.group_slug).url,
        label: t('event.back', { group: event.value.group_name }),
    };
});

const group = computed(() => {
    const slug = event.value.group_slug;

    if (slug) {
        return {
            name: event.value.group_name ?? '',
            href: permissions.value.can_view_group ? showGroup(slug).url : null,
        };
    }

    return {
        name: t('newList.standalone'),
        href: props.page.is_own_standalone ? showWithoutGroup().url : null,
    };
});

const statusLabel: Record<App.Enums.ParticipationStatus, string> = {
    accepted: 'event.accepted',
    pending: 'event.pending',
    declined: 'event.declined',
};

// Only a given answer shows as a chip; without one the Accept and Decline buttons stay (F-11)
const ownChip = computed(() => {
    if (props.page.own_status === 'accepted') {
        return {
            label: t('event.ownStatus.accepted'),
            class: 'bg-success-soft text-success',
        };
    }

    if (props.page.own_status === 'declined') {
        return {
            label: t('event.ownStatus.declined'),
            class: 'bg-danger-soft text-danger',
        };
    }

    return null;
});

function daysUntil(date: string): number {
    const [year, month, day] = date.split('-').map(Number);
    const [todayYear, todayMonth, todayDay] = localDay(new Date().toISOString())
        .split('-')
        .map(Number);

    return Math.round(
        (Date.UTC(year, month - 1, day) -
            Date.UTC(todayYear, todayMonth - 1, todayDay)) /
            86_400_000,
    );
}

// A timed side shows on its day in the viewer's zone, an all-day side on its plain date
const startDay = computed(() => dayOf(event.value));
const endDay = computed(() =>
    dayOf({ date: event.value.end_date, starts_at: event.value.ends_at }),
);

const relativeDay = computed(() => {
    const days = daysUntil(startDay.value);

    if (days === 0) {
        return t('common.today');
    }

    if (days === 1) {
        return t('common.tomorrow');
    }

    return t('common.inDays', { n: days });
});

const timeLabel = computed(() => {
    if (!event.value.starts_at) {
        return '';
    }

    if (!event.value.ends_at) {
        return localTime(event.value.starts_at);
    }

    return t('event.timeRange', {
        start: localTime(event.value.starts_at),
        end: localTime(event.value.ends_at),
    });
});

const endLabel = computed(() => {
    if (!endDay.value || endDay.value === startDay.value) {
        return '';
    }

    return formatLongDate(endDay.value, locale.value);
});

function personName(name: string | null): string {
    return name || t('common.noName');
}

// Participation (F-11)

const managing = ref(false);
const canManage = computed(
    () =>
        !event.value.is_past &&
        (permissions.value.can_set_status_for_others ||
            permissions.value.can_remove_participants),
);
const canRespond = computed(
    () => permissions.value.can_respond && !event.value.is_past,
);

const columns = computed(() => {
    const groups: {
        status: App.Enums.ParticipationStatus | null;
        label: string;
        people: App.Data.ParticipationData[];
    }[] = (['accepted', 'pending', 'declined'] as const).map((status) => ({
        status,
        label: t(statusLabel[status]),
        people: props.page.participants.filter(
            (person) => person.status === status,
        ),
    }));
    const withoutStatus = props.page.participants.filter(
        (person) => person.status === null,
    );

    // People without a status only matter to those who can set one
    if (managing.value && withoutStatus.length) {
        groups.push({
            status: null,
            label: t('event.noStatus'),
            people: withoutStatus,
        });
    }

    return groups;
});

// Everyone sets their own role, managers of the topmost event or poll anyone's (F-35)
const canEditRole = (person: App.Data.ParticipationData): boolean =>
    permissions.value.can_manage_roles ||
    person.user_id === currentUserId.value;

const saveRole = useRoleSaving();

function setRole(userId: number, role: string, done: () => void): void {
    saveRole(updateRole([event.value.slug, userId]).url, role, done);
}

const responding = ref(false);

function showError(errors: Record<string, string>): void {
    toast.error(Object.values(errors)[0] ?? t('event.notFound'));
}

function respond(
    status: 'accepted' | 'declined',
    confirmRelease = false,
): void {
    if (!canRespond.value) {
        return;
    }

    router.put(
        updateOwnParticipation(event.value.slug).url,
        { status, confirm_release: confirmRelease },
        {
            preserveScroll: true,
            onStart: () => (responding.value = true),
            onFinish: () => (responding.value = false),
            onError: showError,
        },
    );
}

const declineOpen = ref(false);
const acceptOpen = ref(false);

// The first answer only asks when a decline releases claims (F-11, section 8)
function decline(): void {
    if (props.page.own_status === 'declined') {
        return;
    }

    if (props.page.own_claims.length) {
        declineOpen.value = true;

        return;
    }

    respond('declined');
}

// Every switch of a given answer asks first, so a stray tap in the menu changes nothing (F-11)
function switchStatus(status: 'accepted' | 'declined'): void {
    if (status === 'declined') {
        declineOpen.value = true;

        return;
    }

    acceptOpen.value = true;
}

function confirmDecline(): void {
    declineOpen.value = false;
    respond('declined', true);
}

function confirmAccept(): void {
    acceptOpen.value = false;
    respond('accepted');
}

function claimLabel(claim: App.Data.EventClaimData): string {
    if (claim.quantity === null) {
        return t('event.task');
    }

    return claim.unit
        ? `${claim.quantity} ${claim.unit}`
        : String(claim.quantity);
}

function setStatus(person: App.Data.ParticipationData, status: unknown): void {
    if (
        status !== 'accepted' &&
        status !== 'pending' &&
        status !== 'declined'
    ) {
        return;
    }

    router.put(
        updateParticipation([event.value.slug, person.user_id]).url,
        { status },
        { preserveScroll: true, onError: showError },
    );
}

const removeTarget = ref<App.Data.ParticipationData | null>(null);
const removeOpen = ref(false);

function askRemove(person: App.Data.ParticipationData): void {
    removeTarget.value = person;
    removeOpen.value = true;
}

function confirmRemove(): void {
    if (!removeTarget.value) {
        return;
    }

    router.delete(
        removeParticipant([event.value.slug, removeTarget.value.user_id]).url,
        {
            preserveScroll: true,
            onError: showError,
        },
    );
    removeOpen.value = false;
}

// Withdraw (F-11): removes the own participation and releases the own claims

const withdrawOpen = ref(false);

function confirmWithdraw(): void {
    router.delete(withdrawFromEvent(event.value.slug).url, {
        onError: showError,
    });
    withdrawOpen.value = false;
}

// Chat (F-20): the open state survives a remount after answering or saving

const chatOpen = useChatPanel(`event.${props.page.event.id}`);
const commentForm = useForm({ body: '' });

function postComment(body: string): void {
    commentForm.body = body;
    commentForm.post(storeComment(event.value.slug).url, {
        preserveScroll: true,
        onSuccess: () => commentForm.reset(),
    });
}

function deleteComment(id: number): void {
    router.delete(destroyComment([event.value.slug, id]).url, {
        preserveScroll: true,
        onError: showError,
    });
}

// A status change moves a person to another column, which would drop a role being typed, so reloads wait
const heldReload = useHeldReload();

// Live updates (F-21): participation, details, roles and comments of this event
useEcho<{ deleted?: boolean }>(
    `event.${props.page.event.id}`,
    [
        '.event.updated',
        '.participation.changed',
        '.comment.added',
        '.comment.deleted',
    ],
    (payload) => {
        if (payload.deleted) {
            router.visit(back.value?.href ?? dashboard().url);

            return;
        }

        heldReload.reload();
    },
);

const buttonClass = 'h-(--control-height) px-4';
// Outline buttons fall back to a translucent border color in dark mode, so the surface and text are set explicitly
const outlineClass =
    'bg-control text-fg hover:bg-surface-muted dark:bg-control dark:hover:bg-surface-muted';
const badgeLinkClass =
    'border-border text-fg-muted hover:border-primary hover:text-primary inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[13px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';

const createSubEvent = computed(() => {
    const query = { parent_event_id: event.value.id };

    return event.value.group_slug
        ? createEvent(event.value.group_slug, { query }).url
        : createEventAny({ query }).url;
});

// In the order of the sections below: polls, sub-events, lists
const createActions = computed(() =>
    [
        permissions.value.can_create_follow_up_poll && {
            href: createFollowUpPoll(event.value.slug).url,
            label: t('event.followUps.new'),
            icon: Vote,
            feature: 'F-12',
        },
        permissions.value.can_create_sub_event && {
            href: createSubEvent.value,
            label: t('event.subEvent.new'),
            icon: CalendarDays,
            feature: 'F-10',
        },
        permissions.value.can_create_list && {
            href: createList({ query: { event: event.value.slug } }).url,
            label: t('group.new.list'),
            icon: ListChecks,
            feature: 'F-13',
        },
    ].filter((action) => !!action),
);

// Sections without entries stay out, so an event without any shows one empty state
const hasContent = computed(
    () =>
        props.page.follow_up_polls.length > 0 ||
        props.page.child_events.length > 0 ||
        props.page.lists.length > 0,
);

// Names only what the viewer can create; whoever adds sub-events can create all three
const emptyText = computed(() => {
    if (permissions.value.can_create_sub_event) {
        return t('group.empty.text');
    }

    if (permissions.value.can_create_follow_up_poll) {
        return t('event.empty.pollOrList');
    }

    return permissions.value.can_create_list
        ? t('event.empty.list')
        : undefined;
});
</script>

<template>
    <Head :title="event.title" />

    <ChatDock>
        <div class="flex flex-col gap-10">
            <EntityHeader
                data-feature="F-10"
                :title="event.title"
                :back="back"
                :date="{ date: startDay, fixed: isFixed }"
                :parent="
                    parent
                        ? {
                              href: showEvent(parent.slug).url,
                              label: t('event.parent', { event: parent.title }),
                              icon: CalendarDays,
                          }
                        : null
                "
                :group="group"
                :organizer="{
                    name: event.organizer_name,
                    label: t('event.organizer', {
                        name: personName(event.organizer_name),
                    }),
                }"
                :chat="{ unread: page.unread_count, open: chatOpen }"
                :share="
                    page.invite_link
                        ? {
                              id: 'event-link',
                              url: page.invite_link.url,
                              createUrl: storeInviteLink(event.slug).url,
                              regenerateUrl: regenerateInviteLink(event.slug)
                                  .url,
                              revokeUrl: revokeInviteLink(event.slug).url,
                              hint: t('entityLink.eventHint'),
                              feature: 'F-26',
                          }
                        : null
                "
                :edit="
                    permissions.can_edit
                        ? {
                              href: editEvent(event.slug).url,
                              label: t('common.edit'),
                              icon: Pencil,
                          }
                        : null
                "
                @toggle-chat="chatOpen = !chatOpen"
            >
                <template #badges>
                    <Badge
                        v-if="event.is_past"
                        class="bg-surface-muted text-fg-muted"
                        >{{ t('event.past') }}</Badge
                    >
                    <Badge
                        v-else
                        class="bg-primary-soft text-primary-soft-fg"
                        >{{ relativeDay }}</Badge
                    >
                    <Link
                        v-if="event.origin_poll_slug"
                        :href="showPoll(event.origin_poll_slug).url"
                        :class="badgeLinkClass"
                        data-feature="F-09"
                    >
                        <Vote class="size-3.5" aria-hidden="true" />
                        {{ t('group.events.fromPoll') }}
                    </Link>
                </template>
                <template #meta>
                    <span class="inline-flex items-center gap-1.5">
                        <CalendarDays
                            class="text-fg-soft size-4"
                            aria-hidden="true"
                        />
                        <span
                            v-if="isFixed"
                            class="bg-primary font-tag text-primary-fg inline-block rotate-(--tag-tilt) rounded-lg px-2.5 pt-0.5 pb-[3px] leading-[1.2] font-bold shadow-sm"
                            data-feature="F-09"
                            >{{ formatLongDate(startDay, locale) }}</span
                        >
                        <template v-else>{{
                            formatLongDate(startDay, locale)
                        }}</template
                        ><template v-if="endLabel"> – {{ endLabel }}</template>
                    </span>
                    <span
                        v-if="timeLabel"
                        class="inline-flex items-center gap-1.5"
                    >
                        <Clock class="text-fg-soft size-4" aria-hidden="true" />
                        {{ timeLabel }}
                    </span>
                    <span
                        v-if="event.location"
                        class="inline-flex min-w-0 items-center gap-1.5 break-words"
                    >
                        <MapPin
                            class="text-fg-soft size-4 flex-none"
                            aria-hidden="true"
                        />
                        {{ event.location }}
                    </span>
                </template>
                <template #description>
                    <p
                        v-if="event.description"
                        class="max-w-[65ch] text-[17px] break-words whitespace-pre-line"
                    >
                        <LinkifiedText :text="event.description" />
                    </p>
                </template>
                <template #leave="{ action }">
                    <Button
                        v-if="permissions.can_withdraw"
                        v-bind="action"
                        data-feature="F-11"
                        @click="withdrawOpen = true"
                    >
                        <LogOut aria-hidden="true" />
                        {{ t('event.withdraw') }}
                    </Button>
                </template>

                <ActionBar :actions="createActions" />
            </EntityHeader>

            <SectionBox
                id="participation-title"
                :title="t('event.participation')"
                data-feature="F-11"
            >
                <template #action>
                    <span class="flex flex-wrap items-center gap-2">
                        <template v-if="ownChip">
                            <DropdownMenu v-if="canRespond">
                                <DropdownMenuTrigger as-child>
                                    <button
                                        type="button"
                                        :class="[
                                            ownChip.class,
                                            'focus-visible:outline-focus-ring inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-60',
                                        ]"
                                        :aria-label="`${ownChip.label}, ${t('event.ownStatus.change')}`"
                                        :disabled="responding"
                                    >
                                        <Check
                                            v-if="
                                                page.own_status === 'accepted'
                                            "
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <X
                                            v-else
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {{ ownChip.label }}
                                        <ChevronDown
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    class="min-w-44"
                                >
                                    <DropdownMenuItem
                                        v-if="page.own_status === 'accepted'"
                                        variant="destructive"
                                        @select="switchStatus('declined')"
                                        >{{
                                            t('event.ownStatus.decline')
                                        }}</DropdownMenuItem
                                    >
                                    <DropdownMenuItem
                                        v-else
                                        @select="switchStatus('accepted')"
                                        >{{
                                            t('event.ownStatus.accept')
                                        }}</DropdownMenuItem
                                    >
                                </DropdownMenuContent>
                            </DropdownMenu>
                            <Badge v-else :class="ownChip.class">{{
                                ownChip.label
                            }}</Badge>
                        </template>
                        <Button
                            v-if="canManage"
                            variant="ghost"
                            size="sm"
                            class="text-fg-muted hover:text-fg"
                            :aria-pressed="managing"
                            @click="managing = !managing"
                        >
                            {{
                                managing
                                    ? t('event.manageDone')
                                    : t('event.manage')
                            }}
                        </Button>
                    </span>
                </template>

                <div
                    v-if="!ownChip || event.is_past"
                    class="box flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-5 py-4"
                >
                    <span class="flex-[1_1_200px] font-semibold">{{
                        event.is_past
                            ? t('event.pastNote')
                            : t('event.yourAnswer')
                    }}</span>
                    <div
                        v-if="!ownChip"
                        class="flex flex-wrap gap-2"
                        role="group"
                        :aria-label="t('event.yourAnswer')"
                    >
                        <Button
                            :variant="
                                page.own_status === 'accepted'
                                    ? 'default'
                                    : 'outline'
                            "
                            :class="[
                                buttonClass,
                                page.own_status !== 'accepted' && outlineClass,
                            ]"
                            :aria-pressed="page.own_status === 'accepted'"
                            :disabled="!canRespond || responding"
                            @click="respond('accepted')"
                        >
                            <Check aria-hidden="true" />
                            {{ t('event.accept') }}
                        </Button>
                        <Button
                            variant="destructive"
                            :class="[
                                buttonClass,
                                page.own_status === 'declined' &&
                                    'border-danger',
                            ]"
                            :aria-pressed="page.own_status === 'declined'"
                            :disabled="!canRespond || responding"
                            @click="decline"
                        >
                            <X aria-hidden="true" />
                            {{ t('event.decline') }}
                        </Button>
                    </div>
                </div>

                <div
                    class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,220px),1fr))] gap-x-6 gap-y-5"
                >
                    <div
                        v-for="column in columns"
                        :key="column.status ?? 'none'"
                        class="flex min-w-0 flex-col gap-2.5"
                    >
                        <h3
                            :id="`participants-${column.status ?? 'none'}`"
                            class="flex items-baseline gap-0.5 text-base"
                        >
                            {{ column.label }}
                            <span
                                class="text-fg-soft ml-1.5 font-sans text-[15px] font-medium tabular-nums"
                                >{{ column.people.length }}</span
                            >
                        </h3>
                        <ul
                            v-if="column.people.length"
                            class="flex flex-col gap-2"
                            :aria-labelledby="`participants-${column.status ?? 'none'}`"
                        >
                            <li
                                v-for="person in column.people"
                                :key="person.user_id"
                                class="flex min-h-9 min-w-0 items-center gap-2.5"
                            >
                                <UserAvatar
                                    :name="person.name"
                                    size="sm"
                                    aria-hidden="true"
                                />
                                <span class="flex min-w-0 flex-auto flex-col">
                                    <span class="truncate text-[15px]">
                                        {{ personName(person.name) }}
                                        <span
                                            v-if="
                                                person.user_id === currentUserId
                                            "
                                            class="text-fg-soft text-sm"
                                            >({{ t('group.member.you') }})</span
                                        >
                                    </span>
                                    <RoleLine
                                        :role="person.role"
                                        :editable="canEditRole(person)"
                                        :person-name="personName(person.name)"
                                        :max-length="page.role_max_length"
                                        :font-size="15"
                                        @save="
                                            (role, done) =>
                                                setRole(
                                                    person.user_id,
                                                    role,
                                                    done,
                                                )
                                        "
                                        @editing="
                                            heldReload.hold('role', $event)
                                        "
                                    />
                                </span>
                                <span
                                    v-if="
                                        managing &&
                                        person.user_id !== currentUserId
                                    "
                                    class="flex flex-none items-center gap-1"
                                >
                                    <NativeSelect
                                        v-if="
                                            permissions.can_set_status_for_others
                                        "
                                        size="sm"
                                        class="w-[124px]"
                                        :model-value="person.status ?? ''"
                                        :aria-label="
                                            t('event.setStatus', {
                                                name: personName(person.name),
                                            })
                                        "
                                        @update:model-value="
                                            setStatus(person, $event)
                                        "
                                    >
                                        <NativeSelectOption
                                            v-if="person.status === null"
                                            value=""
                                            disabled
                                            >{{
                                                t('event.noStatus')
                                            }}</NativeSelectOption
                                        >
                                        <NativeSelectOption
                                            v-for="status in [
                                                'accepted',
                                                'pending',
                                                'declined',
                                            ] as const"
                                            :key="status"
                                            :value="status"
                                            >{{
                                                t(statusLabel[status])
                                            }}</NativeSelectOption
                                        >
                                    </NativeSelect>
                                    <Button
                                        v-if="
                                            permissions.can_remove_participants &&
                                            person.status !== null
                                        "
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="
                                            t('event.remove', {
                                                name: personName(person.name),
                                            })
                                        "
                                        @click="askRemove(person)"
                                    >
                                        <X aria-hidden="true" />
                                    </Button>
                                </span>
                            </li>
                        </ul>
                        <p v-else class="text-fg-soft text-sm">
                            {{ t('event.none') }}
                        </p>
                    </div>
                </div>
            </SectionBox>

            <EmptyState
                v-if="!hasContent"
                :title="t('group.empty.title')"
                :text="emptyText"
                data-feature="F-10"
            />

            <SectionBox
                v-if="page.follow_up_polls.length"
                id="followups-title"
                :title="t('event.followUps')"
                :count="page.follow_up_polls.length"
                data-feature="F-12"
            >
                <ul class="divide-border flex min-w-0 flex-col divide-y">
                    <li v-for="poll in page.follow_up_polls" :key="poll.slug">
                        <PollRow :poll="poll" />
                    </li>
                </ul>
            </SectionBox>

            <SectionBox
                v-if="page.child_events.length"
                id="children-title"
                :title="t('event.children')"
                :count="page.child_events.length"
                data-feature="F-12"
            >
                <ul class="divide-border flex min-w-0 flex-col divide-y">
                    <li v-for="child in page.child_events" :key="child.slug">
                        <EventRow :event="child" />
                    </li>
                </ul>
            </SectionBox>

            <SectionBox
                v-if="page.lists.length"
                id="event-lists-title"
                :title="t('event.lists')"
                :count="page.lists.length"
                data-feature="F-13"
            >
                <ul class="divide-border flex min-w-0 flex-col divide-y">
                    <li v-for="list in page.lists" :key="list.slug">
                        <ListRow :list="list" />
                    </li>
                </ul>
            </SectionBox>

            <AlertDialog v-model:open="declineOpen">
                <AlertDialogContent>
                    <AlertDialogHeader v-if="page.own_claims.length">
                        <AlertDialogTitle>{{
                            t('event.decline.title')
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('event.decline.text')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogHeader v-else>
                        <AlertDialogTitle>{{
                            t('event.switchDecline.title')
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('event.switchDecline.text')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <ul
                        v-if="page.own_claims.length"
                        class="flex flex-col gap-2"
                        data-feature="F-11"
                    >
                        <li
                            v-for="(claim, index) in page.own_claims"
                            :key="`${claim.roster_slug}-${index}`"
                            class="flex items-center gap-3"
                        >
                            <Badge variant="outline" class="tabular-nums">{{
                                claimLabel(claim)
                            }}</Badge>
                            <span class="flex min-w-0 flex-col">
                                <span class="font-semibold break-words">{{
                                    claim.item_name
                                }}</span>
                                <span class="text-fg-muted text-sm">{{
                                    t('event.inList', {
                                        list: claim.roster_title,
                                    })
                                }}</span>
                            </span>
                        </li>
                    </ul>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            @click="confirmDecline"
                            >{{
                                page.own_claims.length
                                    ? t('event.decline.confirm')
                                    : t('event.decline')
                            }}</AlertDialogAction
                        >
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            <AlertDialog v-model:open="acceptOpen">
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{{
                            t('event.switchAccept.title')
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('event.switchAccept.text')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction @click="confirmAccept">{{
                            t('event.accept')
                        }}</AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            <AlertDialog v-model:open="withdrawOpen">
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{{
                            t('event.withdraw.title', { event: event.title })
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('event.withdraw.text')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <template v-if="page.own_claims.length">
                        <p class="text-sm">{{ t('event.withdraw.claims') }}</p>
                        <ul class="flex flex-col gap-2" data-feature="F-11">
                            <li
                                v-for="(claim, index) in page.own_claims"
                                :key="`${claim.roster_slug}-${index}`"
                                class="flex items-center gap-3"
                            >
                                <Badge variant="outline" class="tabular-nums">{{
                                    claimLabel(claim)
                                }}</Badge>
                                <span class="flex min-w-0 flex-col">
                                    <span class="font-semibold break-words">{{
                                        claim.item_name
                                    }}</span>
                                    <span class="text-fg-muted text-sm">{{
                                        t('event.inList', {
                                            list: claim.roster_title,
                                        })
                                    }}</span>
                                </span>
                            </li>
                        </ul>
                    </template>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            @click="confirmWithdraw"
                            >{{ t('event.withdraw') }}</AlertDialogAction
                        >
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            <AlertDialog v-model:open="removeOpen">
                <AlertDialogContent v-if="removeTarget">
                    <AlertDialogHeader>
                        <AlertDialogTitle>{{
                            t('event.removeTitle', {
                                name: personName(removeTarget.name),
                            })
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('event.removeText')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            @click="confirmRemove"
                            >{{ t('event.removeConfirm') }}</AlertDialogAction
                        >
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>

        <template #panel>
            <ChatPanel
                v-if="chatOpen"
                v-model="commentForm.body"
                :title="event.title"
                :messages="page.comments"
                :unread-count="page.unread_count"
                :read-url="readEventThread(event.slug).url"
                :error="commentForm.errors.body ?? null"
                :processing="commentForm.processing"
                @submit="postComment"
                @delete="deleteComment"
                @close="chatOpen = false"
            />
        </template>
    </ChatDock>
</template>
