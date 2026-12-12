<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import SectionBox from '@/components/app/section-box.vue';
import SectionBoxItem from '@/components/app/section-box-item.vue';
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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show the delete section of groups, events, polls and lists with its confirmation (F-03, F-08, F-10, F-13).
 */
const props = withDefaults(
    defineProps<{
        // "Delete <thing>", naming the section and both buttons
        title: string;
        hint: string;
        dialogTitle: string;
        dialogText: string;
        // What goes with it, as plural translation key and number
        counts?: [key: string, n: number][];
        // Said below the counts, for example what survives
        note?: string | null;
    }>(),
    { counts: () => [], note: null },
);

const emit = defineEmits<{ confirm: [] }>();

const { t, tc } = useI18n();

const titleId = useId();
const open = ref(false);

// Only what really goes with it is listed, so no zero badges
const labels = computed(() =>
    props.counts
        .filter(([, count]) => count > 0)
        .map(([key, count]) => tc(key, count)),
);
</script>

<template>
    <SectionBox :id="titleId" :title="title">
        <SectionBoxItem
            class="border-danger/45! flex flex-col items-start gap-3 px-6 py-5 md:flex-row md:items-center md:justify-between md:gap-6"
        >
            <p class="text-fg-muted max-w-md">{{ hint }}</p>
            <Button
                type="button"
                variant="destructive"
                size="lg"
                class="h-(--control-height) px-4"
                @click="open = true"
            >
                {{ title }}
            </Button>
        </SectionBoxItem>

        <AlertDialog v-model:open="open">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{{ dialogTitle }}</AlertDialogTitle>
                    <AlertDialogDescription>{{
                        dialogText
                    }}</AlertDialogDescription>
                </AlertDialogHeader>
                <ul v-if="labels.length" class="flex flex-wrap gap-2">
                    <li v-for="label in labels" :key="label">
                        <Badge variant="outline">{{ label }}</Badge>
                    </li>
                </ul>
                <p v-if="note" class="text-sm">{{ note }}</p>
                <AlertDialogFooter>
                    <AlertDialogCancel>{{
                        t('dialog.cancel')
                    }}</AlertDialogCancel>
                    <AlertDialogAction
                        variant="destructive"
                        @click="emit('confirm')"
                        >{{ title }}</AlertDialogAction
                    >
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </SectionBox>
</template>
