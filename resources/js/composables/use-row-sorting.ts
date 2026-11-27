import Sortable from 'sortablejs';
import { onBeforeUnmount, watch } from 'vue';
import type { Ref } from 'vue';

type RowSortingHandlers = {
    // Positions count only the draggable rows
    move: (from: number, to: number) => void;
    dragging: (active: boolean) => void;
};

/**
 * Lets the rows of a list be dragged by their handle while Vue keeps rendering them.
 *
 * Rows opt in with data-sortable-row and carry their handle as data-row-handle.
 */
export function useRowSorting(
    list: Readonly<Ref<HTMLElement | null>>,
    enabled: () => boolean,
    handlers: RowSortingHandlers,
): void {
    let sortable: Sortable | null = null;
    let nextSibling: ChildNode | null = null;
    let isDragging = false;

    function setDragging(active: boolean): void {
        if (isDragging === active) {
            return;
        }

        isDragging = active;
        handlers.dragging(active);
    }

    // The touch ghost shows only the row's first cell, which must keep its width and its place in a sideways scrolled list
    function prepareGhost(row: HTMLElement): void {
        const cell = row.firstElementChild as HTMLElement;
        const { left, width } = cell.getBoundingClientRect();

        cell.style.width = `${width}px`;
        row.style.setProperty(
            '--ghost-offset',
            `${left - row.getBoundingClientRect().left}px`,
        );
    }

    function resetRow(row: HTMLElement): void {
        (row.firstElementChild as HTMLElement).style.removeProperty('width');
        row.style.removeProperty('--ghost-offset');
    }

    function destroy(): void {
        sortable?.destroy();
        sortable = null;
        setDragging(false);
    }

    watch(
        [list, enabled],
        ([element, isEnabled]) => {
            destroy();

            if (!element || !isEnabled) {
                return;
            }

            sortable = Sortable.create(element, {
                draggable: '[data-sortable-row]',
                handle: '[data-row-handle]',
                animation: 150,
                // A backdrop filter around the list would otherwise become the origin of the fixed ghost and shift it
                fallbackOnBody: true,
                onChoose: (event) => {
                    nextSibling = event.item.nextSibling;
                    prepareGhost(event.item);
                },
                onUnchoose: (event) => resetRow(event.item),
                onStart: () => setDragging(true),
                // A pinned row keeps its place, so nothing drops in front of it
                onMove: (event) => event.related.matches('[data-sortable-row]'),
                onEnd: (event) => {
                    // Vue patches against its own DOM order, so the move is undone and rendered from state
                    event.from.insertBefore(event.item, nextSibling);

                    const from = event.oldDraggableIndex;
                    const to = event.newDraggableIndex;

                    if (from !== undefined && to !== undefined && from !== to) {
                        handlers.move(from, to);
                    }

                    setDragging(false);
                },
            });
        },
        { flush: 'post' },
    );

    onBeforeUnmount(destroy);
}
