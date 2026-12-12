<script setup lang="ts">
import { CalendarDays, Vote } from '@lucide/vue';
import DateBlock from '@/components/app/date-block.vue';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import DemoHeading from '@/components/app/showcase/demo-heading.vue';
import DemoRow from '@/components/app/showcase/demo-row.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show an event page with its follow-up poll and the rehearsals fixed from it (F-10, F-12).
 */
const { t, tc } = useI18n();
</script>

<template>
    <DemoFrame>
        <div class="flex items-center gap-3">
            <DateBlock date="2026-11-21" fixed />
            <span class="flex min-w-0 flex-col gap-0.5">
                <span
                    class="font-display text-fg text-sm leading-tight font-[640] break-words"
                    >{{ t('welcome.mini.event') }}</span
                >
                <span class="text-fg-muted"
                    >19:00 · {{ t('group.events.accepted', { n: 9 }) }}</span
                >
            </span>
        </div>
        <DemoHeading>{{ t('event.followUps') }}</DemoHeading>
        <DemoRow
            :icon="Vote"
            :title="t('welcome.showcase.followUp.poll')"
            :meta="tc('polls.row.people', 9, { answered: 8, total: 9 })"
        />
        <DemoHeading>{{ t('event.children') }}</DemoHeading>
        <DemoRow
            :icon="CalendarDays"
            :title="t('welcome.showcase.followUp.rehearsal')"
            meta="12.11. · 19:30"
        />
        <DemoRow
            :icon="CalendarDays"
            :title="t('welcome.showcase.feed.rehearsal')"
            meta="19.11. · 19:30"
        />
    </DemoFrame>
</template>
