<script setup lang="ts">
import { MessageSquareText } from '@lucide/vue';
import { inject } from 'vue';
import { noteTooltipKey } from '@/components/app/poll/note-tooltip';
import { cn } from '@/lib/utils';

/**
 * Show the small badge that marks other people's notes inside a note marker (F-06).
 */
const props = defineProps<{ class?: string }>();

const context = inject(noteTooltipKey, null);
</script>

<template>
    <!-- Focusable so keyboard users reach the text; the pseudo element widens the tap target to 32px -->
    <span
        v-if="context?.visible.value"
        tabindex="0"
        role="img"
        :aria-label="context.label.value"
        data-feature="F-06"
        :class="
            cn(
                'focus-visible:outline-focus-ring text-fg ring-border-strong relative z-1 inline-grid size-4 shrink-0 cursor-help place-items-center rounded-full bg-(--box-bg) ring-1 after:absolute after:-inset-2 after:content-[\'\'] focus-visible:outline-2 focus-visible:outline-offset-1',
                props.class,
            )
        "
        @pointerdown="context.track"
        @click="context.toggle"
    >
        <!-- Filled bubble; the text lines take the box colour so they read in both themes -->
        <MessageSquareText
            class="size-3 [&_path+path]:stroke-(--box-bg)"
            fill="currentColor"
            :stroke-width="2.5"
            aria-hidden="true"
        />
    </span>
</template>
