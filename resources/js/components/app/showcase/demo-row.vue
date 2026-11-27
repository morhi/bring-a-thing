<script setup lang="ts">
import { ChevronRight } from '@lucide/vue';
import type { Component } from 'vue';

/**
 * Show a static row shaped like the poll, event and list rows of the app.
 */
defineProps<{
    icon: Component;
    title: string;
    meta?: string;
}>();
</script>

<template>
    <div
        class="bg-surface-muted flex min-w-0 items-center gap-2.5 rounded-[7px] px-2.5 py-2"
    >
        <component :is="icon" class="text-fg-soft size-3.5 flex-none" />
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="text-fg font-semibold break-words">{{ title }}</span>
            <span v-if="meta" class="text-fg-muted break-words">{{
                meta
            }}</span>
        </span>
        <slot />
        <ChevronRight class="text-fg-soft size-3.5 flex-none" />
    </div>
</template>
