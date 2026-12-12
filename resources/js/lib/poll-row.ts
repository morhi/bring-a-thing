import { Grid3x3, Vote } from '@lucide/vue';
import type { Component } from 'vue';
import { tc } from '@/lib/i18n';

/**
 * The one icon of each poll type, in rows, tiles and search (F-06, F-07, F-25).
 */
export function pollTypeIcon(type: App.Enums.PollType): Component {
    return type === 'attendance' ? Grid3x3 : Vote;
}

/**
 * Name the own progress with its unit: time slots are options, whole days are dates.
 */
export function ownProgressLabel(
    answered: number,
    total: number,
    usesTimeSlots: boolean,
): string {
    return tc(
        usesTimeSlots ? 'polls.row.ownOptions' : 'polls.row.ownDates',
        total,
        { answered, total },
    );
}
