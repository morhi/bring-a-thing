<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import type { Component } from 'vue';
import { rowLinkClass } from '@/lib/row-link';

withDefaults(
    defineProps<{
        href: string;
        icon: Component;
        // Spoken name of the icon when it carries information, such as the poll type
        iconLabel?: string;
        // Past rows get a muted title and icon; the text keeps its contrast, and the "Past" badge says it in words
        past?: boolean;
        // Fixed count width below the wide grid, so the count starts at the same x in every row of a section
        countClass?: string;
        // The row has nothing to say in the context column, so below the wide grid it must not reserve a line or a column for it
        noContext?: boolean;
    }>(),
    { iconLabel: undefined, countClass: 'w-[5.5rem]' },
);
</script>

<template>
    <!-- Every column renders even when its slot is empty, so the same field sits at the same x in every row -->
    <Link :href="href" :class="[rowLinkClass, '@container block py-2.5']">
        <span
            :class="[
                `grid min-h-9 grid-cols-[1rem_minmax(0,1fr)_1.25rem] content-center items-center gap-x-3 [grid-template-areas:'icon_title_chev'_'._sub_.'_'._meta_.'_'._badge_.'] @[72rem]:grid-cols-[1rem_minmax(12rem,1fr)_minmax(12rem,1fr)_11.5rem_9rem_18.5rem_1.25rem] @[72rem]:[grid-template-areas:'icon_title_context_date_count_badge_chev'_'._sub_._._._._.']`,
                // Medium: without context, meta and badges share the line under the title
                noContext &&
                    `@[34rem]:@max-[72rem]:grid-cols-[1rem_auto_minmax(0,1fr)_1.25rem] @[34rem]:@max-[72rem]:[grid-template-areas:'icon_title_title_chev'_'._sub_sub_.'_'._meta_badge_.']`,
            ]"
        >
            <component
                :is="icon"
                :class="[
                    'text-fg-soft size-4 [grid-area:icon]',
                    past && 'opacity-60',
                ]"
                aria-hidden="true"
            />
            <span
                :class="[
                    'group-hover:text-primary min-w-0 font-semibold break-words [grid-area:title]',
                    past && 'text-fg-muted',
                ]"
            >
                <span v-if="iconLabel" class="sr-only">{{ iconLabel }}: </span>
                <slot name="title" />
            </span>
            <!-- A row of its own, so icon and chevron stay level with the title -->
            <span
                v-if="$slots.sub"
                class="text-fg-muted min-w-0 text-sm [grid-area:sub]"
            >
                <slot name="sub" />
            </span>
            <!-- Narrow: context on its own line, date and count wrap below; medium: one meta line; wide: the wrapper dissolves into the row columns -->
            <span
                :class="[
                    'text-fg-muted mt-0.5 flex min-w-0 flex-wrap items-center gap-x-3 text-sm [grid-area:meta] @[72rem]:contents',
                    !noContext &&
                        '@[34rem]:grid @[34rem]:grid-cols-[minmax(4.5rem,1fr)_auto_auto] @[34rem]:gap-x-0',
                ]"
            >
                <span
                    :class="[
                        'min-w-0 basis-full break-words @[34rem]:pr-3 @[72rem]:pr-0 @[72rem]:[grid-area:context]',
                        noContext && 'hidden @[72rem]:block',
                    ]"
                >
                    <slot name="context" />
                </span>
                <!-- Always rendered from the medium width on, so an undated row keeps the count in its column -->
                <span
                    :class="[
                        'whitespace-nowrap tabular-nums @[72rem]:pr-0 @[72rem]:[grid-area:date]',
                        !noContext && '@[34rem]:pr-3',
                        !$slots.date && 'hidden',
                        !$slots.date &&
                            (noContext ? '@[72rem]:block' : '@[34rem]:block'),
                    ]"
                >
                    <slot name="date" />
                </span>
                <span
                    :class="[
                        'flex items-center gap-2 whitespace-nowrap tabular-nums @[72rem]:w-auto @[72rem]:justify-start @[72rem]:[grid-area:count]',
                        // Right-aligned only as the last column next to the context
                        !noContext && '@[34rem]:justify-end',
                        countClass,
                    ]"
                >
                    <slot name="count" />
                </span>
            </span>
            <!-- Narrow: badges get their own line, so the title keeps the width; the line collapses without badges -->
            <span
                :class="[
                    'mt-1 flex flex-wrap items-center gap-1.5 [grid-area:badge] @[72rem]:mt-0 @[72rem]:justify-end [&:not(:has(*))]:hidden',
                    noContext && '@[34rem]:mt-0.5',
                ]"
            >
                <slot name="badges" />
            </span>
            <ChevronRight
                class="text-fg-soft size-5 [grid-area:chev]"
                aria-hidden="true"
            />
        </span>
    </Link>
</template>
