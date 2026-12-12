<script setup lang="ts">
/**
 * Lay out the join pages behind group, event and poll invite links (F-04, F-26, F-27).
 *
 * The default slot adds details below the lede, "form" is the box to join with.
 */
defineProps<{
    title: string;
    lede: string;
}>();
</script>

<template>
    <div
        class="grid items-start gap-8 py-2 md:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] md:gap-14 md:py-6"
    >
        <div class="flex min-w-0 flex-col items-start gap-3.5">
            <h1 class="text-h1 [overflow-wrap:anywhere]">{{ title }}</h1>
            <p class="text-fg-muted max-w-[52ch] text-lg">{{ lede }}</p>
            <slot />
        </div>

        <div
            class="box-float flex min-w-0 flex-col gap-(--space-stack) p-6 sm:p-7"
        >
            <slot name="form" />
        </div>
    </div>
</template>
