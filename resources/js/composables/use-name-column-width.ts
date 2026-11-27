import { useElementSize } from '@vueuse/core';
import { computed, ref } from 'vue';
import type { Ref } from 'vue';

const STORAGE_KEY = 'bat.pollNameWidth';

// Layout bounds in pixels: the minimum keeps a name readable beside avatar and handle
const MIN_WIDTH = 128;
const MAX_WIDTH = 480;
// Room that stays free for two date columns on a narrow screen
const DATES_WIDTH = 168;
const KEY_STEP = 8;

function readStored(): number | null {
    try {
        const value = Number(window.localStorage.getItem(STORAGE_KEY));

        return Number.isFinite(value) && value > 0 ? value : null;
    } catch {
        return null;
    }
}

function writeStored(value: number): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, String(value));
    } catch {
        // Without storage the width just lasts until the next reload
    }
}

// Shared by all tables, so grids on one page change together
const saved = ref<number | null>(readStored());

/**
 * Resize the name column of the poll tables and remember one width per browser.
 *
 * A narrow screen only limits the shown width; the saved one changes when the person resizes.
 */
export function useNameColumnWidth(
    // The element whose width the table may fill; the table's own box shrinks to fit and cannot serve
    container: Readonly<Ref<HTMLElement | null>>,
    // The rendered column width, which is the start value while nothing is saved
    measured: Readonly<Ref<number>>,
) {
    const { width: containerWidth } = useElementSize(container);

    const max = computed(() => {
        if (!containerWidth.value) {
            return MAX_WIDTH;
        }

        const room = Math.floor(containerWidth.value) - DATES_WIDTH;

        return Math.max(MIN_WIDTH, Math.min(MAX_WIDTH, room));
    });

    const clamp = (value: number): number =>
        Math.round(Math.min(max.value, Math.max(MIN_WIDTH, value)));

    // Null keeps the automatic width of the table
    const width = computed(() =>
        saved.value === null ? null : clamp(saved.value),
    );

    const current = (): number => width.value ?? Math.round(measured.value);

    let drag: {
        pointerId: number;
        x: number;
        width: number;
        changed: boolean;
    } | null = null;

    function startResize(event: PointerEvent): void {
        if (drag || event.button !== 0) {
            return;
        }

        // Keeps the drag from selecting text
        event.preventDefault();
        (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
        drag = {
            pointerId: event.pointerId,
            x: event.clientX,
            width: current(),
            changed: false,
        };
    }

    function resize(event: PointerEvent): void {
        if (drag?.pointerId !== event.pointerId) {
            return;
        }

        const delta = event.clientX - drag.x;
        const next = clamp(drag.width + delta);

        // A tap, or a pull beyond a limit, must not replace a wider saved value or jump against the pull
        if (!drag.changed && (next - drag.width) * delta <= 0) {
            return;
        }

        drag.changed = true;
        saved.value = next;
    }

    function endResize(event: PointerEvent): void {
        if (drag?.pointerId !== event.pointerId) {
            return;
        }

        if (drag.changed && saved.value !== null) {
            writeStored(saved.value);
        }

        drag = null;
    }

    function resizeByKey(direction: -1 | 1): void {
        const start = current();
        const next = clamp(start + direction * KEY_STEP);

        // An automatic width below the minimum must not grow on the narrowing key
        if ((next - start) * direction <= 0) {
            return;
        }

        saved.value = next;
        writeStored(next);
    }

    return {
        width,
        min: MIN_WIDTH,
        max,
        startResize,
        resize,
        endResize,
        resizeByKey,
    };
}
