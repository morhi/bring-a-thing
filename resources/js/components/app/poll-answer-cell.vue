<script setup lang="ts">
import { useEventListener } from '@vueuse/core';
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed, ref, shallowRef, useId, watch } from 'vue';
import Mark from '@/components/app/mark.vue';
import type { PollAnswer } from '@/components/app/poll/types';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        answer?: PollAnswer | null;
        editable?: boolean;
        disabled?: boolean;
        // Unique per option, groups the three radios of one cell
        name: string;
        // Spoken option description, e.g. "Saturday, 31 October 2026, 19:00–21:00"
        optionLabel: string;
        participantName?: string;
        // Answer choices in display order; the poll defines them
        choices?: PollAnswer[];
        // Large keeps every choice a 36px touch target, e.g. in the table
        size?: 'lg' | 'md' | 'sm';
        // Stacks the choices, e.g. narrow calendar days and the table cells
        stacked?: boolean;
        // Shows the choices without accepting input, e.g. the own answer on a closed poll
        locked?: boolean;
        // Tints the whole pill in the answer colour, so a picked answer reads at a glance
        tinted?: boolean;
        // Whether a note is saved for this answer; without one, maybe asks for it first (F-06)
        hasNote?: boolean;
    }>(),
    {
        answer: null,
        editable: false,
        disabled: false,
        participantName: '',
        choices: () => ['yes', 'maybe', 'no'],
        size: 'md',
        stacked: false,
        locked: false,
        tinted: false,
        hasNote: false,
    },
);

const emit = defineEmits<{
    'update:answer': [answer: PollAnswer];
    // Maybe was picked without a note; the caller asks for one and saves both together
    needsNote: [];
}>();

defineSlots<{
    // Extra control after the choices, like the note button; arrow keys skip it
    default?: () => unknown;
}>();

// The small calendar group keeps a 32px tap area through the pseudo element
const choiceSizes = {
    lg: 'size-9',
    md: 'size-[30px]',
    sm: "size-6 after:absolute after:-inset-1 after:content-['']",
};

const { t } = useI18n();

// Shows the picked answer right away, until the saved answer arrives or the request ends
const pending = ref<PollAnswer | null>(null);
const shown = computed(() => pending.value ?? props.answer);

watch(
    () => props.answer,
    () => {
        pending.value = null;
    },
);

watch(
    () => props.disabled,
    (disabled) => {
        if (!disabled) {
            pending.value = null;
        }
    },
);

const readOnlyLabel = computed(() => {
    const word = t(`poll.answer.${props.answer ?? 'none'}`);

    return props.participantName ? `${props.participantName}: ${word}` : word;
});

function choose(value: unknown): void {
    const next = value as PollAnswer;

    // Busy keeps the radios focusable instead of disabling them, so arrow keys never drop focus
    if (props.locked || props.disabled || next === shown.value) {
        return;
    }

    // Arrow keys also land here, so only an explicit pick asks for the note; until then the answer stays
    if (needsNote(next)) {
        return;
    }

    pending.value = next;
    emit('update:answer', next);
}

const needsNote = (value: PollAnswer): boolean =>
    value === 'maybe' && !props.hasNote;

// Reka clicks a radio that gets focus while an arrow key is held, which must not count as a pick
let isArrowKeyHeld = false;

useEventListener('keyup', () => {
    isArrowKeyHeld = false;
});

// Click, tap and Space arrive as a click; Reka swallows Enter, so it is bound on its own
function pick(value: PollAnswer): void {
    if (
        !needsNote(value) ||
        isArrowKeyHeld ||
        props.locked ||
        props.disabled ||
        value === shown.value
    ) {
        return;
    }

    emit('needsNote');
}

const noteHintId = useId();

// Keyboard focus on a maybe that is not saved yet shows how to pick it
const hintAnchor = shallowRef<HTMLElement>();

function showHint(event: FocusEvent, value: PollAnswer): void {
    const target = event.target as HTMLElement;

    if (
        !needsNote(value) ||
        props.locked ||
        value === shown.value ||
        !target.matches(':focus-visible')
    ) {
        return;
    }

    hintAnchor.value = target;
}

function hideHint(): void {
    hintAnchor.value = undefined;
}

// Idle choices take the answer colour on hover and a stronger tint while pressed
const hoverTones: Record<PollAnswer, string> = {
    yes: 'group-hover:border-primary! group-hover:text-primary! group-hover:bg-primary/12! group-active:bg-primary/24!',
    maybe: 'group-hover:border-warning! group-hover:text-warning! group-hover:bg-warning/12! group-active:bg-warning/24!',
    no: 'group-hover:border-danger! group-hover:text-danger! group-hover:bg-danger/12! group-active:bg-danger/24!',
};

// A light tint plus a border in the answer colour; the tokens adapt to both themes
const pillTones: Record<PollAnswer, string> = {
    yes: 'bg-primary/12 inset-ring inset-ring-primary',
    maybe: 'bg-warning/14 inset-ring inset-ring-warning',
    no: 'bg-danger/12 inset-ring inset-ring-danger',
};

const interactive = computed(() => !props.locked && !props.disabled);

const steps: Record<string, number> = {
    ArrowRight: 1,
    ArrowDown: 1,
    ArrowLeft: -1,
    ArrowUp: -1,
};

// Reka only checks on arrow focus while the key is still held, so a quick press would just move focus
function arrowSelect(event: KeyboardEvent): void {
    const step = steps[event.key];
    const current = (event.target as HTMLElement | null)?.closest<HTMLElement>(
        '[data-answer]',
    )?.dataset.answer as PollAnswer | undefined;

    if (!step || !current) {
        return;
    }

    const index = props.choices.indexOf(current);
    const length = props.choices.length;

    isArrowKeyHeld = true;
    choose(props.choices[(index + step + length) % length]);
}
</script>

<template>
    <!-- One tab stop per option; arrow keys move between and pick the answers (roving radio group) -->
    <RadioGroupRoot
        v-if="editable || locked"
        :model-value="shown"
        :name="name"
        :disabled="locked"
        :aria-label="t('poll.answerLabel', { option: optionLabel })"
        :aria-disabled="disabled || undefined"
        :class="
            cn(
                'inline-flex gap-0.5 rounded-full p-[3px] transition-[background-color,box-shadow] duration-(--duration-fast)',
                tinted && shown ? pillTones[shown] : 'bg-surface-sunken',
                stacked && 'flex-col',
            )
        "
        @update:model-value="choose"
        @keydown="arrowSelect"
    >
        <RadioGroupItem
            v-for="value in choices"
            :key="value"
            :value="value"
            :data-answer="value"
            :aria-label="t(`poll.answer.${value}`)"
            :aria-describedby="
                needsNote(value) && !locked && shown !== value
                    ? noteHintId
                    : undefined
            "
            @click="pick(value)"
            @keydown.enter="pick(value)"
            @focus="showHint($event, value)"
            @blur="hideHint"
            :class="
                cn(
                    'group relative grid shrink-0 place-items-center rounded-full p-0',
                    'focus-visible:outline-focus-ring focus-visible:outline-2 focus-visible:outline-offset-2',
                    choiceSizes[size],
                    interactive && 'cursor-pointer',
                    shown === value && 'bg-surface-raised shadow-sm',
                    disabled && !locked && 'cursor-progress opacity-60',
                    // The own answer stays fully visible on a closed poll; only the other choices fade
                    locked && shown !== value && 'opacity-40',
                )
            "
        >
            <Mark
                :answer="value"
                aria-hidden="true"
                :class="
                    cn(
                        'transition-[transform,opacity,color,background-color,border-color,filter] duration-(--duration-fast)',
                        size === 'sm'
                            ? 'size-[18px]! [&_svg]:size-3'
                            : 'size-6!',
                        shown !== value &&
                            'border-border-strong! text-fg-soft! border-[1.5px]! border-solid! bg-transparent!',
                        interactive && 'group-active:scale-94',
                        interactive && shown !== value && hoverTones[value],
                        interactive &&
                            shown === value &&
                            'group-hover:brightness-110',
                    )
                "
            />
        </RadioGroupItem>
        <slot />
        <span :id="noteHintId" class="sr-only">{{
            t('poll.maybeNote.keyHint')
        }}</span>
        <!-- Anchored to the focused radio from outside, so showing it never remounts or moves the radios -->
        <TooltipProvider
            v-if="hintAnchor && needsNote('maybe') && shown !== 'maybe'"
        >
            <Tooltip :open="true">
                <TooltipTrigger
                    as="span"
                    class="hidden"
                    :reference="hintAnchor"
                />
                <TooltipContent side="top" :collision-padding="8">
                    {{ t('poll.maybeNote.keyHint') }}
                </TooltipContent>
            </Tooltip>
        </TooltipProvider>
    </RadioGroupRoot>
    <Mark
        v-else
        :answer="answer ?? 'none'"
        :label="readOnlyLabel"
        class="mx-auto"
    />
</template>
