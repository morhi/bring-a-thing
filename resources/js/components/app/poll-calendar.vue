<script setup lang="ts">
import { useElementSize, useMediaQuery } from '@vueuse/core';
import { computed, ref, useTemplateRef } from 'vue';
import AnswerDot from '@/components/app/poll/answer-dot.vue';
import CalendarDayPanel from '@/components/app/poll/calendar-day-panel.vue';
import CalendarOption from '@/components/app/poll/calendar-option.vue';
import CalendarShell from '@/components/app/poll/calendar-shell.vue';
import NoteButton from '@/components/app/poll/note-button.vue';
import type { NoteGroup } from '@/components/app/poll/note-tooltip';
import { markerNotesFor } from '@/components/app/poll/note-tooltip';
import {
    HOUR_END,
    HOUR_HEIGHT,
    HOUR_START,
    hourLabel,
    slotStyle,
} from '@/components/app/poll/calendar';
import {
    addDays,
    dateLocale,
    describeOption,
    fromIso,
    mondayOf,
    toIso,
    toMinutes,
    toTime,
} from '@/components/app/poll/dates';
import type {
    OptionCalendarMode,
    PollAnswer,
    PollGridOption,
    PollKey,
    PollOptionNote,
    PollOptionTotals,
} from '@/components/app/poll/types';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        mode: OptionCalendarMode;
        // Chronological, as the backend sends them; the tab order follows it
        options: PollGridOption[];
        // The current person's answers keyed by option id
        answers: Record<string, PollAnswer>;
        totals: Record<string, PollOptionTotals>;
        // Accepted for callers but unused: "Best option" only shows in the table view
        bestOptionIds?: PollKey[];
        // False when the current person is not asked, so no own answer exists
        showAnswers?: boolean;
        closed?: boolean;
        busy?: boolean;
        idPrefix?: string;
        // The current person's notes and the notes of other people, both keyed by option id (F-06)
        notes?: Record<string, string>;
        otherNotes?: Record<string, PollOptionNote[]>;
    }>(),
    {
        notes: () => ({}),
        otherNotes: () => ({}),
        bestOptionIds: () => [],
        showAnswers: true,
        closed: false,
        busy: false,
        idPrefix: 'poll',
    },
);

const emit = defineEmits<{
    answer: [optionId: PollKey, answer: PollAnswer];
    editNote: [optionId: PollKey];
    needsNote: [optionId: PollKey];
}>();

const { t, locale } = useI18n();

// Tall enough for the time line and the answer row of a block
const BLOCK_MIN_HEIGHT = 48;

// The small answer selector with its note button (four 24px buttons, gaps and padding: 108px)
// plus the padding of a month cell or the padding and border of a week block
const MONTH_CELL_MIN_WIDTH = 120;
const BLOCK_MIN_WIDTH = 122;
// Room on each side of a block for the 2px focus outline with its 2px offset, so the card edge never clips it
const BLOCK_INSET = 5;
const MONTH_GAP = 1;
const HOUR_AXIS_WIDTH = 52;

const localeTag = computed(() => dateLocale(locale.value));
const narrow = useMediaQuery('(max-width: 719px)');
const small = useMediaQuery('(max-width: 639px)');

// Measured, because the card around the calendar can be narrower than the viewport suggests
const root = useTemplateRef<HTMLElement>('root');
const { width } = useElementSize(root);

// Opens where the poll starts; a poll without options falls back to the current month
const todayIso = toIso(new Date());
// ISO dates sort like strings, so the smallest one is the earliest option
const firstOptionDate = computed(() =>
    props.options.reduce<string | null>(
        (first, option) =>
            first === null || option.date < first ? option.date : first,
        null,
    ),
);
const anchor = fromIso(firstOptionDate.value ?? todayIso);
const monthCursor = ref(new Date(anchor.getFullYear(), anchor.getMonth(), 1));
const weekAnchor = ref(anchor);

type Entry = {
    option: PollGridOption;
    key: string;
    answer: PollAnswer | null;
    yes: number;
    totals: PollOptionTotals;
    note: string | null;
    otherNotes: PollOptionNote[];
};

const entries = computed<Entry[]>(() =>
    props.options.map((option) => {
        const key = String(option.id);

        return {
            option,
            key,
            answer: props.answers[key] ?? null,
            yes: props.totals[key]?.yes ?? 0,
            totals: props.totals[key] ?? { yes: 0, maybe: 0, no: 0 },
            note: props.notes[key] ?? null,
            otherNotes: props.otherNotes[key] ?? [],
        };
    }),
);

function entriesOn(day: string): Entry[] {
    return entries.value.filter((entry) => entry.option.date === day);
}

function answerOf(optionId: PollKey): PollAnswer | null {
    return props.answers[String(optionId)] ?? null;
}

function noteOf(optionId: PollKey): string | null {
    return props.notes[String(optionId)] ?? null;
}

// The panel spells out every note, the own one included, since touch screens cannot hover a marker
function panelNotes(optionId: PollKey): PollOptionNote[] {
    const others = props.otherNotes[String(optionId)] ?? [];
    const own = noteOf(optionId);

    if (!own || !props.showAnswers) {
        return others;
    }

    return [{ name: t('group.member.you'), note: own }, ...others];
}

// A fixed option keeps its answers while the poll stays open (F-09)
function isLocked(entry: Entry): boolean {
    return props.closed || !!entry.option.fixed;
}

function answer(entry: Entry, value: PollAnswer): void {
    emit('answer', entry.option.id, value);
}

function shortDay(date: Date): string {
    return date
        .toLocaleDateString(localeTag.value, { weekday: 'short' })
        .replace('.', '');
}

/* Month view for whole-day polls */

const weekdayLabels = computed(() => {
    const monday = mondayOf(new Date(2026, 0, 5));

    return Array.from({ length: 7 }, (_, index) =>
        shortDay(addDays(monday, index)),
    );
});

// The desktop month heading sets the month bold and the year regular, like a desk calendar
const monthName = computed(() =>
    monthCursor.value.toLocaleDateString(localeTag.value, { month: 'long' }),
);

const monthLabel = computed(() =>
    monthCursor.value.toLocaleDateString(localeTag.value, {
        month: 'long',
        year: 'numeric',
    }),
);

const weeks = computed(() => {
    const first = monthCursor.value;
    const start = mondayOf(first);
    const last = new Date(first.getFullYear(), first.getMonth() + 1, 0);
    const rows = Math.ceil((((first.getDay() + 6) % 7) + last.getDate()) / 7);

    return Array.from({ length: rows }, (_, row) =>
        Array.from({ length: 7 }, (_, column) => {
            const date = addDays(start, row * 7 + column);
            const value = toIso(date);
            const outside = date.getMonth() !== first.getMonth();

            return {
                value,
                day: date.getDate(),
                outside,
                today: value === todayIso,
                // Days of the neighbour months stay empty, so an option never shows twice while paging
                entries: outside ? [] : entriesOn(value),
            };
        }),
    );
});

// Zero means not measured yet; the viewport rule alone decides until then
const compactMonth = computed(
    () =>
        small.value ||
        (width.value > 0 &&
            (width.value - 6 * MONTH_GAP) / 7 < MONTH_CELL_MIN_WIDTH),
);

function cellLabel(cell: { entries: Entry[] }): string {
    return cell.entries
        .map((entry) =>
            [
                describeOption(entry.option, locale.value),
                props.showAnswers
                    ? `${t('group.member.you')}: ${t(`poll.answer.${entry.answer ?? 'none'}`)}`
                    : '',
                t('poll.totals.yes', { n: entry.yes }),
            ]
                .filter(Boolean)
                .join(', '),
        )
        .join('; ');
}

// The border takes the own answer colour like the selected answer pill; the selected day adds an outer ring
const answerRings: Record<PollAnswer, string> = {
    yes: 'inset-ring-2 inset-ring-primary hover:inset-ring-primary',
    maybe: 'inset-ring-2 inset-ring-warning hover:inset-ring-warning',
    no: 'inset-ring-2 inset-ring-danger hover:inset-ring-danger',
};

function cellAnswer(cell: { entries: Entry[] }): PollAnswer | null {
    // Several options on one day show the first open one, so nothing unanswered hides
    const open = cell.entries.find((entry) => !entry.answer);

    return open ? null : (cell.entries[0]?.answer ?? null);
}

/**
 * Gather the notes of every option on a day for the one badge of its month cell.
 *
 * Headings name the options only when more than one of them has notes.
 */
function cellNoteGroups(cell: { entries: Entry[] }): NoteGroup[] {
    const groups = cell.entries
        .map((entry) => ({
            heading:
                entry.option.start && entry.option.end
                    ? `${entry.option.start}–${entry.option.end}`
                    : entry.option.label ||
                      describeOption(entry.option, locale.value),
            notes: markerNotesFor(
                entry.otherNotes,
                entry.note,
                props.showAnswers && isLocked(entry),
                t('group.member.you'),
            ),
        }))
        .filter((group) => group.notes.length);

    return groups.length > 1
        ? groups
        : groups.map((group) => ({ ...group, heading: null }));
}

function cellYes(cell: { entries: Entry[] }): number {
    return cell.entries.reduce((sum, entry) => sum + entry.yes, 0);
}

// The number always sits in a circle of one size, so today and the selection change no layout
const dayNumberClass =
    'grid size-6 flex-none place-items-center rounded-full text-xs leading-none font-semibold tabular-nums';
// The desktop month shows the day number larger and in full text colour, top right like a desk calendar
const monthDayClass =
    'text-fg grid size-7 flex-none place-items-center rounded-full text-[17px] leading-none font-medium tabular-nums';
const todayClass = 'bg-primary text-primary-fg font-semibold';

const legend: (PollAnswer | null)[] = ['yes', 'maybe', 'no', null];

function shiftMonth(delta: number): void {
    monthCursor.value = new Date(
        monthCursor.value.getFullYear(),
        monthCursor.value.getMonth() + delta,
        1,
    );
}

/* Week view for time-slot polls */

const visibleDayCount = computed(() => (narrow.value ? 3 : 7));

// Wide screens show calendar weeks from Monday; narrow ones show three days from the anchor
const weekStart = computed(() =>
    narrow.value ? weekAnchor.value : mondayOf(weekAnchor.value),
);

function endMinutes(option: PollGridOption): number {
    const start = toMinutes(option.start as string);
    const end = toMinutes(option.end as string);

    // An end at or before the start runs past midnight; the grid cuts it at the day's end
    return end > start ? end : 24 * 60;
}

const timed = computed(() =>
    entries.value.filter((entry) => entry.option.start && entry.option.end),
);

// Without slots in the shown week the axis covers 07:00–23:00 and grows when an option lies outside
const hourStart = computed(() =>
    Math.min(
        HOUR_START,
        ...timed.value.map((entry) =>
            Math.floor(toMinutes(entry.option.start as string) / 60),
        ),
    ),
);
const hourEnd = computed(() =>
    Math.max(
        HOUR_END,
        ...timed.value.map((entry) => Math.ceil(endMinutes(entry.option) / 60)),
    ),
);

// A week with slots shows a few hours at least, so one short slot still reads as a time grid
const MIN_VISIBLE_HOURS = 5;

type PlacedEntry = Entry & { lane: number; lanes: number };

// Overlapping slots share the day width side by side, like a calendar app
function placeDay(day: string): PlacedEntry[] {
    const minimum = (BLOCK_MIN_HEIGHT / HOUR_HEIGHT) * 60;
    const placed: PlacedEntry[] = [];
    let cluster: PlacedEntry[] = [];
    let laneEnds: number[] = [];
    let clusterEnd = -1;

    const closeCluster = () => {
        cluster.forEach((entry) => {
            entry.lanes = laneEnds.length;
        });
        cluster = [];
        laneEnds = [];
    };

    timed.value
        .filter((entry) => entry.option.date === day)
        .forEach((entry) => {
            const start = toMinutes(entry.option.start as string);
            const end = Math.max(endMinutes(entry.option), start + minimum);

            if (start >= clusterEnd) {
                closeCluster();
            }

            let lane = laneEnds.findIndex((laneEnd) => laneEnd <= start);

            if (lane === -1) {
                lane = laneEnds.length;
                laneEnds.push(end);
            } else {
                laneEnds[lane] = end;
            }

            const item = { ...entry, lane, lanes: 1 };
            cluster.push(item);
            placed.push(item);
            clusterEnd = Math.max(clusterEnd, end);
        });

    closeCluster();

    return placed;
}

const visibleDays = computed(() =>
    Array.from({ length: visibleDayCount.value }, (_, index) => {
        const date = addDays(weekStart.value, index);
        const value = toIso(date);

        return {
            value,
            weekday: shortDay(date),
            day: date.getDate(),
            today: value === todayIso,
            entries: placeDay(value),
        };
    }),
);

/**
 * Limit the hour axis to the shown week's slots, one hour before the earliest to one hour after the latest.
 *
 * The poll-wide range would put evening slots far below empty morning hours; a week without slots keeps it.
 */
const weekHours = computed(() => {
    const slots = visibleDays.value.flatMap((day) => day.entries);

    if (!slots.length) {
        return { start: hourStart.value, end: hourEnd.value };
    }

    const first = Math.min(
        ...slots.map((entry) => toMinutes(entry.option.start as string)),
    );
    const last = Math.max(...slots.map((entry) => endMinutes(entry.option)));
    const start = Math.max(0, Math.floor(first / 60) - 1);
    const end = Math.min(
        24,
        Math.max(Math.ceil(last / 60) + 1, start + MIN_VISIBLE_HOURS),
    );

    return {
        start: Math.max(0, Math.min(start, end - MIN_VISIBLE_HOURS)),
        end,
    };
});

const hours = computed(() =>
    Array.from(
        { length: weekHours.value.end - weekHours.value.start },
        (_, index) => weekHours.value.start + index,
    ),
);
const gridHeight = computed(
    () => (weekHours.value.end - weekHours.value.start) * HOUR_HEIGHT,
);

// The week title like the month title: the range bold, the year of its last day regular
const weekRange = computed(() => {
    const days = visibleDays.value;

    return new Intl.DateTimeFormat(localeTag.value, {
        day: 'numeric',
        month: 'long',
    }).formatRange(
        fromIso(days[0].value),
        fromIso(days[days.length - 1].value),
    );
});
const weekYear = computed(() =>
    fromIso(
        visibleDays.value[visibleDays.value.length - 1].value,
    ).getFullYear(),
);

// Month columns name the weekdays; week columns add the date below the name
const headerDays = computed(() =>
    props.mode === 'day'
        ? weekdayLabels.value.map((label) => ({ key: label, label }))
        : visibleDays.value.map((day) => ({
              key: day.value,
              label: day.weekday,
              day: day.day,
              today: day.today,
          })),
);

const weekLabel = computed(() => {
    const days = visibleDays.value;
    const from = fromIso(days[0].value).toLocaleDateString(localeTag.value, {
        day: 'numeric',
        month: 'short',
    });
    const to = fromIso(days[days.length - 1].value).toLocaleDateString(
        localeTag.value,
        { day: 'numeric', month: 'short', year: 'numeric' },
    );

    return `${from} – ${to}`;
});

function isTight(entry: PlacedEntry): boolean {
    if (!props.showAnswers || width.value === 0) {
        return false;
    }

    const column = (width.value - 2 - HOUR_AXIS_WIDTH) / visibleDayCount.value;

    return column / entry.lanes - BLOCK_INSET * 2 < BLOCK_MIN_WIDTH;
}

const anyTight = computed(() =>
    visibleDays.value.some((day) => day.entries.some(isTight)),
);

/* Day panel for compact cells and blocks */

const usesPanel = computed(() =>
    props.mode === 'day' ? compactMonth.value : anyTight.value,
);

const visibleEntries = computed<Entry[]>(() =>
    props.mode === 'day'
        ? weeks.value.flat().flatMap((cell) => cell.entries)
        : visibleDays.value.flatMap((day) => day.entries),
);

const pickedDay = ref<string | null>(null);

// A pick outside the visible month or week falls back to the first open option there, then today
const selectedDay = computed(() => {
    const visible = visibleEntries.value;

    if (
        pickedDay.value &&
        visible.some((entry) => entry.option.date === pickedDay.value)
    ) {
        return pickedDay.value;
    }

    const open = visible.find((entry) => !entry.answer) ?? visible[0];

    return open?.option.date ?? toIso(new Date());
});

const selectedEntries = computed(() =>
    entries.value.filter((entry) => entry.option.date === selectedDay.value),
);

const panelId = computed(() => `${props.idPrefix}-calendar-day-panel`);

function selectDay(day: string): void {
    pickedDay.value = day;
}

// The fallback day moves on once its options are answered, so answering pins the day and keeps the focus
function answerInPanel(optionId: PollKey, value: PollAnswer): void {
    selectDay(selectedDay.value);
    emit('answer', optionId, value);
}

function needsNoteInPanel(optionId: PollKey): void {
    selectDay(selectedDay.value);
    emit('needsNote', optionId);
}

function shiftWeek(delta: number): void {
    weekAnchor.value = addDays(weekStart.value, delta * visibleDayCount.value);
}

// Jumps to the period with the earliest option; month and week reuse their own cursors
function goToFirstOption(): void {
    if (!firstOptionDate.value) {
        return;
    }

    const first = fromIso(firstOptionDate.value);

    monthCursor.value = new Date(first.getFullYear(), first.getMonth(), 1);
    weekAnchor.value = first;
}

const firstShown = computed(() => {
    const first = firstOptionDate.value;

    if (!first) {
        return true;
    }

    if (props.mode === 'day') {
        return first.slice(0, 7) === toIso(monthCursor.value).slice(0, 7);
    }

    return visibleDays.value.some((day) => day.value === first);
});

function blockStyle(entry: PlacedEntry): Record<string, string> {
    const start = entry.option.start as string;

    return {
        ...slotStyle(
            start,
            toTime(endMinutes(entry.option)),
            weekHours.value.start,
            BLOCK_MIN_HEIGHT,
        ),
        left: `calc(${(entry.lane / entry.lanes) * 100}% + ${BLOCK_INSET}px)`,
        width: `calc(${100 / entry.lanes}% - ${BLOCK_INSET * 2}px)`,
    };
}

function name(entry: Entry): string {
    return `${props.idPrefix}-calendar-answer-${entry.key}`;
}
</script>

<template>
    <CalendarShell
        :label="mode === 'day' ? monthLabel : weekLabel"
        :title="mode === 'day' ? monthName : weekRange"
        :year="mode === 'day' ? monthCursor.getFullYear() : weekYear"
        :days="headerDays"
        :axis="mode !== 'day'"
        :centered="mode === 'day' && compactMonth"
        :first-shown="firstShown"
        @prev="mode === 'day' ? shiftMonth(-1) : shiftWeek(-1)"
        @first="goToFirstOption"
        @next="mode === 'day' ? shiftMonth(1) : shiftWeek(1)"
    >
        <!-- Measured, because the card around the calendar can be narrower than the viewport suggests -->
        <div ref="root" class="flex w-full min-w-0 flex-col gap-2">
            <div
                v-if="mode === 'day'"
                role="group"
                :aria-label="monthLabel"
                class="flex flex-col gap-1"
            >
                <template v-if="compactMonth">
                    <div
                        v-for="(week, row) in weeks"
                        :key="row"
                        class="grid grid-cols-7 gap-1"
                    >
                        <template v-for="cell in week" :key="cell.value">
                            <button
                                v-if="cell.entries.length"
                                type="button"
                                :aria-label="cellLabel(cell)"
                                :aria-pressed="selectedDay === cell.value"
                                :aria-controls="panelId"
                                :class="
                                    cn(
                                        'group bg-depth-2 text-fg hover:inset-ring-fg-soft focus-visible:outline-focus-ring inset-ring-calendar-line flex min-h-14 min-w-0 cursor-pointer flex-col items-center justify-center gap-0.5 rounded-xl p-0.5 text-xs inset-ring focus-visible:outline-2 focus-visible:outline-offset-2',
                                        cell.entries.some(
                                            (entry) => entry.option.fixed,
                                        ) &&
                                            'bg-primary-soft inset-ring-primary hover:inset-ring-primary inset-ring-2',
                                        showAnswers &&
                                            cellAnswer(cell) &&
                                            answerRings[cellAnswer(cell)!],
                                        selectedDay === cell.value &&
                                            'ring-fg ring-2 ring-offset-1 ring-offset-(--box-bg)',
                                    )
                                "
                                @click="selectDay(cell.value)"
                            >
                                <span
                                    aria-hidden="true"
                                    :class="
                                        cn(
                                            dayNumberClass,
                                            cell.today && todayClass,
                                            selectedDay === cell.value &&
                                                'bg-fg text-fg-inverted',
                                        )
                                    "
                                    >{{ cell.day }}</span
                                >
                                <span
                                    aria-hidden="true"
                                    class="text-fg-muted inline-flex items-center gap-1 text-[11px] font-semibold tabular-nums"
                                >
                                    <AnswerDot
                                        v-if="showAnswers"
                                        :answer="cellAnswer(cell)"
                                    />
                                    {{ cellYes(cell) }}
                                </span>
                            </button>
                            <span
                                v-else
                                aria-hidden="true"
                                class="flex min-h-14 flex-col items-center justify-center gap-0.5 p-0.5 text-xs"
                            >
                                <span
                                    :class="
                                        cn(
                                            dayNumberClass,
                                            'text-fg-muted font-medium',
                                            cell.outside && 'text-fg-soft/50',
                                            cell.today && todayClass,
                                        )
                                    "
                                    >{{ cell.day }}</span
                                >
                                <!-- Keeps the number on the same line as in the days with options -->
                                <span class="invisible text-[11px]">0</span>
                            </span>
                        </template>
                    </div>
                </template>
                <!-- One sheet with hairlines: the gaps show the border color behind the cells -->
                <div v-else class="bg-calendar-line flex flex-col gap-px">
                    <div
                        v-for="(week, row) in weeks"
                        :key="row"
                        class="grid grid-cols-7 gap-px"
                    >
                        <div
                            v-for="cell in week"
                            :key="cell.value"
                            :class="
                                cn(
                                    'text-fg flex min-h-16 min-w-0 flex-col gap-1 bg-(--box-bg) p-1.5 sm:min-h-24',
                                    cell.outside && 'bg-depth-2',
                                    cell.entries.some(
                                        (entry) => entry.option.fixed,
                                    ) &&
                                        'bg-primary-soft inset-ring-primary inset-ring-2',
                                )
                            "
                        >
                            <span
                                v-if="!cell.entries.length"
                                aria-hidden="true"
                                :class="
                                    cn(
                                        monthDayClass,
                                        'self-end',
                                        cell.outside && 'text-fg-soft/50',
                                        cell.today && todayClass,
                                    )
                                "
                                >{{ cell.day }}</span
                            >
                            <CalendarOption
                                v-for="(entry, index) in cell.entries"
                                :key="entry.key"
                                variant="day"
                                :day="index === 0 ? cell.day : null"
                                :today="cell.today"
                                :option="entry.option"
                                :answer="entry.answer"
                                :yes="entry.yes"
                                :show-answer="showAnswers"
                                :editable="showAnswers && !isLocked(entry)"
                                :closed="isLocked(entry)"
                                :busy="busy"
                                :name="name(entry)"
                                :note="entry.note"
                                :other-notes="entry.otherNotes"
                                :note-groups="
                                    index === 0 ? cellNoteGroups(cell) : []
                                "
                                @answer="answer(entry, $event)"
                                @edit-note="emit('editNote', entry.option.id)"
                                @needs-note="emit('needsNote', entry.option.id)"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else
                role="group"
                :aria-label="weekLabel"
                class="flex flex-col"
                :style="{ '--days': visibleDays.length }"
            >
                <!-- Scrolls on its own so the day header stays visible; the top padding keeps the first hour label clear of the header border -->
                <div
                    class="max-h-[70vh] [scrollbar-gutter:stable] overflow-y-auto pt-2"
                >
                    <div
                        class="relative grid grid-cols-[52px_repeat(var(--days),minmax(0,1fr))]"
                        :style="{ height: `${gridHeight}px` }"
                    >
                        <div
                            class="border-calendar-line flex flex-col border-r"
                            aria-hidden="true"
                        >
                            <span
                                v-for="hour in hours"
                                :key="hour"
                                class="text-fg-soft -translate-y-[7px] pt-0.5 pr-1.5 text-right text-[11px] tabular-nums"
                                :style="{ height: `${HOUR_HEIGHT}px` }"
                            >
                                {{ hourLabel(hour) }}
                            </span>
                        </div>
                        <div
                            v-for="day in visibleDays"
                            :key="day.value"
                            class="border-calendar-line bg-surface-sunken relative border-r bg-[linear-gradient(to_bottom,var(--border)_0_1px,transparent_1px_100%)] bg-repeat-y last:border-r-0"
                            :style="{ backgroundSize: `100% ${HOUR_HEIGHT}px` }"
                        >
                            <CalendarOption
                                v-for="entry in day.entries"
                                :key="entry.key"
                                :option="entry.option"
                                :answer="entry.answer"
                                :yes="entry.yes"
                                :show-answer="showAnswers"
                                :editable="showAnswers && !isLocked(entry)"
                                :closed="isLocked(entry)"
                                :busy="busy"
                                :name="name(entry)"
                                :compact="isTight(entry)"
                                :selected="
                                    isTight(entry) && selectedDay === day.value
                                "
                                class="absolute z-1 shadow-sm focus-within:z-2 hover:z-2"
                                :style="blockStyle(entry)"
                                :note="entry.note"
                                :other-notes="entry.otherNotes"
                                @answer="answer(entry, $event)"
                                @select="selectDay(day.value)"
                                @edit-note="emit('editNote', entry.option.id)"
                                @needs-note="emit('needsNote', entry.option.id)"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <template #footer>
            <ul
                v-if="mode === 'day' && compactMonth && showAnswers"
                class="text-fg-muted flex flex-wrap gap-x-3 gap-y-1 text-xs"
            >
                <li
                    v-for="item in legend"
                    :key="item ?? 'none'"
                    class="inline-flex items-center gap-1"
                >
                    <AnswerDot :answer="item" />
                    {{ t(`poll.answer.${item ?? 'none'}`) }}
                </li>
            </ul>
            <CalendarDayPanel
                v-if="usesPanel && selectedEntries.length"
                :id="panelId"
                :day="selectedDay"
                :entries="selectedEntries"
                :show-answers="showAnswers"
                :closed="closed"
                :busy="busy"
                :id-prefix="idPrefix"
                @answer="answerInPanel"
                @needs-note="needsNoteInPanel"
            >
                <template #note="{ option }">
                    <!-- Always open; without an answer the dialog explains that a note needs one (F-06) -->
                    <NoteButton
                        v-if="showAnswers && !closed && !option.fixed"
                        :note="noteOf(option.id)"
                        :option-label="describeOption(option, locale)"
                        @open="emit('editNote', option.id)"
                    />
                </template>
                <template #notes="{ option }">
                    <ul
                        v-if="panelNotes(option.id).length"
                        class="text-fg-muted flex flex-col gap-0.5 text-sm"
                        data-feature="F-06"
                    >
                        <li
                            v-for="(entry, index) in panelNotes(option.id)"
                            :key="index"
                            class="break-words"
                        >
                            {{
                                t('poll.note.marker', {
                                    name: entry.name,
                                    note: entry.note,
                                })
                            }}
                        </li>
                    </ul>
                </template>
            </CalendarDayPanel>
        </template>
    </CalendarShell>
</template>
