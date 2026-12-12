<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    Check,
    Link2,
    ListChecks,
    LogIn,
    Plus,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy as releaseSharedClaim,
    store as storeSharedClaim,
} from '@/actions/App/Http/Controllers/SharedRosterClaimController';
import { store as storeSharedItem } from '@/actions/App/Http/Controllers/SharedRosterItemController';
import AttendanceDay from '@/components/app/attendance-day.vue';
import type {
    ClaimEntry,
    ClaimRequest,
} from '@/components/app/claim-controls.vue';
import EmptyState from '@/components/app/empty-state.vue';
import ItemFormDialog from '@/components/app/item-form-dialog.vue';
import ItemRow from '@/components/app/item-row.vue';
import LoginForm from '@/components/app/login-form.vue';
import type { LoginPendingClaim } from '@/components/app/login-form.vue';
import { formatDate } from '@/components/app/poll/dates';
import ProgressBar from '@/components/app/progress-bar.vue';
import SectionBox from '@/components/app/section-box.vue';
import SectionBoxItem from '@/components/app/section-box-item.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import LinkifiedText from '@/components/app/linkified-text.vue';
import { useI18n } from '@/composables/use-i18n';
import WebsiteLayout from '@/layouts/WebsiteLayout.vue';
import {
    attendanceDayLabel,
    attendanceWarning,
    groupItemsByDate,
    itemFields,
    ownAttendanceDay,
    relativeDay,
} from '@/lib/roster-items';

defineOptions({ layout: WebsiteLayout });

/**
 * Shared list for people with the share link (F-19).
 *
 * Guests see the list without other people's email addresses; claiming or adding
 * opens the login on the same page, and all pending claims and item drafts complete after it.
 */
const props = defineProps<{ roster: App.Data.SharedRosterData }>();

const { t, locale } = useI18n();
const page = usePage();

const loggedIn = computed(() => page.props.auth.user !== null);
const items = computed(() => props.roster.items);
const doneCount = computed(
    () => items.value.filter((item) => item.is_fully_claimed).length,
);
const groups = computed(() => groupItemsByDate(items.value, locale.value));
const grouped = computed(
    () => groups.value.length > 1 || groups.value[0]?.key !== 'all',
);
const listDate = computed(() =>
    props.roster.date
        ? formatDate(props.roster.date, locale.value, {
              weekday: 'long',
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          })
        : null,
);

function claimsOf(item: App.Data.RosterItemData): ClaimEntry[] {
    return item.claims.map((claim, index) => ({
        id: `${item.id}-${index}`,
        accountId: null,
        name: claim.user_name,
        quantity: claim.quantity,
        isOwn: claim.is_own,
        canRemove: claim.is_own,
    }));
}

// Only a logged-in viewer has an answer to be warned about (F-18)
function ownWarning(item: App.Data.RosterItemData): string | null {
    return item.attendance_warning
        ? attendanceWarning(
              item.attendance_day,
              page.props.auth.user?.id ?? null,
              null,
              locale.value,
          )
        : null;
}

// In-place login (F-01, F-19): claims and adds wait in the session and complete in order after the login

const pendingActions = computed(() => props.roster.pending_actions);
const loginOpen = ref(pendingActions.value.length > 0);
const loginPanel = useTemplateRef<HTMLElement>('loginPanel');

// The actions already wait in the session, so the login only carries the way back to this list
const pendingClaim = computed<LoginPendingClaim>(() => ({
    rosterToken: props.roster.token,
    itemId: null,
    quantity: null,
}));

function pendingLabel(action: App.Data.SharedPendingActionData): string {
    return action.kind === 'add'
        ? t('list.guest.pendingAdd', { item: action.name })
        : t('list.guest.pendingClaim', { item: action.name });
}

function openLogin(): void {
    loginOpen.value = true;
    nextTick(() => {
        loginPanel.value?.scrollIntoView({
            block: 'center',
            behavior: 'smooth',
        });
        loginPanel.value
            ?.querySelector<HTMLInputElement>('input[type="email"]')
            ?.focus({ preventScroll: true });
    });
}

const claimingItem = ref<number | null>(null);
const claimErrors = ref<Record<number, string>>({});

function claim(item: App.Data.RosterItemData, request: ClaimRequest): void {
    claimingItem.value = item.id;
    claimErrors.value = { ...claimErrors.value, [item.id]: '' };

    router.post(
        storeSharedClaim([props.roster.token, item.slug]).url,
        request.quantity === null ? {} : { quantity: request.quantity },
        {
            preserveScroll: true,
            onSuccess: () => {
                if (!loggedIn.value) {
                    openLogin();
                }
            },
            onError: (errors) => {
                const message = Object.values(errors)[0] ?? '';

                claimErrors.value = {
                    ...claimErrors.value,
                    [item.id]: message,
                };
                toast.error(message);
            },
            onFinish: () => (claimingItem.value = null),
        },
    );
}

// Only the own claim is removable through the share link (F-15)
function release(item: App.Data.RosterItemData): void {
    claimingItem.value = item.id;

    router.delete(releaseSharedClaim([props.roster.token, item.slug]).url, {
        preserveScroll: true,
        onError: (errors) => toast.error(Object.values(errors)[0] ?? ''),
        onFinish: () => (claimingItem.value = null),
    });
}

// Adding (F-14 setting): a guest's draft waits in the session until the login on this page

const addOpen = ref(false);

function onItemSaved(): void {
    if (!loggedIn.value) {
        openLogin();
    }
}

const buttonClass = 'h-(--control-height) px-4';
const chipClass =
    'border-border text-fg-muted inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[13px] font-semibold';
</script>

<template>
    <Head :title="roster.title" />

    <div class="flex flex-col gap-10" data-feature="F-19">
        <header class="flex flex-col gap-[18px]" data-feature="F-13">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex min-w-0 flex-[1_1_320px] flex-col gap-2.5">
                    <h1 class="text-h1 break-words">{{ roster.title }}</h1>
                    <p
                        v-if="roster.parent_title"
                        class="text-fg-muted text-sm font-semibold break-words"
                    >
                        {{
                            t('list.placement.for', {
                                title: roster.parent_title,
                            })
                        }}
                    </p>
                    <p
                        v-if="roster.description"
                        class="text-fg-muted max-w-[65ch] text-[17px] break-words whitespace-pre-line"
                    >
                        <LinkifiedText :text="roster.description" />
                    </p>
                    <div
                        v-if="roster.date || roster.attendance_day"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <template v-if="listDate && roster.date">
                            <span :class="chipClass">
                                <CalendarDays
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                {{ listDate }}
                            </span>
                            <Badge
                                v-if="roster.is_past"
                                class="bg-surface-muted text-fg-muted"
                                >{{ t('list.past') }}</Badge
                            >
                            <Badge
                                v-else
                                class="bg-primary-soft text-primary-soft-fg"
                                >{{ relativeDay(roster.date) }}</Badge
                            >
                        </template>
                        <AttendanceDay
                            v-if="roster.attendance_day"
                            variant="chip"
                            :label="
                                attendanceDayLabel(
                                    roster.attendance_day,
                                    locale,
                                )
                            "
                        />
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="!loggedIn && !loginOpen"
                        variant="outline"
                        :class="buttonClass"
                        @click="openLogin()"
                    >
                        <LogIn aria-hidden="true" />
                        {{ t('list.guest.login') }}
                    </Button>
                    <Button
                        v-if="roster.can_add_items && items.length"
                        :class="buttonClass"
                        data-feature="F-14"
                        @click="addOpen = true"
                    >
                        <Plus aria-hidden="true" />
                        {{ t('list.item.add') }}
                    </Button>
                </div>
            </div>

            <span
                v-if="items.length"
                class="text-fg-muted flex max-w-[360px] items-center gap-2.5 text-sm tabular-nums"
            >
                <ProgressBar
                    :done="doneCount"
                    :total="items.length"
                    :label="t('list.items.title')"
                />
                {{
                    t('dash.lists.claimed', {
                        done: doneCount,
                        total: items.length,
                    })
                }}
            </span>

            <div
                v-if="!loggedIn"
                class="border-border bg-surface-muted text-fg flex gap-3 rounded-xl border p-4 text-sm"
            >
                <Link2
                    class="text-fg-muted mt-0.5 size-5 shrink-0"
                    aria-hidden="true"
                />
                <span>{{ t('list.guest.note') }}</span>
            </div>
            <div
                v-if="roster.is_all_taken"
                class="bg-primary-soft text-primary-soft-fg flex gap-3 rounded-xl p-4 text-sm"
                role="status"
            >
                <Check class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <span
                    ><b>{{ t('list.allTaken.title') }}</b>
                    {{ t('list.allTaken.text') }}</span
                >
            </div>
        </header>

        <section
            v-if="loginOpen && !loggedIn"
            ref="loginPanel"
            class="box flex max-w-[560px] flex-col gap-4 p-5 sm:p-7"
            aria-labelledby="guest-login-title"
            data-feature="F-01"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 id="guest-login-title" class="text-h2">
                    {{
                        pendingActions.length
                            ? t('list.guest.loginToContinue')
                            : t('welcome.login.title')
                    }}
                </h2>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('dialog.close')"
                    @click="loginOpen = false"
                >
                    <X />
                </Button>
            </div>
            <div
                v-if="pendingActions.length"
                class="text-fg-muted flex flex-col gap-1.5"
            >
                <p>{{ t('list.guest.pendingTitle') }}</p>
                <ol class="list-decimal pl-5">
                    <li v-for="(action, index) in pendingActions" :key="index">
                        {{ pendingLabel(action) }}
                    </li>
                </ol>
            </div>
            <LoginForm
                :expires-in-minutes="roster.link_expires_in_minutes"
                :pending-claim="pendingClaim"
                id-prefix="guest-login"
            />
        </section>

        <SectionBox
            id="items-title"
            :title="t('list.items.title')"
            :count="items.length"
        >
            <template v-if="items.length">
                <div
                    v-for="group in groups"
                    :key="group.key"
                    class="flex flex-col gap-3 [&+&]:mt-4"
                >
                    <h3
                        v-if="grouped"
                        class="text-fg-muted flex items-center gap-2 text-sm font-semibold"
                    >
                        <CalendarDays class="size-4" aria-hidden="true" />
                        {{ group.label }}
                    </h3>
                    <ul class="flex flex-col gap-3">
                        <SectionBoxItem
                            v-for="item in group.items"
                            :key="item.id"
                            as="li"
                            class="p-[18px] md:px-[22px] md:py-5"
                        >
                            <ItemRow
                                :item="{
                                    id: item.id,
                                    name: item.name,
                                    quantity: item.quantity,
                                    unit: item.unit,
                                    notes: item.notes,
                                    fields: itemFields(
                                        item,
                                        roster.custom_fields,
                                    ),
                                    attendanceDay: ownAttendanceDay(
                                        item,
                                        roster.attendance_day,
                                        locale,
                                    ),
                                }"
                                :claims="claimsOf(item)"
                                :can-claim="item.can_claim"
                                :attendance-warning="ownWarning(item)"
                                :error="claimErrors[item.id] || null"
                                :processing="claimingItem === item.id"
                                @claim="claim(item, $event)"
                                @release="release(item)"
                            />
                        </SectionBoxItem>
                    </ul>
                </div>
            </template>
            <EmptyState
                v-else
                :title="t('list.empty.title')"
                :text="
                    roster.can_add_items
                        ? t('list.empty.textAdd')
                        : t('list.empty.textWait')
                "
                :icon="ListChecks"
            >
                <Button
                    v-if="roster.can_add_items"
                    size="lg"
                    :class="buttonClass"
                    data-feature="F-14"
                    @click="addOpen = true"
                >
                    <Plus aria-hidden="true" />
                    {{ t('list.empty.add') }}
                </Button>
            </EmptyState>
        </SectionBox>

        <ItemFormDialog
            v-model:open="addOpen"
            :list-title="roster.title"
            :custom-fields="roster.custom_fields"
            :url="storeSharedItem(roster.token).url"
            @saved="onItemSaved"
        />
    </div>
</template>
