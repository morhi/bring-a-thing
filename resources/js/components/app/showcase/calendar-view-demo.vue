<script setup lang="ts">
import type { MarkAnswer } from '@/components/app/mark.vue';
import { shortWeekday } from '@/components/app/showcase/demo-dates';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import DemoHeading from '@/components/app/showcase/demo-heading.vue';
import DemoMark from '@/components/app/showcase/demo-mark.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show the week view of a poll next to a separate, neutral personal agenda (F-06).
 *
 * The agenda is a plain mock in its own frame, so nothing suggests the app reads it.
 */
const { t, locale } = useI18n();

// Two days keep the columns wide enough for the labels in a half-width frame
const days = ['2026-11-16', '2026-11-17'];
const hours = [18, 19, 20, 21];
const firstHour = 18;
const lastHour = 22;

type Block = { day: number; start: number; end: number };

// Tuesday clashes with the agenda, so the own answer there is no
const slots: (Block & { answer: MarkAnswer })[] = [
    { day: 0, start: 19, end: 21, answer: 'yes' },
    { day: 1, start: 19.5, end: 21.5, answer: 'no' },
];

const busy: Block[] = [
    { day: 1, start: 19, end: 21 },
    { day: 0, start: 21, end: 22 },
];

function place(block: Block): Record<string, string> {
    const span = lastHour - firstHour;

    return {
        top: `${((block.start - firstHour) / span) * 100}%`,
        height: `${((block.end - block.start) / span) * 100}%`,
    };
}

function clock(hour: number): string {
    return `${Math.floor(hour)}:${hour % 1 ? '30' : '00'}`;
}
</script>

<template>
    <div class="grid min-w-0 grid-cols-2 gap-2">
        <DemoFrame
            v-for="panel in ['poll', 'agenda']"
            :key="panel"
            :muted="panel === 'agenda'"
        >
            <DemoHeading>{{
                t(`welcome.showcase.calendarView.${panel}`)
            }}</DemoHeading>
            <div class="grid grid-cols-2 gap-1">
                <span
                    v-for="day in days"
                    :key="day"
                    class="text-fg-soft text-right text-[10px] leading-tight font-semibold"
                    >{{ shortWeekday(day, locale) }}
                    <b class="font-display text-fg text-xs">{{
                        Number(day.slice(8))
                    }}</b></span
                >
            </div>
            <div class="relative grid h-32 grid-cols-2 gap-1">
                <span
                    v-for="(hour, index) in hours"
                    :key="hour"
                    class="border-border absolute inset-x-0 border-t"
                    :style="{ top: `${(index / hours.length) * 100}%` }"
                />
                <div
                    v-for="(day, dayIndex) in days"
                    :key="day"
                    class="relative"
                >
                    <template v-if="panel === 'poll'">
                        <div
                            v-for="slot in slots.filter(
                                (block) => block.day === dayIndex,
                            )"
                            :key="slot.start"
                            class="border-border bg-surface-raised absolute inset-x-0 flex flex-col items-center justify-between rounded-md border px-0.5 py-1 shadow-sm"
                            :style="place(slot)"
                        >
                            <span
                                class="text-fg-muted text-[10px] leading-none tabular-nums"
                                >{{ clock(slot.start) }}</span
                            >
                            <DemoMark :answer="slot.answer" />
                        </div>
                    </template>
                    <template v-else>
                        <div
                            v-for="block in busy.filter(
                                (entry) => entry.day === dayIndex,
                            )"
                            :key="block.start"
                            class="border-fg-soft bg-fg-soft/30 text-fg absolute inset-x-0 overflow-hidden rounded-md border-l-[3px] px-1 py-0.5 text-[10px] leading-tight font-semibold"
                            :style="place(block)"
                        >
                            {{ t('welcome.showcase.calendarView.busy') }}
                        </div>
                    </template>
                </div>
            </div>
        </DemoFrame>
    </div>
</template>
