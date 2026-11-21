<script setup lang="ts">
import { ChevronLeft, ChevronRight, LocateFixed } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

/**
 * Frame the month and the week calendar in one card with a shared title row and weekday header (F-06).
 *
 * The title sets its main part bold and the year regular, like a desk calendar; navigation sits top right.
 */
withDefaults(
    defineProps<{
        // Full spoken title, e.g. "April 2027"
        label: string;
        // Bold part of the title: the month or the week range
        title: string;
        // Regular part of the title, the year
        year: number;
        days: { key: string; label: string; day?: number; today?: boolean }[];
        // The week view starts with the hour axis column and scrolls, so the header keeps the same gutter
        axis?: boolean;
        // The compact month centres the names over its small day buttons and keeps the card padding
        centered?: boolean;
        // The shown month or week already contains the earliest option, so jumping there does nothing
        firstShown?: boolean;
    }>(),
    { axis: false, centered: false, firstShown: false },
);

const emit = defineEmits<{ prev: []; first: []; next: [] }>();

const { t } = useI18n();
</script>

<template>
    <!-- The grid runs to the card edges, so the card clips the corner cells to its radius -->
    <div class="box flex min-w-0 flex-col overflow-hidden" data-feature="F-06">
        <div
            class="flex items-center justify-between gap-3 px-3.5 pt-3.5 pb-3 sm:px-5 sm:pt-5"
        >
            <h3
                class="font-display min-w-0 text-xl leading-tight sm:text-2xl"
                aria-live="polite"
            >
                <span class="sr-only">{{ label }}</span>
                <span aria-hidden="true"
                    ><span class="font-bold">{{ `${title} ` }}</span
                    ><span class="font-normal">{{ year }}</span></span
                >
            </h3>
            <span class="inline-flex shrink-0 gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :aria-label="t('cal.prev')"
                    @click="emit('prev')"
                >
                    <ChevronLeft />
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :aria-label="t('cal.first')"
                    :title="t('cal.first')"
                    :disabled="firstShown"
                    @click="emit('first')"
                >
                    <LocateFixed />
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :aria-label="t('cal.next')"
                    @click="emit('next')"
                >
                    <ChevronRight />
                </Button>
            </span>
        </div>
        <div :class="cn('flex min-w-0 flex-col', centered && 'px-3.5 sm:px-5')">
            <div
                :class="
                    cn(
                        'grid',
                        !centered && 'border-calendar-line border-b',
                        axis
                            ? '[scrollbar-gutter:stable] grid-cols-[52px_repeat(var(--days),minmax(0,1fr))] overflow-hidden'
                            : 'grid-cols-7',
                    )
                "
                :style="axis ? { '--days': days.length } : undefined"
                aria-hidden="true"
            >
                <span v-if="axis" />
                <!-- Names and numbers sit top right, where the month cells show their day number -->
                <span
                    v-for="day in days"
                    :key="day.key"
                    :class="
                        cn(
                            'text-fg-soft flex flex-col gap-0.5 py-1.5 text-xs font-semibold',
                            centered
                                ? 'items-center text-center'
                                : 'items-end pr-2 text-right',
                        )
                    "
                >
                    <span>{{ day.label }}</span>
                    <span
                        v-if="day.day !== undefined"
                        :class="
                            cn(
                                'text-fg grid size-7 place-items-center rounded-full text-[17px] leading-none font-medium tabular-nums',
                                day.today &&
                                    'bg-primary text-primary-fg font-semibold',
                            )
                        "
                        >{{ day.day }}</span
                    >
                </span>
            </div>
            <slot />
        </div>
        <!-- Day panel and legend keep the card padding below the edge-to-edge grid -->
        <div
            class="flex flex-col gap-3 px-3.5 pt-3 pb-3.5 empty:hidden sm:px-5 sm:pb-5"
        >
            <slot name="footer" />
        </div>
    </div>
</template>
