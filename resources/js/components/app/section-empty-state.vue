<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { Component } from 'vue';
import EmptyState from '@/components/app/empty-state.vue';

// The one empty state every dashboard section shows when it has no content
withDefaults(
    defineProps<{
        title: string;
        text?: string;
        // The section's type icon; the check only fits "nothing left to do"
        icon?: Component;
    }>(),
    { text: undefined, icon: () => Check },
);
</script>

<template>
    <EmptyState :icon="icon" :title="title" :text="text">
        <slot />
    </EmptyState>
</template>
