<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from '@/composables/use-i18n';

const props = defineProps<{
    role: string | null;
    editable: boolean;
    personName: string;
    maxLength: number;
    // The pixel size of the name above, so the role always matches it; tables use 14px
    fontSize?: number;
}>();

const emit = defineEmits<{
    // An empty role removes it; the caller calls done once the request is over, saved or not
    save: [role: string, done: () => void];
    // True while someone types here, so the page can hold back live reloads
    editing: [active: boolean];
}>();

const { t } = useI18n();

const size = computed(() => props.fontSize ?? 14);

// Below md the field renders at 16px, or iOS zooms into it, and shrinks back to the name size from the left edge
const sizeStyle = computed(() => ({
    '--role-size': `${size.value}px`,
    '--role-scale': String(size.value / 16),
}));

const draft = ref(props.role ?? '');
// A value on its way to the server counts as the stored one, so leaving the field again sends nothing
let sent: string | null = null;
let isEditing = false;

const stored = (): string => sent ?? props.role ?? '';

// A reload only replaces an untouched draft, never typed text
watch(
    () => props.role,
    (role, previous) => {
        if (draft.value === (previous ?? '')) {
            draft.value = role ?? '';
        }
    },
);

function setEditing(active: boolean): void {
    if (isEditing === active) {
        return;
    }

    isEditing = active;
    emit('editing', active);
}

function save(value: string): void {
    sent = value;
    emit('save', value, async () => {
        // The reloaded prop only arrives with the next render
        await nextTick();

        if (sent !== value) {
            return;
        }

        sent = null;

        // After a failure the line falls back to what the server still has
        if (draft.value === value) {
            draft.value = props.role ?? '';
        }
    });
}

function commit(event: FocusEvent): void {
    // The grid gives the focus back right after moving the row, so typing goes on
    if ('rowMoving' in (event.target as HTMLInputElement).dataset) {
        return;
    }

    const value = draft.value.trim();
    const isChanged = value !== stored();

    draft.value = value;

    if (isChanged) {
        save(value);
    }

    // Released after saving, so a held reload starts behind the save
    setEditing(false);
}

function leave(event: KeyboardEvent): void {
    // Enter and Esc first belong to an open input method composition
    if (event.isComposing) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        draft.value = stored();
    }

    (event.target as HTMLInputElement).blur();
}

onBeforeUnmount(() => setEditing(false));
</script>

<template>
    <!-- One fixed height in every state, so rows never move; without a role or a field it takes no room and the name centres -->
    <span
        v-if="editable || role"
        class="text-fg-muted relative block h-5 min-w-0 text-(length:--role-size) leading-5 font-normal"
        :style="sizeStyle"
        data-feature="F-35"
    >
        <template v-if="editable">
            <!-- Sized by the stored role, so typing never changes a column width -->
            <span class="invisible block truncate" aria-hidden="true">{{
                role || t('role.add')
            }}</span>
            <!-- Below md every box value is divided by the scale, so the scaled field covers exactly the box it has above md -->
            <input
                v-model="draft"
                type="text"
                data-role-field
                class="placeholder:text-fg-soft hover:bg-surface-muted focus:bg-control focus:text-fg focus-visible:outline-focus-ring absolute top-0 -left-1 h-5 w-[calc(100%+0.5rem)] min-w-0 cursor-text rounded-sm bg-transparent px-1 text-(length:--role-size) leading-5 text-ellipsis placeholder:opacity-70 focus-visible:outline-2 focus-visible:outline-offset-[-2px] max-md:h-[calc(1.25rem/var(--role-scale))] max-md:w-[calc((100%+0.5rem)/var(--role-scale))] max-md:origin-top-left max-md:scale-(--role-scale) max-md:rounded-[calc(0.25rem/var(--role-scale))] max-md:px-[calc(0.25rem/var(--role-scale))] max-md:text-base max-md:leading-[calc(1.25rem/var(--role-scale))] max-md:focus-visible:outline-[length:calc(2px/var(--role-scale))] max-md:focus-visible:outline-offset-[calc(-2px/var(--role-scale))]"
                :maxlength="maxLength"
                :placeholder="t('role.add')"
                :aria-label="t('role.label', { name: personName })"
                :title="role ?? undefined"
                autocomplete="off"
                enterkeyhint="done"
                @focus="setEditing(true)"
                @blur="commit"
                @dragstart.prevent
                @drop.prevent
                @keydown.enter.prevent="leave"
                @keydown.esc="leave"
            />
        </template>
        <span v-else class="block truncate" :title="role ?? undefined">{{
            role
        }}</span>
    </span>
</template>
