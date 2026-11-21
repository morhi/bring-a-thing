import type { ComputedRef, InjectionKey } from 'vue';
import type { PollOptionNote } from '@/components/app/poll/types';

// Shared by the note marker and its badge, so the badge can sit anywhere inside the marked element
export type NoteTooltipContext = {
    // False without notes, so a badge inside an unmarked element stays hidden
    visible: ComputedRef<boolean>;
    label: ComputedRef<string>;
    toggle: () => void;
    track: (event: PointerEvent) => void;
};

export const noteTooltipKey: InjectionKey<NoteTooltipContext> =
    Symbol('noteTooltip');

// Notes of one option; the heading names the slot when one bubble gathers several options of a day
export type NoteGroup = { heading: string | null; notes: PollOptionNote[] };

/**
 * List the notes a marker shows for one option, with the own note first where it cannot be edited.
 *
 * A closed poll has no note button, so the own note stays readable only through the marker.
 */
export function markerNotesFor(
    otherNotes: PollOptionNote[],
    ownNote: string | null,
    showOwn: boolean,
    ownName: string,
): PollOptionNote[] {
    if (!showOwn || !ownNote) {
        return otherNotes;
    }

    return [{ name: ownName, note: ownNote }, ...otherNotes];
}
