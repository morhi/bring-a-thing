<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRightIcon,
    CalendarCheck,
    CalendarRange,
    CalendarSync,
    Check,
    ClipboardCheck,
    GripVertical,
    ListChecks,
    Repeat,
    Users,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import LoginForm from '@/components/app/login-form.vue';
import Mark from '@/components/app/mark.vue';
import type { MarkAnswer } from '@/components/app/mark.vue';
import AttendanceDemo from '@/components/app/showcase/attendance-demo.vue';
import BigGroupsDemo from '@/components/app/showcase/big-groups-demo.vue';
import CalendarViewDemo from '@/components/app/showcase/calendar-view-demo.vue';
import DemoMark from '@/components/app/showcase/demo-mark.vue';
import FeedDemo from '@/components/app/showcase/feed-demo.vue';
import FollowUpDemo from '@/components/app/showcase/follow-up-demo.vue';
import GroupsDemo from '@/components/app/showcase/groups-demo.vue';
import ListsDemo from '@/components/app/showcase/lists-demo.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';
import WebsiteLayout from '@/layouts/WebsiteLayout.vue';
import { dashboard } from '@/routes';

defineOptions({ layout: WebsiteLayout });

const props = defineProps<{
    welcome: App.Data.WelcomeData;
}>();

const page = usePage();
const { t } = useI18n();

const user = computed(() => page.props.auth.user);

// The tilted tag sits inside the sentence, at a different place per language
const titleParts = computed(() => {
    const [before, rest = ''] = t('welcome.title').split(':tag');
    // Punctuation right after the tag joins it, or the tag padding leaves a gap before the period
    const [, punctuation = '', after = rest] =
        /^([.,!?]+)(.*)$/s.exec(rest) ?? [];

    return { before, tag: t('welcome.tag') + punctuation, after };
});

// The illustration is a fixed example, so its people and dates never change
const people = ['Lena Frei', 'Tobi Keller', 'Mia Rossi', 'Jonas Brand'];

const pollRows = computed<
    { name: string; role: string; marks: MarkAnswer[] }[]
>(() => [
    {
        name: people[0],
        role: t('welcome.mini.role1'),
        marks: ['yes', 'yes', 'maybe'],
    },
    {
        name: people[1],
        role: t('welcome.mini.role2'),
        marks: ['yes', 'maybe', 'yes'],
    },
    {
        name: people[2],
        role: t('welcome.mini.role3'),
        marks: ['no', 'yes', 'yes'],
    },
    {
        name: people[3],
        role: t('welcome.mini.role4'),
        marks: ['yes', 'yes', 'none'],
    },
]);

// Short day.month labels as in the prototype; a fixed picture reads the same in every language
const pollDates = ['20.11.', '21.11.', '27.11.'];
const bestDate = '21.11.';
const eventDate = '21.11.';

const listItems = computed(() => [
    { name: t('welcome.mini.item1'), who: 'Lena', answer: 'yes' as MarkAnswer },
    {
        name: t('welcome.mini.item2'),
        who: '4 + 2',
        answer: 'yes' as MarkAnswer,
    },
    { name: t('welcome.mini.item3'), who: '?', answer: 'none' as MarkAnswer },
]);

// The feed fills a row of its own; the rest are paired by demo height, so rows of two and three stay even
const features = [
    {
        key: 'feed',
        icon: CalendarSync,
        demo: FeedDemo,
        span: 'min-[720px]:col-span-2 min-[1080px]:col-span-3',
    },
    { key: 'bigGroups', icon: Users, demo: BigGroupsDemo, span: '' },
    { key: 'followUp', icon: Repeat, demo: FollowUpDemo, span: '' },
    { key: 'groups', icon: UsersRound, demo: GroupsDemo, span: '' },
    { key: 'lists', icon: ListChecks, demo: ListsDemo, span: '' },
    {
        key: 'calendarView',
        icon: CalendarRange,
        demo: CalendarViewDemo,
        span: '',
    },
    {
        key: 'attendance',
        icon: ClipboardCheck,
        demo: AttendanceDemo,
        span: '',
    },
];

const miniClass =
    'border-border bg-surface-raised flex min-w-0 flex-col gap-2 rounded-xl border p-3 text-xs shadow-md';
</script>

<template>
    <Head :title="t('welcome.login.title')" />

    <div class="flex flex-col">
        <section
            class="-mt-2 grid items-start gap-10 pb-2 min-[900px]:mt-0 min-[900px]:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] min-[900px]:gap-14 min-[900px]:pt-4 min-[900px]:pb-4"
        >
            <div class="flex min-w-0 flex-col gap-[22px]">
                <h1
                    class="max-w-[16ch] text-[clamp(36px,4.4vw+14px,64px)] leading-[1.02] font-[720] tracking-[-0.03em]"
                >
                    {{ titleParts.before
                    }}<span
                        class="bg-primary font-tag text-primary-fg mx-[0.04em] inline-block rotate-(--tag-tilt) rounded-lg px-2.5 pt-0.5 pb-[3px] align-[0.08em] text-[0.78em] leading-[1.2] font-bold shadow-sm"
                        >{{ titleParts.tag }}</span
                    >{{ titleParts.after }}
                </h1>
                <p class="text-fg-muted max-w-[50ch] text-lg">
                    {{ t('welcome.lede') }}
                </p>

                <div
                    class="relative mt-2 grid gap-3.5 min-[560px]:grid-cols-3 min-[560px]:items-start"
                    aria-hidden="true"
                >
                    <div class="flex min-w-0 flex-col gap-2.5">
                        <span
                            class="text-fg-muted flex items-center gap-2 text-[13px] font-semibold"
                        >
                            <b
                                class="font-display text-primary text-[15px] tabular-nums"
                                >1</b
                            >
                            {{ t('welcome.chain.1') }}
                        </span>
                        <div :class="miniClass">
                            <div
                                class="font-display text-sm leading-tight font-[640]"
                            >
                                {{ t('welcome.mini.poll') }}
                            </div>
                            <div
                                class="text-fg-muted grid grid-cols-[minmax(0,1fr)_repeat(3,2.25rem)] items-center gap-x-1 gap-y-[5px]"
                            >
                                <span />
                                <span
                                    v-for="date in pollDates"
                                    :key="date"
                                    :class="[
                                        'text-center text-[11px] font-semibold whitespace-nowrap',
                                        date === bestDate
                                            ? 'text-primary'
                                            : 'text-fg-soft',
                                    ]"
                                    >{{ date }}</span
                                >
                                <!-- The selection row of fix mode: dates are fixed right inside the table -->
                                <span />
                                <span
                                    v-for="date in pollDates"
                                    :key="`fix-${date}`"
                                    :class="[
                                        'mx-auto flex size-3.5 items-center justify-center rounded-[4px]',
                                        date === bestDate
                                            ? 'bg-primary text-primary-fg'
                                            : 'border-control-border border',
                                    ]"
                                >
                                    <Check
                                        v-if="date === bestDate"
                                        class="size-2.5"
                                        :stroke-width="3"
                                    />
                                </span>
                                <template
                                    v-for="row in pollRows"
                                    :key="row.name"
                                >
                                    <!-- The role sits under the avatar, so narrow step cards never cut it -->
                                    <span
                                        class="flex min-w-0 items-center gap-1"
                                    >
                                        <GripVertical
                                            class="text-fg-soft size-3 flex-none"
                                        />
                                        <span
                                            class="flex min-w-0 flex-col items-start gap-0.5"
                                        >
                                            <UserAvatar
                                                :name="row.name"
                                                size="sm"
                                            />
                                            <span
                                                class="text-fg-soft max-w-full text-[10px] leading-tight break-words"
                                                >{{ row.role }}</span
                                            >
                                        </span>
                                    </span>
                                    <DemoMark
                                        v-for="(mark, index) in row.marks"
                                        :key="index"
                                        :answer="mark"
                                    />
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col gap-2.5 min-[560px]:mt-7">
                        <span
                            class="text-fg-muted flex items-center gap-2 text-[13px] font-semibold"
                        >
                            <b
                                class="font-display text-primary text-[15px] tabular-nums"
                                >2</b
                            >
                            {{ t('welcome.chain.2') }}
                        </span>
                        <div :class="miniClass">
                            <div class="flex flex-col gap-1">
                                <span class="text-fg-soft text-[11px]">{{
                                    t('welcome.mini.eventTitle')
                                }}</span>
                                <!-- Mimics the editable title of the fix preview, caret included -->
                                <span
                                    class="border-control-border bg-surface font-display text-fg block min-w-0 rounded-md border px-2 py-1 text-[13px] leading-tight font-[640] break-words"
                                    >{{ t('welcome.mini.event')
                                    }}<span
                                        class="bg-primary ml-px inline-block h-3.5 w-px align-text-bottom"
                                /></span>
                            </div>
                            <div class="flex items-baseline gap-2">
                                <span
                                    class="bg-primary font-tag text-primary-fg inline-block rotate-(--tag-tilt) rounded-lg px-[7px] pt-px pb-0.5 text-xs leading-[1.2] font-bold shadow-sm"
                                    >{{ eventDate }}</span
                                >
                                <span>18:00</span>
                            </div>
                            <div
                                class="text-fg-muted flex items-center gap-1.5"
                            >
                                <!-- A slight overlap only, so every pair of initials stays readable -->
                                <span class="flex flex-none items-center">
                                    <UserAvatar
                                        v-for="name in people"
                                        :key="name"
                                        :name="name"
                                        size="sm"
                                        class="ring-surface-raised -ml-0.5 ring-2 first:ml-0"
                                    />
                                </span>
                                <span>{{ t('welcome.mini.accepted') }}</span>
                            </div>
                            <div
                                class="text-primary flex items-center gap-1.5 font-medium"
                            >
                                <CalendarCheck class="size-3.5 flex-none" />
                                <span class="min-w-0 break-words">{{
                                    t('welcome.mini.calendar')
                                }}</span>
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex min-w-0 flex-col gap-2.5 min-[560px]:mt-14"
                    >
                        <span
                            class="text-fg-muted flex items-center gap-2 text-[13px] font-semibold"
                        >
                            <b
                                class="font-display text-primary text-[15px] tabular-nums"
                                >3</b
                            >
                            {{ t('welcome.chain.3') }}
                        </span>
                        <div :class="miniClass">
                            <div
                                class="font-display text-sm leading-tight font-[640]"
                            >
                                {{ t('welcome.mini.list') }}
                            </div>
                            <div class="flex flex-col gap-[5px]">
                                <div
                                    v-for="item in listItems"
                                    :key="item.name"
                                    class="bg-surface-muted flex items-center gap-2 rounded-[7px] px-2 py-[5px]"
                                >
                                    <Mark
                                        :answer="item.answer"
                                        class="size-4 [&_svg]:size-2.5"
                                    />
                                    <span
                                        class="text-fg min-w-0 flex-1 font-medium break-words"
                                        >{{ item.name }}</span
                                    >
                                    <span class="text-fg-soft">{{
                                        item.who
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="box relative flex flex-col gap-5 overflow-hidden p-7 shadow-md min-[720px]:p-8"
            >
                <span
                    class="from-primary absolute inset-x-0 top-0 h-1.5 bg-linear-to-r to-(--accent)"
                    aria-hidden="true"
                />

                <template v-if="user">
                    <h2 class="text-2xl">{{ t('welcome.loggedIn.title') }}</h2>
                    <p class="text-fg-muted">
                        {{
                            t('welcome.loggedIn.text', {
                                name:
                                    user.name ||
                                    user.email ||
                                    t('common.noName'),
                            })
                        }}
                    </p>
                    <Button
                        as-child
                        size="lg"
                        class="h-(--control-height) w-full"
                    >
                        <Link
                            :href="dashboard().url"
                            class="text-primary-fg hover:text-primary-fg no-underline"
                        >
                            {{ t('welcome.loggedIn.open') }}
                            <ArrowRightIcon aria-hidden="true" />
                        </Link>
                    </Button>
                </template>

                <template v-else>
                    <h2 class="text-2xl">{{ t('welcome.login.title') }}</h2>
                    <LoginForm
                        :expires-in-minutes="
                            props.welcome.link_expires_in_minutes
                        "
                        :link-error="props.welcome.login_link_error"
                    />
                </template>
            </div>
        </section>

        <section
            class="border-border mt-8 flex flex-col gap-8 border-t pt-12 min-[900px]:mt-10"
            aria-labelledby="welcome-showcase-title"
        >
            <div class="flex max-w-[62ch] flex-col gap-3">
                <h2
                    id="welcome-showcase-title"
                    class="text-[clamp(28px,1.6vw+20px,40px)] leading-[1.1] font-[720] tracking-[-0.02em]"
                >
                    {{ t('welcome.showcase.title') }}
                </h2>
                <p class="text-fg-muted text-lg">
                    {{ t('welcome.showcase.lede') }}
                </p>
            </div>

            <div
                class="grid gap-4 min-[720px]:grid-cols-2 min-[1080px]:grid-cols-3 min-[1080px]:gap-5"
            >
                <article
                    v-for="feature in features"
                    :key="feature.key"
                    :class="[
                        'box @container flex min-w-0 flex-col p-6',
                        feature.span,
                    ]"
                >
                    <div
                        class="flex flex-1 flex-col gap-6 @min-[600px]:flex-row @min-[600px]:items-center"
                    >
                        <div class="flex min-w-0 flex-1 flex-col gap-3">
                            <span
                                class="bg-primary-soft text-primary-soft-fg flex size-10 items-center justify-center rounded-lg"
                                aria-hidden="true"
                            >
                                <component :is="feature.icon" class="size-5" />
                            </span>
                            <h3 class="text-[19px] leading-snug">
                                {{ t(`welcome.showcase.${feature.key}.title`) }}
                            </h3>
                            <p class="text-fg-muted max-w-[52ch]">
                                {{ t(`welcome.showcase.${feature.key}.text`) }}
                            </p>
                        </div>

                        <!-- Stacked cards push the demo down, so demos in one row share a baseline -->
                        <div
                            class="mt-auto min-w-0 @min-[600px]:mt-0 @min-[600px]:w-[min(26rem,55%)] @min-[600px]:flex-none @min-[1000px]:w-[min(40rem,50%)]"
                        >
                            <component :is="feature.demo" />
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </div>
</template>
