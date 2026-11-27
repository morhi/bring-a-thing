<script setup lang="ts">
/**
 * Frame a decorative feature demo on the start page.
 *
 * Hidden from screen readers and inert, because the card text beside it carries the meaning.
 */
defineProps<{
    // A flat, sunken frame for content that is not part of the app
    muted?: boolean;
}>();
</script>

<template>
    <div
        aria-hidden="true"
        inert
        :class="[
            'border-border pointer-events-none flex min-w-0 flex-col gap-2.5 overflow-hidden rounded-xl border p-3 text-xs select-none',
            muted ? 'bg-surface-muted' : 'bg-surface-raised shadow-md',
        ]"
    >
        <slot />
    </div>
</template>
