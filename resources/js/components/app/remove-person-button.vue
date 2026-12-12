<script setup lang="ts">
import { X } from '@lucide/vue';
import { Button } from '@/components/ui/button';

/**
 * Show the one button that removes a person: member, participant or friend (F-04, F-05, F-11).
 */
defineProps<{
    // Names who gets removed, the icon alone says nothing
    label: string;
}>();
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="icon"
        class="text-fg-muted hover:text-danger shrink-0"
        :aria-label="label"
    >
        <X aria-hidden="true" />
    </Button>
</template>
