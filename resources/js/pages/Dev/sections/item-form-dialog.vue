<script setup lang="ts">
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ItemFormDialog from '@/components/app/item-form-dialog.vue';
import { Button } from '@/components/ui/button';

const customFields: App.Data.CustomFieldData[] = [
    { id: -1, slug: 'styleguide-sample-field', name: 'Allergens' },
];

const attendanceOptions: App.Data.AttendanceOptionData[] = [
    {
        id: -1,
        poll_title: 'Who helps to set up?',
        date: '2027-06-18',
        starts_at: null,
        label: null,
    },
    {
        id: -2,
        poll_title: 'Who helps to set up?',
        date: '2027-06-19',
        starts_at: null,
        label: null,
    },
];

const item: App.Data.RosterItemData = {
    id: -1,
    slug: 'styleguide-sample-item',
    name: 'Potato salad',
    quantity: 3,
    unit: 'kg',
    notes: 'Without mayonnaise.',
    date: '2027-06-19',
    effective_date: '2027-06-19',
    is_past: false,
    is_task: false,
    claimed_quantity: 1,
    remaining_quantity: 2,
    is_fully_claimed: false,
    claims: [],
    custom_field_values: [{ custom_field_id: -1, value: 'Mustard' }],
    attendance_day: null,
    attendance_warning: false,
    can_claim: true,
    comments: [],
};

const open = ref(false);
const editing = ref(false);

function show(edit: boolean): void {
    editing.value = edit;
    open.value = true;
}
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="item-form-dialog" class="text-xl">ItemFormDialog</h2>
        <p class="text-fg-muted">
            Add or edit a list item, with custom fields and the attendance day
            select. Saving is blocked on this page.
        </p>
        <div class="flex flex-wrap gap-2">
            <Button type="button" variant="outline" @click="show(false)">
                Add item
            </Button>
            <Button type="button" variant="outline" @click="show(true)">
                Edit item
            </Button>
        </div>
        <ItemFormDialog
            v-model:open="open"
            :item="editing ? item : null"
            list-title="Buffet"
            :custom-fields="customFields"
            :attendance-options="attendanceOptions"
            url="/dev/components/sample/items"
            :method="editing ? 'patch' : 'post'"
            can-delete
            @delete="
                toast.info('Styleguide: delete clicked, nothing was deleted')
            "
        />
    </section>
</template>
