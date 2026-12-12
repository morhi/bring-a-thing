<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';
import { dashboard, welcome } from '@/routes';

/**
 * Show the state of an unknown, revoked or replaced invite or share link (F-04, F-19, F-26, F-27).
 */
defineProps<{
    // Says whom to ask for a new link, which differs per kind of link
    text: string;
}>();

const { t } = useI18n();
const page = usePage();
const loggedIn = computed(() => page.props.auth.user !== null);
</script>

<template>
    <div class="flex max-w-[60ch] flex-col gap-4 py-2 md:py-6">
        <Head :title="t('invalidLink.title')" />
        <h1 class="text-h1">{{ t('invalidLink.title') }}</h1>
        <p class="text-fg-muted text-lg">{{ text }}</p>
        <Button
            as-child
            variant="outline"
            size="lg"
            class="h-(--control-height) w-fit px-4"
        >
            <Link :href="loggedIn ? dashboard().url : welcome().url">{{
                loggedIn ? t('nav.backToDashboard') : t('join.toStart')
            }}</Link>
        </Button>
    </div>
</template>
