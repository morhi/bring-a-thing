<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, ListChecks, Plus } from '@lucide/vue';
import { index as listsIndex } from '@/actions/App/Http/Controllers/ListsController';
import { create as createList } from '@/actions/App/Http/Controllers/RosterController';
import EmptyState from '@/components/app/empty-state.vue';
import ListRow from '@/components/app/list-row.vue';
import SectionBox from '@/components/app/section-box.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';

defineOptions({ layout: AppLayout });

// Mirrors App.Data.ListsIndexData
const props = defineProps<{
    lists: App.Data.DashboardListData[];
    filters: App.Data.ListsFiltersData;
}>();

const { t } = useI18n();

const filterControls: {
    key: keyof App.Data.ListsFiltersData;
    label: string;
}[] = [
    { key: 'mine', label: 'lists.filter.mine' },
    { key: 'tasks', label: 'lists.filter.tasks' },
    { key: 'all', label: 'lists.filter.all' },
];

/**
 * Reload the page with one filter switched; the backend applies the filters.
 */
function setFilter(key: keyof App.Data.ListsFiltersData, value: boolean): void {
    const filters = { ...props.filters, [key]: value };
    // Unset filters stay out of the URL, so the default page keeps a clean address
    const query = Object.fromEntries(
        Object.entries(filters)
            .filter(([, active]) => active)
            .map(([name]) => [name, 1]),
    );

    router.get(listsIndex.url({ query }), undefined, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <Head :title="t('lists.title')" />

    <div class="flex flex-col gap-10" data-feature="F-28">
        <header class="flex flex-col gap-2.5">
            <Link
                :href="dashboard().url"
                class="text-fg-muted hover:text-fg -mt-0.5 mb-1 inline-flex min-h-6 w-fit items-center gap-1.5 rounded-sm text-sm font-semibold no-underline"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                {{ t('nav.backToDashboard') }}
            </Link>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1.5">
                    <h1 class="text-h1">{{ t('lists.title') }}</h1>
                    <p class="text-fg-muted max-w-[60ch]">
                        {{ t('lists.lede') }}
                    </p>
                </div>
                <Button as-child variant="outline">
                    <Link
                        :href="createList({ query: { from: 'all' } }).url"
                        class="no-underline"
                        ><Plus aria-hidden="true" />
                        {{ t('dash.lists.new') }}</Link
                    >
                </Button>
            </div>
        </header>

        <SectionBox
            id="lists-table-title"
            :title="t('dash.lists')"
            :count="lists.length"
        >
            <template #action>
                <div
                    role="group"
                    :aria-label="t('lists.filters')"
                    class="flex flex-wrap gap-2"
                >
                    <Button
                        v-for="control in filterControls"
                        :key="control.key"
                        type="button"
                        size="lg"
                        :variant="filters[control.key] ? 'default' : 'outline'"
                        :aria-pressed="filters[control.key]"
                        :class="[
                            'rounded-full px-3.5',
                            filters[control.key] &&
                                'text-primary-fg hover:bg-primary/90',
                        ]"
                        @click="setFilter(control.key, !filters[control.key])"
                    >
                        <!-- The check keeps the active state readable without relying on color -->
                        <Check v-if="filters[control.key]" aria-hidden="true" />
                        {{ t(control.label) }}
                    </Button>
                </div>
            </template>
            <ul
                v-if="lists.length"
                class="divide-border flex min-w-0 flex-col divide-y"
            >
                <li v-for="list in lists" :key="list.slug">
                    <ListRow :list="list" />
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="ListChecks"
                :title="t('lists.empty.title')"
                :text="t('lists.empty.text')"
            >
                <Button as-child>
                    <Link
                        :href="createList({ query: { from: 'all' } }).url"
                        class="text-primary-fg hover:text-primary-fg no-underline"
                        ><Plus aria-hidden="true" />
                        {{ t('dash.lists.new') }}</Link
                    >
                </Button>
            </EmptyState>
        </SectionBox>
    </div>
</template>
