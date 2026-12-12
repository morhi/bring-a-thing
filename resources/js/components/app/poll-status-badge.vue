<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/use-i18n';

/**
 * The poll status "Open", "Fixed" or "Closed", the same everywhere (F-08, F-09).
 */
const props = defineProps<{ closed: boolean; fixed: boolean }>();

const { t } = useI18n();

const status = computed(() => {
    if (!props.closed) {
        return {
            label: t('group.polls.open'),
            class: 'bg-primary-soft text-primary-soft-fg',
        };
    }

    if (props.fixed) {
        return {
            label: t('group.polls.fixed'),
            class: 'bg-success-soft text-success',
        };
    }

    return {
        label: t('group.polls.closed'),
        class: 'bg-surface-muted text-fg-muted',
    };
});
</script>

<template>
    <Badge :class="status.class">{{ status.label }}</Badge>
</template>
