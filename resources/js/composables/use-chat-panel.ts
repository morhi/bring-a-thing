import { ref } from 'vue';
import type { Ref } from 'vue';

// Module scope, so the open state outlives a page remount after answering or saving
const openStates = new Map<string, Ref<boolean>>();

/**
 * Share the open state of one chat panel per thread (F-20).
 *
 * The key names the thread, for example `event.12`, so another event
 * starts with a closed panel.
 */
export function useChatPanel(key: string): Ref<boolean> {
    const existing = openStates.get(key);

    if (existing) {
        return existing;
    }

    const open = ref(false);
    openStates.set(key, open);

    return open;
}
