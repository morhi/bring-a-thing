<script setup lang="ts">
import { Star } from '@lucide/vue';
import { computed } from 'vue';
import type { MarkAnswer } from '@/components/app/mark.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import DemoAvatars from '@/components/app/showcase/demo-avatars.vue';
import { shortWeekday } from '@/components/app/showcase/demo-dates';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import DemoMark from '@/components/app/showcase/demo-mark.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show a poll table of a big group with roles, totals and missing answers (F-06, F-35).
 */
const { t, locale } = useI18n();

const columns = [
    { date: '2026-11-19', yes: 38, best: false, weekend: false },
    { date: '2026-11-20', yes: 41, best: false, weekend: false },
    { date: '2026-11-21', yes: 52, best: true, weekend: true },
    { date: '2026-11-22', yes: 29, best: false, weekend: true },
];

const rows = computed<{ name: string; role: string; marks: MarkAnswer[] }[]>(
    () => [
        {
            name: 'Lena Frei',
            role: t('welcome.mini.role1'),
            marks: ['yes', 'yes', 'yes', 'no'],
        },
        {
            name: 'Tobi Keller',
            role: t('welcome.mini.role2'),
            marks: ['no', 'yes', 'yes', 'maybe'],
        },
        {
            name: 'Mia Rossi',
            role: t('welcome.mini.role3'),
            marks: ['yes', 'no', 'yes', 'yes'],
        },
        {
            name: 'Jonas Brand',
            role: t('welcome.mini.role4'),
            marks: ['yes', 'maybe', 'yes', 'no'],
        },
    ],
);

// The rest of the 60 members: 56 answered, the 4 below have not
const hiddenRows = 52;
const missing = ['Nora Weber', 'Luca Meier', 'Elif Schmid', 'Simon Graf'];

// Mirrors the column tints of the real table: best first, the weekend only faintly
function tint(column: { best: boolean; weekend: boolean }): string {
    if (column.best) {
        return 'bg-primary-soft';
    }

    return column.weekend
        ? 'bg-surface-sunken/20 dark:bg-surface-sunken/60'
        : '';
}
</script>

<template>
    <DemoFrame>
        <div
            class="grid grid-cols-[minmax(0,1fr)_repeat(4,2.25rem)] items-stretch"
        >
            <span class="border-border border-r" />
            <span
                v-for="column in columns"
                :key="column.date"
                :class="[
                    'flex flex-col items-center rounded-t-md pt-1 pb-1.5 leading-tight',
                    tint(column),
                ]"
            >
                <Star
                    :class="[
                        'size-3 fill-current',
                        column.best ? 'text-primary' : 'invisible',
                    ]"
                />
                <span class="text-fg-soft text-[10px] font-semibold">{{
                    shortWeekday(column.date, locale)
                }}</span>
                <span
                    :class="[
                        'font-display text-sm font-[720] tabular-nums',
                        column.best ? 'text-primary-soft-fg' : 'text-fg',
                    ]"
                    >{{ Number(column.date.slice(8)) }}</span
                >
            </span>

            <span
                class="border-border text-fg-muted flex items-center border-y border-r py-1 pr-2 font-semibold"
                >{{ t('poll.totals') }}</span
            >
            <span
                v-for="column in columns"
                :key="`total-${column.date}`"
                :class="[
                    'border-border text-fg flex items-center justify-center border-y font-semibold tabular-nums',
                    tint(column),
                ]"
                >{{ column.yes }}</span
            >

            <template v-for="row in rows" :key="row.name">
                <span
                    class="border-border flex min-w-0 items-center gap-1.5 border-r py-1 pr-2"
                >
                    <UserAvatar :name="row.name" size="sm" class="flex-none" />
                    <span class="flex min-w-0 flex-col leading-tight">
                        <span class="text-fg font-medium break-words">{{
                            row.name
                        }}</span>
                        <span class="text-fg-soft text-[10px] break-words">{{
                            row.role
                        }}</span>
                    </span>
                </span>
                <span
                    v-for="(mark, index) in row.marks"
                    :key="index"
                    :class="[
                        'flex items-center justify-center',
                        tint(columns[index]),
                    ]"
                >
                    <DemoMark :answer="mark" />
                </span>
            </template>

            <span
                class="border-border text-fg-soft border-r py-1 pr-2 font-semibold"
                >{{ t('common.more', { n: hiddenRows }) }}</span
            >
            <span
                v-for="column in columns"
                :key="`more-${column.date}`"
                :class="['rounded-b-md', tint(column)]"
            />
        </div>

        <div
            class="border-border text-fg-muted flex items-center justify-between gap-2 border-t pt-2"
        >
            <span class="min-w-0 font-semibold break-words">{{
                t('poll.missing')
            }}</span>
            <DemoAvatars :names="missing" />
        </div>
    </DemoFrame>
</template>
