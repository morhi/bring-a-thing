<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronRight,
    ListChecks,
    LogOut,
    Send,
    Settings,
    UserPlus,
    Vote,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { create as createEvent } from '@/actions/App/Http/Controllers/EventController';
import {
    edit as editGroup,
    invite as inviteMembers,
    leave as leaveGroup,
} from '@/actions/App/Http/Controllers/GroupController';
import {
    destroy as revokeInviteLink,
    regenerate as regenerateInviteLink,
    store as storeInviteLink,
} from '@/actions/App/Http/Controllers/GroupInviteLinkController';
import { store as storeMembershipRequest } from '@/actions/App/Http/Controllers/GroupMembershipRequestController';
import { create as createPoll } from '@/actions/App/Http/Controllers/PollController';
import { create as createList } from '@/actions/App/Http/Controllers/RosterController';
import ActionBar from '@/components/app/action-bar.vue';
import EmptyState from '@/components/app/empty-state.vue';
import EntityHeader from '@/components/app/entity-header.vue';
import InviteField from '@/components/app/invite-field.vue';
import type { InviteSelection } from '@/components/app/invite-field.vue';
import EventRow from '@/components/app/event-row.vue';
import ListRow from '@/components/app/list-row.vue';
import PollRow from '@/components/app/poll-row.vue';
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
import { useI18n } from '@/composables/use-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';

defineOptions({ layout: AppLayout });

const props = defineProps<{ page: App.Data.GroupShowData }>();

const { t, tc } = useI18n();
const currentUserId = computed(() => usePage().props.auth.user?.id ?? null);

const openPolls = computed(() =>
    props.page.polls.filter((poll) => !poll.is_closed),
);
const closedPolls = computed(() =>
    props.page.polls.filter((poll) => poll.is_closed),
);
const closedOpen = ref(false);
// Closed and fixed polls collapse behind one toggle below the open ones
const pollSections = computed(() => [
    { id: 'open-polls', closed: false, visible: true, polls: openPolls.value },
    {
        id: 'closed-polls',
        closed: true,
        visible: closedOpen.value,
        polls: closedPolls.value,
    },
]);
const hasContent = computed(
    () =>
        props.page.polls.length > 0 ||
        props.page.events.length > 0 ||
        props.page.lists.length > 0,
);
const upcomingEvents = computed(() =>
    props.page.events.filter((event) => !event.is_past),
);
const pastEvents = computed(() =>
    props.page.events.filter((event) => event.is_past),
);

// Section 8: a group without other members shows the invite form prominently
const alone = computed(() => props.page.members.length <= 1);
const memberIds = computed(() => props.page.members.map((member) => member.id));
const memberEmails = computed(() =>
    props.page.members
        .map((member) => member.email)
        .filter((email): email is string => !!email),
);

const roleLabel: Record<App.Enums.GroupRole, string> = {
    owner: 'group.member.owner',
    admin: 'group.member.admin',
    member: 'group.member.member',
};

const invites = ref<InviteSelection[]>([]);
const inviteForm = useForm({
    invites: [] as { email: string; name: string | null }[],
});
const inviteError = computed(() => {
    const key = Object.keys(inviteForm.errors).find((name) =>
        name.startsWith('invites'),
    );

    return key ? (inviteForm.errors as Record<string, string>)[key] : null;
});

function sendInvites(): void {
    if (!invites.value.length) {
        return;
    }

    inviteForm.invites = invites.value.map((selection) => ({
        email: selection.email,
        name: selection.name ?? null,
    }));
    inviteForm.post(inviteMembers(props.page.slug).url, {
        preserveScroll: true,
        onSuccess: () => {
            invites.value = [];
            inviteForm.reset();
        },
    });
}

const requestingMembership = ref(false);

function requestMembership(): void {
    router.post(
        storeMembershipRequest(props.page.slug).url,
        {},
        {
            preserveScroll: true,
            onStart: () => (requestingMembership.value = true),
            onFinish: () => (requestingMembership.value = false),
            onError: (errors) => {
                toast.error(
                    Object.values(errors)[0] ?? t('group.requestFailed'),
                );
            },
        },
    );
}

const leaveOpen = ref(false);

function leave(): void {
    router.delete(leaveGroup(props.page.slug).url, {
        onError: (errors) => {
            toast.error(Object.values(errors)[0] ?? t('group.requestFailed'));
        },
    });
}

const createActions = computed(() =>
    props.page.permissions.can_create
        ? [
              {
                  href: createPoll(props.page.slug).url,
                  label: t('group.new.poll'),
                  icon: Vote,
                  feature: 'F-06',
              },
              {
                  href: createEvent(props.page.slug).url,
                  label: t('group.new.event'),
                  icon: CalendarDays,
                  feature: 'F-10',
              },
              {
                  href: createList({ query: { group: props.page.slug } }).url,
                  label: t('group.new.list'),
                  icon: ListChecks,
                  feature: 'F-13',
              },
          ]
        : [],
);
</script>

<template>
    <Head :title="page.name" />

    <div class="flex flex-col gap-10">
        <EntityHeader
            data-feature="F-03"
            :title="page.name"
            :back="{ href: dashboard().url, label: t('nav.backToDashboard') }"
            :share="
                page.invite_link
                    ? {
                          id: 'group-link',
                          url: page.invite_link.url,
                          createUrl: storeInviteLink(page.slug).url,
                          regenerateUrl: regenerateInviteLink(page.slug).url,
                          revokeUrl: revokeInviteLink(page.slug).url,
                          hint: t('groupSettings.link.hint'),
                          feature: 'F-04',
                      }
                    : null
            "
            :edit="
                page.permissions.can_manage_settings
                    ? {
                          href: editGroup(page.slug).url,
                          label: t('group.settings'),
                          icon: Settings,
                          count: page.pending_request_count,
                          countLabel: tc(
                              'group.pendingRequests',
                              page.pending_request_count,
                          ),
                      }
                    : null
            "
        >
            <template #badges>
                <Badge
                    v-if="page.is_guest"
                    class="bg-info-soft text-info"
                    data-feature="F-26"
                    >{{ t('group.guest') }}</Badge
                >
                <Badge
                    v-else-if="page.own_role && page.own_role !== 'member'"
                    variant="outline"
                    >{{ t(roleLabel[page.own_role]) }}</Badge
                >
            </template>
            <template #meta>
                <span v-if="!page.is_guest"
                    ><b class="text-fg font-semibold tabular-nums">{{
                        page.members.length
                    }}</b>
                    {{ tc('word.memberCount', page.members.length) }}</span
                >
                <span v-if="openPolls.length"
                    ><b class="text-fg font-semibold tabular-nums">{{
                        openPolls.length
                    }}</b>
                    {{ tc('word.openPolls', openPolls.length) }}</span
                >
                <span v-if="upcomingEvents.length"
                    ><b class="text-fg font-semibold tabular-nums">{{
                        upcomingEvents.length
                    }}</b>
                    {{ t('word.upcoming') }}</span
                >
            </template>
            <template #description>
                <!-- Guests reach single items through links; the notice explains why the page looks sparse -->
                <p
                    v-if="page.is_guest"
                    class="text-fg-muted max-w-[60ch]"
                    data-feature="F-26"
                >
                    {{ t('group.guest.notice', { group: page.name }) }}
                </p>
            </template>
            <template #main="{ action }">
                <Button
                    v-if="page.permissions.can_request_membership"
                    type="button"
                    v-bind="action"
                    data-feature="F-03"
                    :disabled="requestingMembership"
                    @click="requestMembership()"
                >
                    <UserPlus aria-hidden="true" />
                    {{ t('group.requestMembership') }}
                </Button>
                <Button
                    v-else-if="page.permissions.has_pending_membership_request"
                    type="button"
                    v-bind="action"
                    data-feature="F-03"
                    disabled
                >
                    <Send aria-hidden="true" />
                    {{ t('group.requestMembership.sent') }}
                </Button>
            </template>
            <template #leave="{ action }">
                <Button
                    v-if="page.permissions.can_leave"
                    type="button"
                    v-bind="action"
                    data-feature="F-03"
                    @click="leaveOpen = true"
                >
                    <LogOut aria-hidden="true" />
                    {{ t('group.leave') }}
                </Button>
            </template>

            <ActionBar :actions="createActions" />
        </EntityHeader>

        <!-- Guests get no members column, so the content takes the full width -->
        <div
            :class="[
                'grid gap-10',
                !page.is_guest &&
                    'min-[960px]:grid-cols-[minmax(0,1fr)_320px] min-[960px]:items-start min-[960px]:gap-12',
            ]"
        >
            <div class="flex min-w-0 flex-col gap-10">
                <SectionBox
                    v-if="alone && page.permissions.can_invite"
                    id="alone-title"
                    :title="t('group.alone.title')"
                    data-feature="F-04"
                >
                    <p class="text-fg-muted max-w-[60ch]">
                        {{ t('group.alone.text') }}
                    </p>
                    <InviteField
                        id="group-invite"
                        v-model="invites"
                        :label="t('group.invite.title')"
                        :hint="t('group.invite.hint')"
                        :error="inviteError"
                        :submit-label="t('group.invite.button')"
                        :friends="page.friends"
                        :member-ids="memberIds"
                        :member-emails="memberEmails"
                        :disabled="inviteForm.processing"
                        @submit="sendInvites"
                    />
                </SectionBox>

                <!-- Sections without entries stay out; the action bar above creates the first one -->
                <EmptyState
                    v-if="!hasContent"
                    :title="t('group.empty.title')"
                    :text="
                        page.permissions.can_create
                            ? t('group.empty.text')
                            : undefined
                    "
                    data-feature="F-03"
                />

                <SectionBox
                    v-if="page.polls.length"
                    id="polls-title"
                    :title="t('group.polls')"
                    :count="page.polls.length"
                    data-feature="F-06"
                >
                    <div class="flex flex-col gap-2.5">
                        <template
                            v-for="section in pollSections"
                            :key="section.id"
                        >
                            <Button
                                v-if="section.closed && section.polls.length"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="self-start"
                                :aria-expanded="closedOpen"
                                aria-controls="closed-polls"
                                data-feature="F-08"
                                @click="closedOpen = !closedOpen"
                            >
                                <ChevronRight
                                    class="transition-transform motion-reduce:transition-none"
                                    :class="closedOpen && 'rotate-90'"
                                    aria-hidden="true"
                                />
                                {{
                                    t('group.polls.closedSection', {
                                        n: closedPolls.length,
                                    })
                                }}
                            </Button>
                            <ul
                                v-if="section.visible && section.polls.length"
                                :id="section.id"
                                class="divide-border flex min-w-0 flex-col divide-y"
                            >
                                <li
                                    v-for="poll in section.polls"
                                    :key="poll.slug"
                                >
                                    <PollRow :poll="poll" />
                                </li>
                            </ul>
                        </template>
                    </div>
                </SectionBox>

                <SectionBox
                    v-if="page.events.length"
                    id="events-title"
                    :title="t('group.events')"
                    :count="page.events.length"
                    data-feature="F-10"
                >
                    <div
                        v-for="block in [
                            {
                                key: 'upcoming',
                                label: t('group.events.upcoming'),
                                events: upcomingEvents,
                            },
                            {
                                key: 'past',
                                label: t('group.events.past'),
                                events: pastEvents,
                            },
                        ].filter((entry) => entry.events.length)"
                        :key="block.key"
                        class="flex flex-col gap-2.5"
                    >
                        <h3
                            :id="`events-${block.key}`"
                            class="text-fg-soft pl-0.5 font-sans text-[13px] font-semibold tracking-normal"
                        >
                            {{ block.label }}
                        </h3>
                        <ul
                            class="divide-border flex min-w-0 flex-col divide-y"
                            :aria-labelledby="`events-${block.key}`"
                        >
                            <li v-for="event in block.events" :key="event.slug">
                                <EventRow :event="event" />
                            </li>
                        </ul>
                    </div>
                </SectionBox>

                <SectionBox
                    v-if="page.lists.length"
                    id="lists-title"
                    :title="t('group.lists')"
                    :count="page.lists.length"
                    data-feature="F-13"
                >
                    <ul class="divide-border flex min-w-0 flex-col divide-y">
                        <li v-for="list in page.lists" :key="list.slug">
                            <ListRow :list="list" />
                        </li>
                    </ul>
                </SectionBox>
            </div>

            <aside
                v-if="!page.is_guest"
                class="flex min-w-0 flex-col gap-5 min-[960px]:sticky min-[960px]:top-[calc(64px+24px+env(safe-area-inset-top,0px))]"
                aria-labelledby="members-title"
            >
                <SectionBox
                    id="members-title"
                    :title="t('group.members')"
                    :count="page.members.length"
                    class="gap-4"
                    data-feature="F-04"
                >
                    <ul class="flex flex-col">
                        <li
                            v-for="member in page.members"
                            :key="member.id"
                            class="flex items-center gap-3 py-2"
                        >
                            <UserAvatar
                                :name="member.name"
                                :email="member.email"
                            />
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span
                                    class="flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold"
                                >
                                    <span
                                        v-if="member.name"
                                        class="break-words"
                                        >{{ member.name }}</span
                                    >
                                    <span
                                        v-else
                                        class="text-fg-soft font-normal"
                                        >{{ t('common.noName') }}</span
                                    >
                                    <span
                                        v-if="member.id === currentUserId"
                                        class="text-fg-soft text-sm font-normal"
                                        >({{ t('group.member.you') }})</span
                                    >
                                    <Badge
                                        v-if="member.role !== 'member'"
                                        class="bg-primary-soft text-primary"
                                        >{{ t(roleLabel[member.role]) }}</Badge
                                    >
                                    <Badge
                                        v-if="member.is_pending"
                                        class="bg-warning-soft text-warning"
                                        >{{ t('group.member.pending') }}</Badge
                                    >
                                    <Badge
                                        v-if="member.joined_via_link"
                                        class="bg-info-soft text-info"
                                        data-feature="F-04"
                                        >{{ t('group.member.viaLink') }}</Badge
                                    >
                                </span>
                                <span
                                    v-if="member.email"
                                    class="text-fg-soft text-[13px] [overflow-wrap:anywhere]"
                                    >{{ member.email }}</span
                                >
                            </span>
                        </li>
                    </ul>

                    <div
                        v-if="page.permissions.can_invite && !alone"
                        class="border-border border-t pt-3"
                    >
                        <InviteField
                            id="group-invite"
                            v-model="invites"
                            :label="t('group.invite.title')"
                            :hint="t('group.invite.hint')"
                            :error="inviteError"
                            :submit-label="t('group.invite.button')"
                            :friends="page.friends"
                            :member-ids="memberIds"
                            :member-emails="memberEmails"
                            :disabled="inviteForm.processing"
                            @submit="sendInvites"
                        />
                    </div>
                    <p
                        v-else-if="!page.permissions.can_invite"
                        class="text-fg-soft text-sm"
                    >
                        {{ t('group.memberNotice') }}
                    </p>
                </SectionBox>
            </aside>
        </div>

        <AlertDialog v-model:open="leaveOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{{
                        t('group.leave.title', { group: page.name })
                    }}</AlertDialogTitle>
                    <AlertDialogDescription>{{
                        t('group.leave.text')
                    }}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>{{
                        t('dialog.cancel')
                    }}</AlertDialogCancel>
                    <AlertDialogAction variant="destructive" @click="leave()">{{
                        t('group.leave')
                    }}</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </div>
</template>
