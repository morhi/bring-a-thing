<script setup lang="ts">
import { Bell, CalendarDays, Vote } from '@lucide/vue';
import DemoAvatars from '@/components/app/showcase/demo-avatars.vue';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import DemoRow from '@/components/app/showcase/demo-row.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show a group page whose new poll reaches every member as a notification (F-03, F-23).
 */
const { t, tc } = useI18n();

// 24 members: six with an avatar, the rest behind the counter
const shown = [
    'Lena Frei',
    'Tobi Keller',
    'Mia Rossi',
    'Jonas Brand',
    'Nora Weber',
    'Luca Meier',
];
const memberCount = 24;
</script>

<template>
    <DemoFrame>
        <div class="flex items-center justify-between gap-2">
            <span
                class="font-display text-fg min-w-0 text-sm leading-tight font-[640] break-words"
                >{{ t('welcome.showcase.groups.name') }}</span
            >
            <span class="text-fg-muted flex-none">{{
                t('group.stats.members', { n: memberCount })
            }}</span>
        </div>
        <DemoAvatars :names="shown" :rest="memberCount - shown.length" />
        <DemoRow
            :icon="Vote"
            :title="t('welcome.mini.poll')"
            :meta="tc('polls.row.people', 24, { answered: 18, total: 24 })"
        />
        <DemoRow
            :icon="CalendarDays"
            :title="t('welcome.showcase.groups.event')"
            :meta="t('group.events.accepted', { n: 17 })"
        />
        <div
            class="border-border bg-surface-raised flex items-start gap-2 rounded-lg border p-2 shadow-md"
        >
            <span
                class="bg-primary-soft text-primary-soft-fg relative grid size-6 flex-none place-items-center rounded-full"
            >
                <Bell class="size-3.5" />
                <span
                    class="bg-primary ring-surface-raised absolute -top-0.5 -right-0.5 size-2 rounded-full ring-2"
                />
            </span>
            <span class="text-fg min-w-0 leading-snug">{{
                t('notif.newPoll', {
                    name: 'Lena Frei',
                    title: t('welcome.mini.poll'),
                })
            }}</span>
        </div>
    </DemoFrame>
</template>
