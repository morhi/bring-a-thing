<script setup lang="ts">
import { CalendarDays, ListChecks, Vote } from '@lucide/vue';
import ActionBar from '@/components/app/action-bar.vue';

const actions = [
    {
        href: '#action-bar',
        label: 'New poll',
        icon: Vote,
        feature: 'F-06',
    },
    {
        href: '#action-bar-event',
        label: 'New event',
        icon: CalendarDays,
        feature: 'F-10',
    },
    {
        href: '#action-bar-list',
        label: 'New list',
        icon: ListChecks,
        feature: 'F-13',
    },
];
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="action-bar" class="text-xl">ActionBar</h2>
        <p class="text-fg-muted">
            The create actions below a page header. The first one is primary;
            pages pass only what the person may do, and no actions render
            nothing.
        </p>
        <div class="bg-ground text-fg flex flex-col gap-4 rounded-2xl p-5">
            <ActionBar :actions="actions" />
            <ActionBar :actions="actions.slice(0, 1)" />
        </div>
    </section>
</template>
