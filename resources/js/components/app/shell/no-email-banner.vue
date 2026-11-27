<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { TriangleAlertIcon } from '@lucide/vue';
import { computed } from 'vue';
import { edit as editSettings } from '@/actions/App/Http/Controllers/SettingsController';
import { useI18n } from '@/composables/use-i18n';

const page = usePage();
const { t } = useI18n();

const visible = computed(
    () => page.props.auth.user !== null && page.props.auth.user.email === null,
);
</script>

<template>
    <div
        v-if="visible"
        role="region"
        data-feature="F-02"
        :aria-label="t('noEmailBanner.label')"
        class="bg-warning-soft text-warning border-warning/30 flex items-start justify-center gap-3 border-b px-4 py-2.5 text-sm font-medium sm:items-center"
    >
        <TriangleAlertIcon
            class="mt-0.5 size-4 shrink-0 sm:mt-0"
            aria-hidden="true"
        />
        <span>
            {{ t('noEmailBanner.text') }}
            <Link
                :href="`${editSettings.url()}#settings-add-email`"
                class="font-semibold whitespace-nowrap underline underline-offset-2"
                >{{ t('noEmailBanner.add') }}</Link
            >
        </span>
    </div>
</template>
