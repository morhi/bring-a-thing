<script lang="ts">
// One chat panel per page, so the panel can hand focus back to this button on close
export const chatButtonId = 'chat-button';
export const chatPanelId = 'chat-panel';
</script>

<script setup lang="ts">
import { MessagesSquare } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

/**
 * Header button that opens the chat panel and shows unread messages (F-20).
 */
withDefaults(
    defineProps<{
        unread: number;
        open: boolean;
        // Matches the sibling header buttons of the page
        size?: 'default' | 'sm' | 'lg';
        class?: HTMLAttributes['class'];
    }>(),
    { size: 'default', class: undefined },
);

const emit = defineEmits<{ toggle: [] }>();

const { t } = useI18n();
</script>

<template>
    <Button
        :id="chatButtonId"
        type="button"
        variant="outline"
        :size="size"
        :class="cn('relative', $props.class)"
        :aria-expanded="open"
        :aria-controls="chatPanelId"
        data-feature="F-20"
        @click="emit('toggle')"
    >
        <MessagesSquare aria-hidden="true" />
        <span class="max-[719px]:sr-only">{{ t('chat.button') }}</span>
        <span
            v-if="unread > 0"
            class="bg-primary text-primary-fg grid h-[18px] min-w-[18px] place-items-center rounded-full px-[5px] text-[11px] font-bold tabular-nums"
            aria-hidden="true"
            >{{ unread }}</span
        >
        <span v-if="unread > 0" class="sr-only">{{
            t('chat.unread', { n: unread })
        }}</span>
    </Button>
</template>
