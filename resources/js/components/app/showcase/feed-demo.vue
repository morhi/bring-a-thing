<script setup lang="ts">
import { computed } from 'vue';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show a calendar app that subscribed to the personal feed (F-34).
 */
const { t } = useI18n();

const entries = computed(() => [
    {
        date: '19.11.',
        time: '19:30',
        title: t('welcome.showcase.feed.rehearsal'),
        status: t('welcome.showcase.feed.tentative'),
        accepted: false,
    },
    {
        date: '21.11.',
        time: '19:00',
        title: t('welcome.mini.event'),
        status: t('welcome.showcase.feed.accepted'),
        accepted: true,
    },
    // An open poll of its own: fixing a poll closes it and removes its reservations
    {
        date: '12.12.',
        time: '',
        title: t('calendar.reserved', {
            title: t('welcome.showcase.feed.poll'),
        }),
        status: '',
        accepted: false,
    },
]);
</script>

<template>
    <DemoFrame>
        <div class="text-fg-muted flex items-center gap-1.5 font-semibold">
            <span class="bg-primary size-2 rounded-full" />
            {{ t('calendar.name') }}
        </div>
        <div
            v-for="entry in entries"
            :key="entry.date"
            :class="[
                'flex items-center gap-2.5 rounded-[7px] px-2 py-1.5',
                entry.status
                    ? 'bg-surface-muted'
                    : 'border-border-strong border border-dashed',
            ]"
        >
            <span
                class="font-display text-fg w-10 flex-none font-semibold tabular-nums"
                >{{ entry.date }}</span
            >
            <span class="flex min-w-0 flex-1 flex-col">
                <span class="text-fg font-medium break-words">{{
                    entry.title
                }}</span>
                <span v-if="entry.time" class="text-fg-soft tabular-nums">{{
                    entry.time
                }}</span>
            </span>
            <span
                v-if="entry.status"
                :class="[
                    'flex-none rounded-full px-2 py-0.5 text-[11px] font-semibold',
                    entry.accepted
                        ? 'bg-primary-soft text-primary-soft-fg'
                        : 'bg-warning-soft text-warning',
                ]"
                >{{ entry.status }}</span
            >
        </div>
    </DemoFrame>
</template>
