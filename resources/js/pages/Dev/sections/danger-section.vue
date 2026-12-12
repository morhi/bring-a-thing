<script setup lang="ts">
import { toast } from 'vue-sonner';
import DangerSection from '@/components/app/danger-section.vue';

// The section only emits; the page that uses it sends the delete request
function confirm(): void {
    toast.info('Styleguide: delete confirmed, nothing was deleted');
}
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="danger-section" class="text-xl">DangerSection</h2>
        <p class="text-fg-muted">
            The delete section of groups, events, polls and lists. Its dialog
            lists what goes with it, leaving out zero counts.
        </p>
        <DangerSection
            title="Delete group"
            hint="Deletes the group and everything in it for all members."
            dialog-title="Delete Brass band?"
            dialog-text="This cannot be undone."
            :counts="[
                ['groupSettings.deletePolls', 2],
                ['groupSettings.deleteEvents', 1],
                ['groupSettings.deleteLists', 0],
            ]"
            note="Lists shared outside the group stay."
            @confirm="confirm"
        />
    </section>
</template>
