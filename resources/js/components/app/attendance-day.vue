<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

/**
 * Show a linked attendance day (F-18), as a chip in the list head or as a line on an item.
 *
 * Without `href` the day is plain text, for people who get no way into the poll.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        href?: string | null;
        variant?: 'chip' | 'line';
    }>(),
    { href: null, variant: 'line' },
);

const { t } = useI18n();

const classes = computed(() => {
    if (props.variant === 'chip') {
        return cn(
            'border-border text-fg-muted inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[13px] font-semibold',
            props.href &&
                'hover:border-primary hover:text-primary focus-visible:outline-focus-ring transition-colors focus-visible:outline-2 focus-visible:outline-offset-2',
        );
    }

    return cn(
        'inline-flex w-fit items-center gap-1.5 text-sm font-semibold',
        props.href
            ? 'text-primary hover:text-primary-hover hover:underline'
            : 'text-fg-muted',
    );
});
</script>

<template>
    <component
        :is="href ? Link : 'span'"
        :href="href ?? undefined"
        :class="classes"
        data-feature="F-18"
    >
        <CalendarCheck
            :class="variant === 'chip' ? 'size-3.5' : 'size-4'"
            aria-hidden="true"
        />
        {{ t('list.attendance.day', { date: label }) }}
    </component>
</template>
