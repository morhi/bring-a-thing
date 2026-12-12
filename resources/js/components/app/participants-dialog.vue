<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy as removeParticipant,
    updateFor as updateParticipation,
} from '@/actions/App/Http/Controllers/EventParticipationController';
import UserAvatar from '@/components/app/user-avatar.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { useI18n } from '@/composables/use-i18n';
import { participationStatusLabel } from '@/lib/participation';

/**
 * Set the status of other participants and remove them (F-11).
 */
const props = defineProps<{
    eventSlug: string;
    // Everyone but the viewer, who answers on the event page itself
    people: App.Data.ParticipationData[];
    canSetStatus: boolean;
    canRemove: boolean;
}>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useI18n();

function personName(person: App.Data.ParticipationData): string {
    return person.name || t('common.noName');
}

function showError(errors: Record<string, string>): void {
    toast.error(Object.values(errors)[0] ?? t('event.notFound'));
}

function setStatus(person: App.Data.ParticipationData, status: unknown): void {
    if (
        status !== 'accepted' &&
        status !== 'pending' &&
        status !== 'declined'
    ) {
        return;
    }

    router.put(
        updateParticipation([props.eventSlug, person.user_id]).url,
        { status },
        { preserveScroll: true, preserveState: true, onError: showError },
    );
}

const removeTarget = ref<App.Data.ParticipationData | null>(null);
const removeOpen = ref(false);

function askRemove(person: App.Data.ParticipationData): void {
    removeTarget.value = person;
    removeOpen.value = true;
}

function confirmRemove(): void {
    if (!removeTarget.value) {
        return;
    }

    router.delete(
        removeParticipant([props.eventSlug, removeTarget.value.user_id]).url,
        { preserveScroll: true, preserveState: true, onError: showError },
    );
    removeOpen.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="box-float max-h-[calc(100dvh-2rem)] overflow-y-auto p-6 sm:max-w-lg"
            data-feature="F-11"
        >
            <DialogHeader>
                <DialogTitle class="font-display text-xl">{{
                    t('event.manageTitle')
                }}</DialogTitle>
                <DialogDescription>{{
                    t('common.savesImmediately')
                }}</DialogDescription>
            </DialogHeader>
            <ul v-if="people.length" class="flex flex-col gap-2">
                <li
                    v-for="person in people"
                    :key="person.user_id"
                    class="flex min-h-9 min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1.5 sm:flex-nowrap"
                >
                    <UserAvatar
                        :name="person.name"
                        size="sm"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1 text-[15px] break-words">{{
                        personName(person)
                    }}</span>
                    <!-- Takes its own line on narrow screens, so the name keeps the width -->
                    <div
                        v-if="canSetStatus"
                        class="max-sm:order-last max-sm:basis-full max-sm:pl-8.5"
                    >
                        <NativeSelect
                            size="sm"
                            class="w-full sm:w-[140px]"
                            :model-value="person.status ?? ''"
                            :aria-label="
                                t('event.setStatus', {
                                    name: personName(person),
                                })
                            "
                            @update:model-value="setStatus(person, $event)"
                        >
                            <NativeSelectOption
                                v-if="person.status === null"
                                value=""
                                disabled
                                >{{ t('event.noStatus') }}</NativeSelectOption
                            >
                            <NativeSelectOption
                                v-for="(
                                    label, status
                                ) in participationStatusLabel"
                                :key="status"
                                :value="status"
                                >{{ t(label) }}</NativeSelectOption
                            >
                        </NativeSelect>
                    </div>
                    <!-- Keeps the selects in one column when there is nothing to remove -->
                    <span v-if="canRemove" class="flex w-8 flex-none">
                        <Button
                            v-if="person.status !== null"
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="
                                t('event.remove', { name: personName(person) })
                            "
                            @click="askRemove(person)"
                        >
                            <X aria-hidden="true" />
                        </Button>
                    </span>
                </li>
            </ul>
            <p v-else class="text-fg-soft text-sm">{{ t('event.none') }}</p>
            <DialogFooter class="-mx-6 -mb-6 px-6">
                <Button type="button" variant="outline" @click="open = false">{{
                    t('event.manageDone')
                }}</Button>
            </DialogFooter>

            <AlertDialog v-model:open="removeOpen">
                <AlertDialogContent v-if="removeTarget">
                    <AlertDialogHeader>
                        <AlertDialogTitle>{{
                            t('event.removeTitle', {
                                name: personName(removeTarget),
                            })
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('event.removeText')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            @click="confirmRemove"
                            >{{ t('event.removeConfirm') }}</AlertDialogAction
                        >
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </DialogContent>
    </Dialog>
</template>
