<script setup lang="ts">
import InvalidLink from '@/components/app/invalid-link.vue';
import { useI18n } from '@/composables/use-i18n';
import WebsiteLayout from '@/layouts/WebsiteLayout.vue';

defineOptions({ layout: WebsiteLayout });

/**
 * Note for a regenerated, disabled or unknown share link (F-19, section 8).
 */
const { t } = useI18n();
</script>

<template>
    <InvalidLink :text="t('list.share.invalidText')" data-feature="F-19" />
</template>
