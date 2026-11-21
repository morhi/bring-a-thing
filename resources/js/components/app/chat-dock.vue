<script setup lang="ts">
/**
 * Place the page content next to its chat panel (F-20).
 *
 * From 1100 px the panel sits in the row and the content narrows; below
 * that the panel is fixed and takes no room in the row.
 */
</script>

<template>
    <div class="flex items-start gap-6">
        <div class="min-w-0 flex-1">
            <slot />
        </div>
        <slot name="panel" />
    </div>
</template>
