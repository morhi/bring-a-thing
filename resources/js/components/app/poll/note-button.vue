<script setup lang="ts">
import { MessageSquarePlus, MessageSquareText } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

/**
 * Open the dialog for the own note on an option (F-06).
 *
 * Sits in the answer group as its fourth button. An existing note shows a filled icon on a soft primary chip,
 * otherwise an outline plus icon invites adding one.
 */
const props = withDefaults(
    defineProps<{
        note?: string | null;
        // Spoken option description, so each button names its option
        optionLabel: string;
        // Matches the size of the answer group around it
        size?: 'sm' | 'lg';
    }>(),
    { note: null, size: 'lg' },
);

const emit = defineEmits<{ open: [] }>();

const { t } = useI18n();

// The small group keeps a 32px tap area through the pseudo element
const sizes = {
    lg: 'size-9',
    sm: "relative size-6 after:absolute after:-inset-1 after:content-['']",
};

const label = computed(() =>
    [
        props.note ? t('poll.note.edit') : t('poll.note.add'),
        props.optionLabel,
        props.note,
    ]
        .filter(Boolean)
        .join(': '),
);
</script>

<template>
    <button
        type="button"
        :aria-label="label"
        :title="note ?? undefined"
        data-feature="F-06"
        :class="
            cn(
                'focus-visible:outline-focus-ring inline-grid shrink-0 cursor-pointer place-items-center rounded-full transition-[color,background-color] duration-(--duration-fast) focus-visible:outline-2 focus-visible:outline-offset-2',
                sizes[size],
                // Without a note it matches the idle answer choices and brightens like them on hover and focus
                note
                    ? 'bg-primary-soft text-primary hover:bg-primary/20'
                    : 'text-fg-soft hover:bg-surface-raised hover:text-fg focus-visible:text-fg',
            )
        "
        @click="emit('open')"
    >
        <!-- Filled bubble; the text lines take the chip colour so they stay visible on the fill -->
        <MessageSquareText
            v-if="note"
            class="[&_path+path]:stroke-primary-soft size-[18px]"
            fill="currentColor"
            aria-hidden="true"
        />
        <MessageSquarePlus v-else class="size-[18px]" aria-hidden="true" />
    </button>
</template>
