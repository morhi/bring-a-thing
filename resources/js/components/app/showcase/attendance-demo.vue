<script setup lang="ts">
import type { MarkAnswer } from '@/components/app/mark.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import { shortWeekday } from '@/components/app/showcase/demo-dates';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import DemoHeading from '@/components/app/showcase/demo-heading.vue';
import DemoMark from '@/components/app/showcase/demo-mark.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show an attendance poll with one column per day and the daily totals (F-07).
 */
const { t, locale } = useI18n();

const days = [
    { date: '2026-08-03', yes: 31 },
    { date: '2026-08-04', yes: 34 },
    { date: '2026-08-05', yes: 28 },
    { date: '2026-08-06', yes: 35 },
    { date: '2026-08-07', yes: 22 },
];

const rows: { name: string; marks: MarkAnswer[] }[] = [
    { name: 'Lena Frei', marks: ['yes', 'yes', 'yes', 'yes', 'no'] },
    { name: 'Tobi Keller', marks: ['no', 'yes', 'yes', 'yes', 'yes'] },
    { name: 'Mia Rossi', marks: ['yes', 'yes', 'maybe', 'yes', 'no'] },
];
</script>

<template>
    <DemoFrame>
        <DemoHeading>{{ t('welcome.showcase.attendance.poll') }}</DemoHeading>
        <div
            class="grid grid-cols-[minmax(0,1fr)_repeat(5,1.75rem)] items-center gap-y-1.5"
        >
            <span />
            <span
                v-for="day in days"
                :key="day.date"
                class="flex flex-col items-center leading-tight"
            >
                <span class="text-fg-soft text-[10px] font-semibold">{{
                    shortWeekday(day.date, locale)
                }}</span>
                <span class="font-display text-fg text-sm font-[720]">{{
                    Number(day.date.slice(8))
                }}</span>
            </span>

            <span class="text-fg-muted font-semibold">{{
                t('poll.totals')
            }}</span>
            <span
                v-for="day in days"
                :key="`total-${day.date}`"
                class="bg-primary-soft text-primary-soft-fg mx-0.5 rounded-md py-0.5 text-center font-bold tabular-nums"
                >{{ day.yes }}</span
            >

            <template v-for="row in rows" :key="row.name">
                <span class="flex min-w-0 items-center gap-1.5">
                    <UserAvatar :name="row.name" size="sm" class="flex-none" />
                    <span class="text-fg font-medium break-words">{{
                        row.name
                    }}</span>
                </span>
                <span
                    v-for="(mark, index) in row.marks"
                    :key="index"
                    class="flex justify-center"
                >
                    <DemoMark :answer="mark" />
                </span>
            </template>
        </div>
    </DemoFrame>
</template>
