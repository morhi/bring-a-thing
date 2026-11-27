import { router } from '@inertiajs/vue3';

type HoldReason = 'drag' | 'role';

/**
 * Reloads the page prop for live updates, but waits while the person is in the middle of something.
 */
export function useHeldReload(): {
    reload: () => void;
    hold: (reason: HoldReason, active: boolean) => void;
} {
    const holds = new Set<HoldReason>();
    let isWaiting = false;

    function reload(): void {
        if (holds.size > 0) {
            isWaiting = true;

            return;
        }

        isWaiting = false;
        router.reload({ only: ['page'] });
    }

    function hold(reason: HoldReason, active: boolean): void {
        if (active) {
            holds.add(reason);

            return;
        }

        holds.delete(reason);

        if (isWaiting) {
            reload();
        }
    }

    return { reload, hold };
}
