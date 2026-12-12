<script setup lang="ts">
import PollStatusBadge from '@/components/app/poll-status-badge.vue';

const states = [
    { closed: false, fixed: false },
    { closed: true, fixed: true },
    { closed: true, fixed: false },
];
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="poll-status-badge" class="text-xl">PollStatusBadge</h2>
        <p class="text-fg-muted">
            Open, fixed and closed, the same everywhere.
        </p>
        <div
            class="bg-surface-raised text-fg flex flex-wrap gap-3 rounded-2xl p-5"
        >
            <PollStatusBadge
                v-for="state in states"
                :key="`${state.closed}-${state.fixed}`"
                v-bind="state"
            />
        </div>
    </section>
</template>
