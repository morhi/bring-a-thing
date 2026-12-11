<script setup lang="ts">
import { CalendarCheck, GripVertical, Star } from '@lucide/vue';
import { useElementSize } from '@vueuse/core';
import { computed, nextTick, useTemplateRef, watch } from 'vue';
import Mark from '@/components/app/mark.vue';
import PollAnswerCell from '@/components/app/poll-answer-cell.vue';
import {
    describeOption,
    formatDate,
    fromIso,
} from '@/components/app/poll/dates';
import NoteButton from '@/components/app/poll/note-button.vue';
import NoteBadge from '@/components/app/poll/note-badge.vue';
import NoteMarker from '@/components/app/poll/note-marker.vue';
import RoleLine from '@/components/app/role-line.vue';
import type {
    PollAnswer,
    PollAnswers,
    PollGridOption,
    PollGridParticipant,
    PollKey,
    PollNotes,
    PollOptionNote,
    PollOptionTotals,
    PollRowMove,
} from '@/components/app/poll/types';
import UserAvatar from '@/components/app/user-avatar.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { useI18n } from '@/composables/use-i18n';
import { useNameColumnWidth } from '@/composables/use-name-column-width';
import { useRowSorting } from '@/composables/use-row-sorting';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        options: PollGridOption[];
        // Rows in display order; the caller decides whether the current person is pinned first
        participants: PollGridParticipant[];
        answers: PollAnswers;
        totals: Record<string, PollOptionTotals>;
        // Computed by the backend (F-06): most yes, then fewest no, ties all listed
        bestOptionIds?: PollKey[];
        // True when the fewest-no rule decided the best option, so the no counts explain it
        showNoTotals?: boolean;
        currentParticipantId?: PollKey | null;
        closed?: boolean;
        // Blocks the own row while an answer is being saved
        busy?: boolean;
        // Ties each radio group to this poll when several grids share a page
        idPrefix?: string;
        // "Edit answers" (F-06): these rows get the answer group for an editor
        editableParticipantIds?: PollKey[];
        // Notes keyed like answers (F-06); the own row edits them, other rows show a marker
        notes?: PollNotes;
        // Fix mode (F-09): adds the row of checkboxes under the totals
        selectable?: boolean;
        selectedOptionIds?: PollKey[];
        // Shared row order (F-06): adds a drag handle that also takes the arrow keys
        reorderable?: boolean;
        // This row stays where it is: no handle, and no row moves in front of it
        pinnedParticipantId?: PollKey | null;
        // The own row is done (F-06), so it reads like everyone else's
        ownDone?: boolean;
        // Role lines under the names (F-35): these rows take typing, also when closed or done
        editableRoleIds?: PollKey[];
        roleMaxLength: number;
    }>(),
    {
        bestOptionIds: () => [],
        showNoTotals: false,
        currentParticipantId: null,
        closed: false,
        busy: false,
        idPrefix: 'poll',
        editableParticipantIds: () => [],
        notes: () => ({}),
        selectable: false,
        selectedOptionIds: () => [],
        reorderable: false,
        pinnedParticipantId: null,
        ownDone: false,
        editableRoleIds: () => [],
    },
);

const emit = defineEmits<{
    answer: [optionId: PollKey, answer: PollAnswer];
    answerFor: [participantId: PollKey, optionId: PollKey, answer: PollAnswer];
    editNote: [optionId: PollKey];
    selectOption: [optionId: PollKey, selected: boolean];
    // The unpinned rows in their new order, and the move that led there
    reorder: [participantIds: PollKey[], move: PollRowMove];
    dragging: [active: boolean];
    setRole: [participantId: PollKey, role: string, done: () => void];
    editingRole: [active: boolean];
    // Maybe was picked without a note; the participant is only set in "Edit answers"
    needsNote: [optionId: PollKey, participantId?: PollKey];
}>();

defineSlots<{
    // Controls under the own name, like "fill open"
    'own-actions'?: () => unknown;
}>();

const { t, locale } = useI18n();

const bestIds = computed(() => new Set(props.bestOptionIds.map(String)));
const selectedIds = computed(
    () => new Set(props.selectedOptionIds.map(String)),
);

const columns = computed(() =>
    props.options.map((option) => {
        const key = String(option.id);
        const fixed = !!option.fixed;

        return {
            option,
            key,
            fixed,
            best: !fixed && bestIds.value.has(key),
            // The option date is already the viewer's local day; 0 and 6 are Sunday and Saturday everywhere
            weekend: [0, 6].includes(fromIso(option.date).getDay()),
            weekday: formatDate(option.date, locale.value, {
                weekday: 'short',
            }).replace('.', ''),
            day: formatDate(option.date, locale.value, {
                day: 'numeric',
            }).replace('.', ''),
            month: formatDate(option.date, locale.value, {
                month: 'short',
            }).replace('.', ''),
            monthKey: option.date.slice(0, 7),
            // The compact column only fits the start; the full range is in the column title
            time: option.start ?? '',
            description: describeOption(option, locale.value),
            totals: props.totals[key] ?? { yes: 0, maybe: 0, no: 0 },
        };
    }),
);

// Many options get narrow columns so the table stays readable; few options keep roomy ones
const COMPACT_FROM_COLUMNS = 10;
const isCompact = computed(() => columns.value.length > COMPACT_FROM_COLUMNS);

// Consecutive columns of one month share a header cell, so the day columns stay narrow
const monthGroups = computed(() =>
    columns.value.reduce<{ key: string; label: string; span: number }[]>(
        (groups, column) => {
            const last = groups[groups.length - 1];

            if (last && last.key === column.monthKey) {
                last.span++;

                return groups;
            }

            groups.push({
                key: column.monthKey,
                label: column.month,
                span: 1,
            });

            return groups;
        },
        [],
    ),
);

// Marks the first column of each month after the first, where the month divider line goes
const monthStarts = computed(() => {
    const starts = new Set<string>();
    let previous = '';

    columns.value.forEach((column, index) => {
        if (index > 0 && column.monthKey !== previous) {
            starts.add(column.key);
        }

        previous = column.monthKey;
    });

    return starts;
});

const editableIds = computed(
    () => new Set(props.editableParticipantIds.map(String)),
);

// The caller only passes ids while the poll accepts edits, so closed does not apply here
const isEditable = (participant: PollGridParticipant): boolean =>
    editableIds.value.has(String(participant.id));

const editableRoles = computed(
    () => new Set(props.editableRoleIds.map(String)),
);

const isCurrent = (participant: PollGridParticipant): boolean =>
    props.currentParticipantId !== null &&
    String(participant.id) === String(props.currentParticipantId);

// The own row takes answers directly until it is done or the poll takes none
const isAnswering = (participant: PollGridParticipant): boolean =>
    isCurrent(participant) && !props.closed && !props.ownDone;

// A fixed option keeps its answers while the poll stays open (F-09), so its cells read like other people's
const isLockedCell = (
    participant: PollGridParticipant,
    column: { fixed: boolean },
): boolean =>
    column.fixed && (isAnswering(participant) || isEditable(participant));

const isPinned = (participant: PollGridParticipant): boolean =>
    props.pinnedParticipantId !== null &&
    String(participant.id) === String(props.pinnedParticipantId);

function moveRow(from: number, to: number): void {
    const ids = props.participants
        .filter((participant) => !isPinned(participant))
        .map((participant) => participant.id);

    if (to < 0 || to >= ids.length) {
        return;
    }

    const [moved] = ids.splice(from, 1);
    ids.splice(to, 0, moved);

    // The target is the last row the moved one passed, so the move keeps its meaning on a newer order
    const place = to > from ? 'after' : 'before';

    emit('reorder', ids, {
        person: moved,
        target: ids[to > from ? to - 1 : to + 1],
        place,
    });
}

function moveByKey(participant: PollGridParticipant, step: -1 | 1): void {
    const from = props.participants
        .filter((row) => !isPinned(row))
        .findIndex((row) => row.id === participant.id);

    moveRow(from, from + step);
}

// The name column grows with its content or is resized, so the sticky month label follows its real width
const nameColumn = useTemplateRef<HTMLTableCellElement>('nameColumn');
const { width: nameColumnWidth } = useElementSize(nameColumn, undefined, {
    box: 'border-box',
});

const root = useTemplateRef<HTMLDivElement>('root');
const {
    width: savedNameWidth,
    min: minNameWidth,
    max: maxNameWidth,
    startResize,
    resize,
    endResize,
    resizeByKey,
} = useNameColumnWidth(
    computed(() => root.value?.parentElement ?? null),
    nameColumnWidth,
);

// Set on each cell, because the drag ghost clones a row outside the table
const nameStyle = computed(() =>
    savedNameWidth.value === null
        ? undefined
        : { '--name-col': `${savedNameWidth.value}px` },
);

// Without a saved width the column follows its content within these bounds
const nameCellClass = computed(() =>
    savedNameWidth.value === null
        ? 'max-w-[132px] min-w-[104px] sm:max-w-[200px] sm:min-w-[150px]'
        : 'w-(--name-col) max-w-(--name-col) min-w-(--name-col)',
);

// Cells ignore max-width, so their content carries it; a set width subtracts the cell padding
const nameContentClass = computed(() =>
    savedNameWidth.value === null
        ? 'max-w-[112px] sm:max-w-[176px]'
        : 'w-[calc(var(--name-col)-20px)] sm:w-[calc(var(--name-col)-24px)]',
);

// A set width truncates the header row labels, so narrowing never wraps them into taller rows
const nameLabelClass = computed(() =>
    savedNameWidth.value === null
        ? ''
        : cn('block truncate', nameContentClass.value),
);

// Padding 24, avatar with gap 32, drag handle 20 and "(you)" 30 leave less than a short name below this
const AVATAR_MIN_COLUMN_WIDTH = 180;

// Phones never show the avatar; a narrow set width drops it in all rows, so the names stay aligned
const avatarClass = computed(() =>
    savedNameWidth.value !== null &&
    savedNameWidth.value < AVATAR_MIN_COLUMN_WIDTH
        ? 'hidden'
        : 'max-sm:hidden',
);

const head = useTemplateRef<HTMLTableSectionElement>('head');
const body = useTemplateRef<HTMLTableSectionElement>('body');

useRowSorting(body, () => props.reorderable, {
    move: moveRow,
    dragging: (active) => emit('dragging', active),
});

// The scroll margin keeps the element below the sticky header rows, which a plain scroll would ignore
function reveal(element: HTMLElement): void {
    element.style.scrollMarginTop = `${Math.ceil(head.value?.getBoundingClientRect().height ?? 0)}px`;
    element.scrollIntoView({ block: 'nearest', inline: 'nearest' });
}

// Asks what is painted at the top and bottom edge, so any overlay and the scroll areas' edges count
function isCovered(element: HTMLElement): boolean {
    const { left, width, top, bottom } = element.getBoundingClientRect();

    return [top + 1, bottom - 1].some(
        (y) =>
            !element.contains(document.elementFromPoint(left + width / 2, y)),
    );
}

// Focusing counts a field or handle under a sticky header as visible, so the browser does not scroll to it
function revealFocused(event: FocusEvent): void {
    const target = event.target as HTMLElement;

    if (!target.matches('[data-row-handle], [data-role-field]')) {
        return;
    }

    // After the browser's own focus scroll; a visible element stays put, so a click never moves the page
    requestAnimationFrame(() => {
        if (document.activeElement === target && isCovered(target)) {
            reveal(target);
        }
    });
}

// Moving a row in the DOM drops focus, so the focused handle gets it back after a new order renders
watch(
    () => props.participants.map((participant) => participant.id).join(),
    async () => {
        const focused = document.activeElement;

        if (
            !(focused instanceof HTMLElement) ||
            !body.value?.contains(focused)
        ) {
            return;
        }

        // Moving a row in the DOM can blur its role field, which must not count as leaving it
        focused.dataset.rowMoving = '';
        await nextTick();
        delete focused.dataset.rowMoving;
        focused.focus();

        if (focused.hasAttribute('data-row-handle')) {
            reveal(focused);
        }
    },
);

function answerOf(
    participant: PollGridParticipant,
    optionId: PollKey,
): PollAnswer | null {
    return props.answers[String(participant.id)]?.[String(optionId)] ?? null;
}

function noteOf(
    participant: PollGridParticipant,
    optionId: PollKey,
): string | null {
    return props.notes[String(participant.id)]?.[String(optionId)] ?? null;
}

// The note of a row as a marker entry; empty keeps the cell unmarked
function cellNotes(
    participant: PollGridParticipant,
    optionId: PollKey,
): PollOptionNote[] {
    const note = noteOf(participant, optionId);

    return note ? [{ name: displayName(participant), note }] : [];
}

// Edit mode lists people without any answer too, so their rows say why they are empty
function hasAnyAnswer(participant: PollGridParticipant): boolean {
    return Object.keys(props.answers[String(participant.id)] ?? {}).length > 0;
}

function displayName(participant: PollGridParticipant): string {
    return participant.name || participant.email || t('common.noName');
}

function headerTitle(column: {
    description: string;
    best: boolean;
    fixed: boolean;
}): string {
    if (column.fixed) {
        return `${column.description} · ${t('group.polls.fixed')}`;
    }

    return column.best
        ? `${column.description} · ${t('poll.best')}`
        : column.description;
}

function selectionLabel(column: {
    description: string;
    fixed: boolean;
}): string {
    const label = t('poll.fix.selectOption', { date: column.description });

    return column.fixed ? `${label} · ${t('poll.fix.alreadyFixed')}` : label;
}

// Fixed and best stay dominant; the weekend only gets a faint tint so it is easy to find
function cellTint(column: {
    best: boolean;
    fixed: boolean;
    weekend: boolean;
}): string {
    if (column.fixed) {
        return 'bg-success-soft shadow-[inset_2px_0_0_var(--primary),inset_-2px_0_0_var(--primary)]';
    }

    if (column.best) {
        return 'bg-primary-soft';
    }

    // Light needs a lower alpha to stay about half as strong as the green; dark already reads that way
    return column.weekend
        ? 'bg-surface-sunken/20 dark:bg-surface-sunken/60'
        : '';
}
</script>

<template>
    <div
        ref="root"
        class="box w-fit max-w-full min-w-0 overflow-hidden"
        data-feature="F-06"
    >
        <!-- Box fits the table, so a few options stay left-aligned instead of stretching -->
        <!-- The only scroll area of the app; capped in height so the header rows can stick -->
        <div
            class="relative max-h-[75vh] max-w-full min-w-0 overflow-auto overscroll-x-contain focus-visible:outline-offset-[-2px]"
            tabindex="0"
            role="region"
            :aria-label="t('poll.grid')"
        >
            <table class="w-max border-separate border-spacing-0 text-sm">
                <!-- Opaque base, so rows do not shine through the translucent column tints while scrolling -->
                <thead ref="head" class="sticky top-0 z-3 bg-(--box-bg)">
                    <tr>
                        <th
                            ref="nameColumn"
                            scope="col"
                            rowspan="2"
                            :class="
                                cn(
                                    'border-border sticky left-0 z-2 border-b bg-(--box-bg) pl-3 shadow-[1px_0_0_var(--border)] sm:pl-4',
                                    nameCellClass,
                                )
                            "
                            :style="nameStyle"
                            :aria-label="t('poll.who')"
                        >
                            <span class="sr-only">{{ t('poll.who') }}</span>
                            <!-- Inside the edge, as the next header cell would cover an overhang -->
                            <div
                                role="separator"
                                tabindex="0"
                                aria-orientation="vertical"
                                :aria-label="t('poll.nameColumn.resize')"
                                :aria-valuenow="
                                    savedNameWidth ??
                                    Math.max(
                                        minNameWidth,
                                        Math.round(nameColumnWidth),
                                    )
                                "
                                :aria-valuemin="minNameWidth"
                                :aria-valuemax="maxNameWidth"
                                class="group focus-visible:outline-focus-ring absolute inset-y-0 right-0 flex w-6 cursor-col-resize touch-none items-center justify-end pr-1 select-none focus-visible:outline-offset-[-2px]"
                                @pointerdown="startResize"
                                @pointermove="resize"
                                @lostpointercapture="endResize"
                                @keydown.left.prevent="resizeByKey(-1)"
                                @keydown.right.prevent="resizeByKey(1)"
                            >
                                <span
                                    class="bg-border-strong group-hover:bg-primary group-focus-visible:bg-primary group-active:bg-primary h-6 w-0.5 rounded-full"
                                    aria-hidden="true"
                                />
                            </div>
                        </th>
                        <th
                            v-for="(group, index) in monthGroups"
                            :key="group.key"
                            scope="colgroup"
                            :colspan="group.span"
                            :class="
                                cn(
                                    'text-fg-muted bg-(--box-bg) px-1.5 pt-2 pb-0.5 text-left text-xs font-semibold whitespace-nowrap',
                                    index > 0 && 'border-border border-l',
                                )
                            "
                        >
                            <!-- The extra 6px equal the cell padding -->
                            <span
                                class="sticky"
                                :style="{ left: `${nameColumnWidth + 6}px` }"
                                >{{ group.label }}</span
                            >
                        </th>
                    </tr>
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            :title="headerTitle(column)"
                            :class="
                                cn(
                                    'border-border relative border-b bg-(--box-bg) pt-1 pb-1.5 text-center align-top',
                                    isCompact
                                        ? 'w-12 max-w-12 min-w-12 px-0.5'
                                        : 'w-[84px] max-w-[84px] min-w-[84px] px-2',
                                    monthStarts.has(column.key) && 'border-l',
                                    cellTint(column),
                                )
                            "
                        >
                            <span
                                class="flex h-3.5 items-center justify-center"
                            >
                                <span
                                    v-if="column.fixed"
                                    class="text-primary inline-flex"
                                >
                                    <CalendarCheck
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">{{
                                        t('group.polls.fixed')
                                    }}</span>
                                </span>
                                <span
                                    v-else-if="column.best"
                                    class="text-primary inline-flex"
                                >
                                    <Star
                                        class="size-3.5 fill-current"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">{{
                                        t('poll.best')
                                    }}</span>
                                </span>
                            </span>
                            <span
                                class="text-fg-soft block text-[11px] leading-tight font-semibold tracking-[0.02em]"
                                >{{ column.weekday }}</span
                            >
                            <span
                                :class="
                                    cn(
                                        'font-display block text-base leading-tight font-[720] tabular-nums',
                                        column.best
                                            ? 'text-primary-soft-fg'
                                            : 'text-fg',
                                    )
                                "
                            >
                                {{ column.day }}
                            </span>
                            <span
                                v-if="column.time"
                                class="text-fg block text-[10px] leading-tight font-semibold tabular-nums"
                            >
                                {{ column.time }}
                            </span>
                            <span
                                v-if="column.option.label"
                                class="text-fg-muted block truncate text-[10px] leading-tight font-normal"
                            >
                                {{ column.option.label }}
                            </span>
                            <span class="sr-only">{{
                                column.description
                            }}</span>
                        </th>
                    </tr>
                    <tr>
                        <th
                            scope="row"
                            :class="
                                cn(
                                    'border-border-strong bg-surface-muted text-fg-muted sticky left-0 z-2 border-b py-1.5 pr-2 pl-3 text-left text-[13px] font-semibold shadow-[1px_0_0_var(--border)] sm:pl-4',
                                    nameCellClass,
                                )
                            "
                            :style="nameStyle"
                        >
                            <span :class="nameLabelClass">{{
                                t('poll.totals')
                            }}</span>
                        </th>
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            :class="
                                cn(
                                    'border-border-strong border-b px-0.5 py-1.5 text-center align-top font-semibold whitespace-nowrap tabular-nums',
                                    monthStarts.has(column.key) &&
                                        'border-l border-l-(--border)',
                                    column.fixed || column.best
                                        ? cellTint(column)
                                        : column.weekend
                                          ? 'bg-surface-sunken/60 dark:bg-surface-sunken'
                                          : 'bg-surface-muted',
                                )
                            "
                        >
                            <span class="sr-only">
                                {{
                                    [
                                        t('poll.totals.yes', {
                                            n: column.totals.yes,
                                        }),
                                        t('poll.totals.maybe', {
                                            n: column.totals.maybe,
                                        }),
                                        t('poll.totals.no', {
                                            n: column.totals.no,
                                        }),
                                    ].join(', ')
                                }}
                            </span>
                            <!-- Stacked so three counts fit the narrow column -->
                            <span
                                aria-hidden="true"
                                class="flex flex-col items-center gap-0.5"
                            >
                                <span
                                    class="text-fg inline-flex items-center gap-0.5 text-sm"
                                >
                                    <Mark
                                        answer="yes"
                                        class="size-3.5! [&_svg]:size-2"
                                    />
                                    {{ column.totals.yes }}
                                </span>
                                <span
                                    v-if="column.totals.maybe"
                                    class="text-fg-muted inline-flex items-center gap-0.5 text-[11px]"
                                >
                                    <Mark
                                        answer="maybe"
                                        class="size-3! border-[1.5px]! [&_svg]:size-2"
                                    />
                                    {{ column.totals.maybe }}
                                </span>
                                <span
                                    v-if="showNoTotals"
                                    class="text-fg-muted inline-flex items-center gap-0.5 text-[11px]"
                                >
                                    <Mark
                                        answer="no"
                                        class="size-3! [&_svg]:size-2"
                                    />
                                    {{ column.totals.no }}
                                </span>
                            </span>
                        </td>
                    </tr>
                    <tr v-if="selectable" data-feature="F-09">
                        <th
                            scope="row"
                            :class="
                                cn(
                                    'border-border-strong text-fg-muted sticky left-0 z-2 border-b bg-(--box-bg) py-1.5 pr-2 pl-3 text-left text-[13px] font-semibold shadow-[1px_0_0_var(--border)] sm:pl-4',
                                    nameCellClass,
                                )
                            "
                            :style="nameStyle"
                        >
                            <span :class="nameLabelClass">{{
                                t('poll.fix.select')
                            }}</span>
                        </th>
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            :title="
                                column.fixed
                                    ? t('poll.fix.alreadyFixed')
                                    : undefined
                            "
                            :class="
                                cn(
                                    'border-border-strong border-b px-0.5 py-1.5 text-center align-middle',
                                    monthStarts.has(column.key) &&
                                        'border-l border-l-(--border)',
                                    cellTint(column),
                                )
                            "
                        >
                            <Checkbox
                                class="bg-control border-control-border data-disabled:border-fg-soft mx-auto data-disabled:cursor-not-allowed data-disabled:border-dashed data-disabled:bg-transparent data-disabled:opacity-40"
                                :model-value="selectedIds.has(column.key)"
                                :disabled="column.fixed"
                                :aria-label="selectionLabel(column)"
                                @update:model-value="
                                    emit(
                                        'selectOption',
                                        column.option.id,
                                        $event === true,
                                    )
                                "
                            />
                        </td>
                    </tr>
                </thead>
                <!-- The box border closes the last row -->
                <tbody
                    ref="body"
                    class="[--own-row-bg:color-mix(in_oklab,var(--fg)_7%,var(--box-bg))] [&>tr:last-child>*]:border-b-0"
                    @focusin="revealFocused"
                >
                    <tr
                        v-for="participant in participants"
                        :key="participant.id"
                        :data-sortable-row="
                            reorderable && !isPinned(participant)
                                ? ''
                                : undefined
                        "
                        :class="
                            isCurrent(participant) ? 'bg-(--own-row-bg)' : ''
                        "
                    >
                        <th
                            scope="row"
                            :class="
                                cn(
                                    'border-border sticky left-0 z-2 border-b py-1.5 pr-2 pl-3 text-left font-semibold shadow-[1px_0_0_var(--border)] sm:pl-4',
                                    nameCellClass,
                                    isCurrent(participant)
                                        ? 'bg-(--own-row-bg) shadow-[inset_3px_0_0_var(--primary),1px_0_0_var(--border)]'
                                        : 'bg-(--box-bg)',
                                    // Answer groups make the cells tall, so the name starts at the top
                                    isAnswering(participant) &&
                                        'pt-2.5 align-top',
                                )
                            "
                            :style="nameStyle"
                        >
                            <span
                                :class="
                                    cn(
                                        'flex min-w-0 items-center gap-2',
                                        nameContentClass,
                                    )
                                "
                            >
                                <UserAvatar
                                    :name="participant.name"
                                    :email="participant.email"
                                    size="sm"
                                    :class="avatarClass"
                                />
                                <span class="min-w-0 flex-1">
                                    <!-- Only the name truncates; on phones "(you)" leaves it the room, as the own row is tinted and edged -->
                                    <span
                                        class="flex min-w-0 gap-1"
                                        :title="displayName(participant)"
                                    >
                                        <span class="truncate">{{
                                            displayName(participant)
                                        }}</span>
                                        <span
                                            v-if="isCurrent(participant)"
                                            class="text-fg-soft flex-none font-normal max-sm:sr-only"
                                            >({{ t('group.member.you') }})</span
                                        >
                                    </span>
                                    <RoleLine
                                        :role="participant.role ?? null"
                                        :editable="
                                            editableRoles.has(
                                                String(participant.id),
                                            )
                                        "
                                        :person-name="displayName(participant)"
                                        :max-length="roleMaxLength"
                                        @save="
                                            (role, done) =>
                                                emit(
                                                    'setRole',
                                                    participant.id,
                                                    role,
                                                    done,
                                                )
                                        "
                                        @editing="emit('editingRole', $event)"
                                    />
                                    <span
                                        v-if="
                                            isEditable(participant) &&
                                            !hasAnyAnswer(participant)
                                        "
                                        class="text-fg-soft block truncate text-xs font-normal"
                                        >{{
                                            t('poll.editAnswers.noAnswer')
                                        }}</span
                                    >
                                </span>
                                <!-- Behind the name, so a row without a handle needs no empty slot; the margins take room from the padding -->
                                <!-- A span, because a button does not start a drag in every browser -->
                                <span
                                    v-if="reorderable && !isPinned(participant)"
                                    role="button"
                                    tabindex="0"
                                    data-row-handle
                                    class="text-fg-soft hover:bg-surface-muted hover:text-fg focus-visible:outline-focus-ring -mr-2 -ml-1 inline-flex h-9 w-6 flex-none cursor-grab touch-none items-center justify-center rounded-md select-none focus-visible:outline-offset-[-2px] active:cursor-grabbing"
                                    :aria-label="
                                        t('poll.rows.move', {
                                            name: displayName(participant),
                                        })
                                    "
                                    @keydown.up.prevent="
                                        moveByKey(participant, -1)
                                    "
                                    @keydown.down.prevent="
                                        moveByKey(participant, 1)
                                    "
                                >
                                    <GripVertical
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                            </span>
                            <div
                                v-if="
                                    isCurrent(participant) &&
                                    !ownDone &&
                                    $slots['own-actions']
                                "
                                :class="cn('mt-1.5', nameContentClass)"
                            >
                                <slot name="own-actions" />
                            </div>
                        </th>
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            :title="
                                isLockedCell(participant, column)
                                    ? t('poll.option.fixedLocked')
                                    : undefined
                            "
                            :class="
                                cn(
                                    'border-border relative border-b px-0.5 py-2.5 text-center align-middle',
                                    monthStarts.has(column.key) && 'border-l',
                                    cellTint(column),
                                )
                            "
                        >
                            <!-- Stacked so the three choices and the note button keep 36px targets in the narrow column -->
                            <PollAnswerCell
                                v-if="isAnswering(participant) && !column.fixed"
                                :answer="
                                    answerOf(participant, column.option.id)
                                "
                                editable
                                stacked
                                size="lg"
                                tinted
                                :disabled="busy"
                                :name="`${idPrefix}-answer-${column.key}`"
                                :option-label="column.description"
                                :has-note="
                                    !!noteOf(participant, column.option.id)
                                "
                                @needs-note="
                                    emit('needsNote', column.option.id)
                                "
                                @update:answer="
                                    emit('answer', column.option.id, $event)
                                "
                            >
                                <!-- Always open; without an answer the dialog explains that a note needs one (F-06) -->
                                <NoteButton
                                    :note="
                                        noteOf(participant, column.option.id)
                                    "
                                    :option-label="column.description"
                                    size="lg"
                                    @open="emit('editNote', column.option.id)"
                                />
                            </PollAnswerCell>
                            <!-- The answer and its badge show the note on hover and focus, not the rest of the cell -->
                            <NoteMarker
                                v-else
                                :notes="
                                    cellNotes(participant, column.option.id)
                                "
                                :keep-mounted="
                                    isEditable(participant) && !column.fixed
                                "
                                class="relative mx-auto w-fit"
                            >
                                <PollAnswerCell
                                    v-if="
                                        isEditable(participant) && !column.fixed
                                    "
                                    :answer="
                                        answerOf(participant, column.option.id)
                                    "
                                    editable
                                    stacked
                                    size="lg"
                                    tinted
                                    :disabled="busy"
                                    :name="`${idPrefix}-answer-${participant.id}-${column.key}`"
                                    :option-label="column.description"
                                    :participant-name="displayName(participant)"
                                    :has-note="
                                        !!noteOf(participant, column.option.id)
                                    "
                                    @needs-note="
                                        emit(
                                            'needsNote',
                                            column.option.id,
                                            participant.id,
                                        )
                                    "
                                    @update:answer="
                                        emit(
                                            'answerFor',
                                            participant.id,
                                            column.option.id,
                                            $event,
                                        )
                                    "
                                />
                                <PollAnswerCell
                                    v-else
                                    :answer="
                                        answerOf(participant, column.option.id)
                                    "
                                    :name="`${idPrefix}-answer-${column.key}`"
                                    :option-label="column.description"
                                    :participant-name="displayName(participant)"
                                />
                                <NoteBadge
                                    class="absolute -top-2.5 -right-2.5"
                                />
                            </NoteMarker>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
