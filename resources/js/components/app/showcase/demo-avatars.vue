<script setup lang="ts">
import UserAvatar from '@/components/app/user-avatar.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show a row of avatars with a "+n" counter for the feature demos.
 *
 * The avatars sit side by side, unlike the shared avatar stack, so no initials are covered in a small demo.
 */
defineProps<{
    names: string[];
    // People counted behind the "+n" without an avatar
    rest?: number;
}>();

const { t } = useI18n();
</script>

<template>
    <span class="inline-flex items-center gap-1">
        <UserAvatar v-for="name in names" :key="name" :name="name" size="sm" />
        <span
            v-if="rest"
            class="text-fg-muted ml-0.5 text-[12px] font-semibold tabular-nums"
            >{{ t('common.more', { n: rest }) }}</span
        >
    </span>
</template>
