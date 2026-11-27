<script setup lang="ts">
import { MessageSquareText } from '@lucide/vue';
import Mark from '@/components/app/mark.vue';
import type { MarkAnswer } from '@/components/app/mark.vue';

/**
 * Show a small static poll answer with the note badge of the real table.
 *
 * A maybe always carries the badge, because the app asks for a note on every maybe.
 */
defineProps<{ answer: MarkAnswer }>();
</script>

<template>
    <span class="relative mx-auto inline-flex">
        <Mark :answer="answer" class="size-4 [&_svg]:size-2.5" />
        <span
            v-if="answer === 'maybe'"
            class="text-fg ring-border-strong bg-surface-raised absolute -top-1 -right-1.5 inline-grid size-3 place-items-center rounded-full ring-1"
        >
            <MessageSquareText
                class="size-2"
                fill="currentColor"
                :stroke-width="2.5"
            />
        </span>
    </span>
</template>
