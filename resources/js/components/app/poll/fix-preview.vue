<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';
import { ref, watch } from 'vue';
import AvatarStack from '@/components/app/avatar-stack.vue';
import DateBlock from '@/components/app/date-block.vue';
import FormField from '@/components/app/form-field.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/use-i18n';

type Person = { id: number; name: string | null };

/**
 * Preview the events the selected options create, with their titles, and confirm (F-09).
 */
const props = defineProps<{
    idPrefix: string;
    entries: {
        slug: string;
        date: string;
        when: string;
        title: string;
        error: string | null;
        accepted: Person[];
        pending: Person[];
    }[];
    titleMaxLength: number;
    processing: boolean;
    // A closed poll stays closed after fixing, so it only gets the plain confirm
    closed: boolean;
}>();

const emit = defineEmits<{
    'update:title': [slug: string, title: string];
    cancel: [];
    confirm: [close: boolean];
}>();

const { t } = useI18n();

// Only the clicked button shows the spinner; both stay disabled while the request runs
const clicked = ref<'close' | 'only' | null>(null);

watch(
    () => props.processing,
    (processing) => {
        if (!processing) {
            clicked.value = null;
        }
    },
);

function confirm(choice: 'close' | 'only'): void {
    clicked.value = choice;
    emit('confirm', choice === 'close');
}
</script>

<template>
    <div class="box flex flex-col gap-4 p-4 sm:p-5" data-feature="F-09">
        <p aria-live="polite">
            <span v-if="!entries.length" class="text-fg-muted">{{
                t('poll.fix.previewNone')
            }}</span>
            <template v-else>
                <b>{{
                    entries.length === 1
                        ? t('poll.fix.previewOne')
                        : t('poll.fix.previewMany', { n: entries.length })
                }}</b>
                {{ t('poll.fix.derived') }}
            </template>
        </p>

        <ul v-if="entries.length" class="flex flex-col gap-4">
            <li
                v-for="entry in entries"
                :key="entry.slug"
                class="flex items-start gap-3"
            >
                <DateBlock :date="entry.date" fixed />
                <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                    <span
                        :id="`${idPrefix}-fix-when-${entry.slug}`"
                        class="text-fg-muted text-[13px]"
                        >{{ entry.when }}</span
                    >
                    <div
                        class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[13px]"
                    >
                        <span
                            v-if="entry.accepted.length"
                            class="inline-flex items-center gap-2"
                        >
                            <AvatarStack :people="entry.accepted" :max="5" />
                            {{
                                t('group.events.accepted', {
                                    n: entry.accepted.length,
                                })
                            }}
                        </span>
                        <span
                            v-if="entry.pending.length"
                            class="inline-flex items-center gap-2"
                        >
                            <AvatarStack :people="entry.pending" :max="5" />
                            {{
                                t('group.events.pending', {
                                    n: entry.pending.length,
                                })
                            }}
                        </span>
                        <span
                            v-if="
                                !entry.accepted.length && !entry.pending.length
                            "
                            class="text-fg-soft"
                            >{{ t('poll.fix.noParticipants') }}</span
                        >
                    </div>
                    <FormField
                        :label="t('poll.fix.titleField')"
                        :control="`${idPrefix}-fix-title-${entry.slug}`"
                        :error="entry.error"
                        reserve-message
                        class="max-w-md"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                :model-value="entry.title"
                                :maxlength="titleMaxLength"
                                autocomplete="off"
                                :aria-describedby="
                                    [
                                        `${idPrefix}-fix-when-${entry.slug}`,
                                        describedBy,
                                    ]
                                        .filter(Boolean)
                                        .join(' ')
                                "
                                :aria-invalid="invalid || undefined"
                                class="bg-control border-control-border hover:border-fg-soft focus-visible:border-primary-ring h-(--control-height) rounded-(--control-radius) px-3.5 text-[15px]"
                                @update:model-value="
                                    emit(
                                        'update:title',
                                        entry.slug,
                                        String($event),
                                    )
                                "
                            />
                        </template>
                    </FormField>
                </div>
            </li>
        </ul>

        <div class="flex flex-wrap justify-end gap-2">
            <Button
                type="button"
                variant="outline"
                size="lg"
                class="h-(--control-height) px-4"
                :disabled="processing"
                @click="emit('cancel')"
                >{{ t('dialog.cancel') }}</Button
            >
            <Button
                v-if="closed"
                type="button"
                size="lg"
                class="h-(--control-height) px-4"
                data-fix-confirm="close"
                :disabled="!entries.length || processing"
                :aria-busy="(processing && clicked === 'close') || undefined"
                @click="confirm('close')"
                ><LoaderCircle
                    v-if="processing && clicked === 'close'"
                    class="animate-spin"
                    aria-hidden="true"
                />{{ t('poll.fix.confirm') }}</Button
            >
            <template v-else>
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    class="h-(--control-height) px-4"
                    data-fix-confirm="only"
                    :disabled="!entries.length || processing"
                    :aria-busy="(processing && clicked === 'only') || undefined"
                    @click="confirm('only')"
                    ><LoaderCircle
                        v-if="processing && clicked === 'only'"
                        class="animate-spin"
                        aria-hidden="true"
                    />{{ t('poll.fix.confirmOnly') }}</Button
                >
                <Button
                    type="button"
                    size="lg"
                    class="h-(--control-height) px-4"
                    data-fix-confirm="close"
                    :disabled="!entries.length || processing"
                    :aria-busy="
                        (processing && clicked === 'close') || undefined
                    "
                    @click="confirm('close')"
                    ><LoaderCircle
                        v-if="processing && clicked === 'close'"
                        class="animate-spin"
                        aria-hidden="true"
                    />{{ t('poll.fix.confirmClose') }}</Button
                >
            </template>
        </div>
    </div>
</template>
