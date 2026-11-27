<script setup lang="ts">
import { computed, provide, ref } from 'vue';
import type { NoteGroup } from '@/components/app/poll/note-tooltip';
import { noteTooltipKey } from '@/components/app/poll/note-tooltip';
import type { PollOptionNote } from '@/components/app/poll/types';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

/**
 * Show other people's notes when the marked answer cell or option is hovered or keyboard focused (F-06).
 *
 * A `NoteBadge` placed inside the slot is the visible indicator; on touch a tap on it toggles the notes.
 */
defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        notes?: PollOptionNote[];
        // Several options in one bubble, each under its heading; replaces notes
        groups?: NoteGroup[] | null;
        // Keeps the wrapper without notes, so a first note never remounts the slot and drops its focus
        keepMounted?: boolean;
    }>(),
    { notes: () => [], groups: null, keepMounted: false },
);

const { t } = useI18n();

const shownGroups = computed(() =>
    (props.groups ?? [{ heading: null, notes: props.notes }]).filter(
        (group) => group.notes.length,
    ),
);

const hasNotes = computed(() => shownGroups.value.length > 0);

// Headings and note lines in reading order, for the bubble and the spoken label
const rows = computed(() =>
    shownGroups.value.flatMap((group) => [
        ...(group.heading ? [{ heading: true, text: group.heading }] : []),
        ...group.notes.map((entry) => ({
            heading: false,
            text: t('poll.note.marker', { name: entry.name, note: entry.note }),
        })),
    ]),
);

const open = ref(false);
const pointerType = ref('');

provide(noteTooltipKey, {
    visible: hasNotes,
    label: computed(() => rows.value.map((row) => row.text).join('; ')),
    // Touch has no hover, so a tap toggles the tooltip; a mouse already opened it on hover
    toggle: () => {
        if (pointerType.value === 'mouse') {
            return;
        }

        open.value = !open.value;
    },
    track: (event: PointerEvent) => {
        pointerType.value = event.pointerType;
    },
});

// Focus inside the element counts as well, since the trigger itself is not focusable
function focusIn(event: FocusEvent): void {
    if (!(event.target as HTMLElement).matches(':focus-visible')) {
        return;
    }

    open.value = true;
}

function focusOut(event: FocusEvent): void {
    const element = event.currentTarget as HTMLElement;

    if (element.contains(event.relatedTarget as Node | null)) {
        return;
    }

    open.value = false;
}
</script>

<template>
    <TooltipProvider v-if="hasNotes || keepMounted" :delay-duration="150">
        <Tooltip
            :open="open && hasNotes"
            disable-closing-trigger
            @update:open="open = $event"
        >
            <TooltipTrigger as-child>
                <div v-bind="$attrs" @focusin="focusIn" @focusout="focusOut">
                    <slot />
                </div>
            </TooltipTrigger>
            <TooltipContent
                class="flex-col items-start gap-0.5 whitespace-pre-line"
            >
                <span
                    v-for="(row, index) in rows"
                    :key="index"
                    :class="
                        row.heading && cn('font-semibold', index > 0 && 'mt-1')
                    "
                    >{{ row.text }}</span
                >
            </TooltipContent>
        </Tooltip>
    </TooltipProvider>
    <div v-else v-bind="$attrs">
        <slot />
    </div>
</template>
