<script setup lang="ts">
import { ref } from 'vue';
import ParticipantsDialog from '@/components/app/participants-dialog.vue';
import { Button } from '@/components/ui/button';

const people: App.Data.ParticipationData[] = [
    { user_id: -1, name: 'Anna Keller', status: 'accepted', role: 'Drums' },
    { user_id: -2, name: 'Ben Carter', status: 'pending', role: null },
    { user_id: -3, name: 'Chiara Rossi', status: 'declined', role: null },
    { user_id: -4, name: null, status: null, role: null },
];

const variants = [
    { label: 'Organizer', people, canSetStatus: true, canRemove: true },
    { label: 'Remove only', people, canSetStatus: false, canRemove: true },
    { label: 'Nobody yet', people: [], canSetStatus: true, canRemove: true },
];

const open = ref(false);
const active = ref(variants[0]);

function show(variant: (typeof variants)[number]): void {
    active.value = variant;
    open.value = true;
}
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="participants-dialog" class="text-xl">ParticipantsDialog</h2>
        <p class="text-fg-muted">
            Set the status of other participants and remove them. Changes save
            immediately, which this page blocks.
        </p>
        <div class="flex flex-wrap gap-2">
            <Button
                v-for="variant in variants"
                :key="variant.label"
                type="button"
                variant="outline"
                @click="show(variant)"
            >
                {{ variant.label }}
            </Button>
        </div>
        <ParticipantsDialog
            v-model:open="open"
            event-slug="styleguide-sample-event"
            :people="active.people"
            :can-set-status="active.canSetStatus"
            :can-remove="active.canRemove"
        />
    </section>
</template>
