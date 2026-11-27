<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import FormField from '@/components/app/form-field.vue';
import type { MaybeNoteRequest } from '@/components/app/poll/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/use-i18n';

/**
 * Ask for the note that a maybe answer needs, before anything is saved (F-06).
 *
 * Closing it saves nothing, so the previous answer stays.
 */
const props = defineProps<{
    // Kept after closing, so the content stays during the closing animation
    request: MaybeNoteRequest | null;
    maxLength: number;
}>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

const id = useId();
const note = ref('');
const error = ref<string | null>(null);

// The dialog has no trigger of its own, so it remembers where the keyboard was
let returnFocusTo: HTMLElement | null = null;

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    returnFocusTo = document.activeElement as HTMLElement | null;
    note.value = '';
    error.value = null;
});

function restoreFocus(event: Event): void {
    event.preventDefault();

    if (returnFocusTo?.isConnected) {
        returnFocusTo.focus();
    }
}

function save(): void {
    const text = note.value.trim();

    if (!text) {
        error.value = t('poll.maybeNote.empty');

        return;
    }

    open.value = false;
    props.request?.submit(text);
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="box-float max-h-[calc(100dvh-2rem)] overflow-y-auto p-6 sm:max-w-md"
            @close-auto-focus="restoreFocus"
        >
            <DialogHeader>
                <DialogTitle class="font-display text-xl">{{
                    request?.title
                }}</DialogTitle>
                <DialogDescription>{{ request?.text }}</DialogDescription>
            </DialogHeader>
            <form
                :id="`${id}-form`"
                class="flex flex-col gap-(--space-stack)"
                novalidate
                data-feature="F-06"
                @submit.prevent="save"
            >
                <FormField
                    :label="t('poll.note.label')"
                    :control="id"
                    :hint="`${note.length} / ${maxLength}`"
                    :error="error"
                    required
                >
                    <template #default="{ describedBy, invalid }">
                        <Input
                            :id="id"
                            v-model="note"
                            :maxlength="maxLength"
                            autocomplete="off"
                            required
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                            class="bg-control border-control-border hover:border-fg-soft focus-visible:border-primary-ring h-(--control-height) rounded-(--control-radius) px-3.5 text-base md:text-[15px]"
                            @update:model-value="error = null"
                        />
                    </template>
                </FormField>
            </form>
            <DialogFooter class="-mx-6 -mb-6 flex-wrap gap-2 px-6">
                <Button type="button" variant="outline" @click="open = false">{{
                    t('dialog.cancel')
                }}</Button>
                <Button type="submit" :form="`${id}-form`">
                    {{ t('poll.maybeNote.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
