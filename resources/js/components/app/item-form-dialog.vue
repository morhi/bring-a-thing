<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import DatePicker from '@/components/app/date-picker.vue';
import FormField from '@/components/app/form-field.vue';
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
import {
    NativeSelect,
    NativeSelectOptGroup,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/use-i18n';
import { attendanceDayLabel } from '@/lib/roster-items';

/**
 * Add or edit a list item (F-14, F-16, F-18), on the list page and the shared list (F-19).
 *
 * Without `attendanceOptions` the attendance day select stays hidden.
 */
const props = withDefaults(
    defineProps<{
        item?: App.Data.RosterItemData | null;
        listTitle: string;
        customFields: App.Data.CustomFieldData[];
        attendanceOptions?: App.Data.AttendanceOptionData[];
        listAttendanceOptionId?: number | null;
        url: string;
        method?: 'post' | 'patch';
        canDelete?: boolean;
    }>(),
    {
        item: null,
        attendanceOptions: () => [],
        listAttendanceOptionId: null,
        method: 'post',
        canDelete: false,
    },
);

const emit = defineEmits<{
    saved: [];
    delete: [item: App.Data.RosterItemData];
}>();

const open = defineModel<boolean>('open', { required: true });

const { t, locale } = useI18n();

const form = useForm({
    name: '',
    quantity: '' as string | number,
    unit: '',
    notes: '',
    date: null as string | null,
    attendance_poll_option_id: '' as string | number,
    custom_fields: {} as Record<number, string>,
});

const attendanceGroups = computed(() => {
    const byPoll = new Map<string, App.Data.AttendanceOptionData[]>();

    for (const option of props.attendanceOptions) {
        byPoll.set(option.poll_title, [
            ...(byPoll.get(option.poll_title) ?? []),
            option,
        ]);
    }

    return [...byPoll.entries()].map(([title, options]) => ({
        title,
        options,
    }));
});

// The poll title rides in every option, because the closed select and screen readers show the option text alone
function attendanceOptionLabel(
    pollTitle: string,
    option: App.Data.AttendanceOptionData,
): string {
    return `${pollTitle}: ${attendanceDayLabel(option, locale.value)}`;
}

// The closed select cuts a long day off on narrow screens, so there it is repeated below in full
const selectedAttendanceLabel = computed(() => {
    const option = props.attendanceOptions.find(
        (candidate) => candidate.id === form.attendance_poll_option_id,
    );

    return option ? attendanceOptionLabel(option.poll_title, option) : null;
});

// Filled on every opening, so a live reload never overwrites what is being typed
watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    const item = props.item;
    const ownOptionId = item?.attendance_day?.option_id;

    form.clearErrors();
    form.name = item?.name ?? '';
    form.quantity = item?.quantity ?? '';
    form.unit = item?.unit ?? '';
    form.notes = item?.notes ?? '';
    form.date = item?.date ?? null;
    form.attendance_poll_option_id =
        ownOptionId && ownOptionId !== props.listAttendanceOptionId
            ? ownOptionId
            : '';
    form.custom_fields = Object.fromEntries(
        props.customFields.map((field) => [
            field.id,
            item?.custom_field_values.find(
                (value) => value.custom_field_id === field.id,
            )?.value ?? '',
        ]),
    );
});

function save(): void {
    const hasQuantity = form.quantity !== '' && form.quantity !== null;

    form.transform((data) => ({
        ...data,
        quantity: hasQuantity ? Number(data.quantity) : null,
        unit: hasQuantity && data.unit.trim() ? data.unit.trim() : null,
        notes: data.notes.trim() || null,
        attendance_poll_option_id:
            data.attendance_poll_option_id === ''
                ? null
                : Number(data.attendance_poll_option_id),
    })).submit(props.method, props.url, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            emit('saved');
        },
    });
}

const inputClass =
    'bg-control border-control-border hover:border-fg-soft focus-visible:border-primary-ring placeholder:text-fg-soft h-(--control-height) rounded-(--control-radius) px-3.5 text-[15px]';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="box-float max-h-[calc(100dvh-2rem)] overflow-y-auto p-6 sm:max-w-lg"
        >
            <DialogHeader>
                <DialogTitle class="font-display text-xl">{{
                    item ? t('list.item.editTitle') : t('list.item.addTitle')
                }}</DialogTitle>
                <DialogDescription class="sr-only">{{
                    listTitle
                }}</DialogDescription>
            </DialogHeader>
            <form
                id="item-form"
                class="flex flex-col gap-(--space-stack)"
                novalidate
                data-feature="F-14"
                @submit.prevent="save"
            >
                <FormField
                    :label="t('list.item.name')"
                    control="item-name"
                    required
                    :error="form.errors.name"
                >
                    <template #default="{ describedBy, invalid }">
                        <Input
                            id="item-name"
                            v-model="form.name"
                            required
                            :placeholder="t('list.item.namePlaceholder')"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                            :class="inputClass"
                        />
                    </template>
                </FormField>
                <div class="grid gap-(--space-stack) sm:grid-cols-2">
                    <FormField
                        :label="t('list.item.quantity')"
                        control="item-quantity"
                        :hint="t('list.item.quantityHint')"
                        :error="form.errors.quantity"
                    >
                        <template #default="{ describedBy, invalid }">
                            <Input
                                id="item-quantity"
                                v-model="form.quantity"
                                type="number"
                                min="0"
                                step="any"
                                inputmode="decimal"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                                :class="inputClass"
                            />
                        </template>
                    </FormField>
                    <FormField
                        :label="t('list.item.unit')"
                        control="item-unit"
                        :error="form.errors.unit"
                    >
                        <template #default="{ describedBy, invalid }">
                            <Input
                                id="item-unit"
                                v-model="form.unit"
                                :placeholder="t('list.item.unitPlaceholder')"
                                :disabled="
                                    form.quantity === '' ||
                                    form.quantity === null
                                "
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                                :class="inputClass"
                            />
                        </template>
                    </FormField>
                </div>
                <FormField
                    :label="t('list.item.notes')"
                    control="item-notes"
                    :error="form.errors.notes"
                >
                    <template #default="{ describedBy, invalid }">
                        <Textarea
                            id="item-notes"
                            v-model="form.notes"
                            rows="2"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                        />
                    </template>
                </FormField>
                <FormField
                    :label="t('list.item.date')"
                    control="item-date"
                    :hint="t('list.item.dateHint')"
                    :error="form.errors.date"
                >
                    <template #default="{ describedBy, invalid }">
                        <DatePicker
                            id="item-date"
                            v-model="form.date"
                            :described-by="describedBy"
                            :invalid="invalid"
                        />
                    </template>
                </FormField>
                <FormField
                    v-for="field in customFields"
                    :key="field.id"
                    :label="field.name"
                    :control="`item-field-${field.id}`"
                    data-feature="F-16"
                >
                    <template #default="{ id, describedBy }">
                        <Input
                            :id="id"
                            v-model="form.custom_fields[field.id]"
                            :aria-describedby="describedBy"
                            :class="inputClass"
                        />
                    </template>
                </FormField>
                <FormField
                    v-if="attendanceGroups.length"
                    :label="t('list.attendance.itemLabel')"
                    control="item-attendance"
                    :hint="t('list.attendance.itemHint')"
                    :error="form.errors.attendance_poll_option_id"
                    data-feature="F-18"
                >
                    <template #default="{ describedBy, invalid }">
                        <NativeSelect
                            id="item-attendance"
                            v-model="form.attendance_poll_option_id"
                            class="w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                        >
                            <NativeSelectOption value="">{{
                                t('list.attendance.sameAsList')
                            }}</NativeSelectOption>
                            <NativeSelectOptGroup
                                v-for="poll in attendanceGroups"
                                :key="poll.title"
                                :label="poll.title"
                            >
                                <NativeSelectOption
                                    v-for="option in poll.options"
                                    :key="option.id"
                                    :value="option.id"
                                    >{{
                                        attendanceOptionLabel(
                                            poll.title,
                                            option,
                                        )
                                    }}</NativeSelectOption
                                >
                            </NativeSelectOptGroup>
                        </NativeSelect>
                        <span
                            v-if="selectedAttendanceLabel"
                            class="text-sm break-words sm:hidden"
                            aria-hidden="true"
                            >{{ selectedAttendanceLabel }}</span
                        >
                    </template>
                </FormField>
                <p
                    v-if="form.errors.custom_fields"
                    class="text-danger text-sm"
                    role="alert"
                >
                    {{ form.errors.custom_fields }}
                </p>
            </form>
            <DialogFooter class="-mx-6 -mb-6 flex-wrap gap-2 px-6">
                <Button
                    v-if="item && canDelete"
                    type="button"
                    variant="ghost"
                    class="text-danger sm:mr-auto"
                    @click="emit('delete', item)"
                >
                    {{ t('list.item.delete') }}
                </Button>
                <Button type="button" variant="outline" @click="open = false">{{
                    t('dialog.cancel')
                }}</Button>
                <Button
                    type="submit"
                    form="item-form"
                    :disabled="form.processing"
                >
                    {{ item ? t('list.item.save') : t('list.item.add') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
