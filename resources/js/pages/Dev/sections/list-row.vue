<script setup lang="ts">
import ListRow from '@/components/app/list-row.vue';
import SectionBox from '@/components/app/section-box.vue';

const base: App.Data.DashboardListData = {
    slug: 'styleguide-sample-list',
    title: 'Buffet',
    date: '2027-06-19',
    claimed_count: 3,
    item_count: 8,
    is_shared: false,
    is_past: false,
    group_name: 'Brass band',
    event_title: null,
    event_slug: null,
};

const cases: {
    label: string;
    list: App.Data.DashboardListData;
    pageGroup?: string;
}[] = [
    { label: 'list of a group', list: base },
    {
        label: 'list of an event, shared by link',
        list: {
            ...base,
            event_title: 'Summer concert',
            event_slug: 'styleguide-sample-event',
            is_shared: true,
        },
    },
    {
        label: 'past and complete',
        list: {
            ...base,
            title: 'Winter concert drinks',
            date: '2026-01-17',
            claimed_count: 8,
            is_past: true,
        },
    },
    {
        label: 'standalone, undated, empty',
        list: {
            ...base,
            title: 'A list with a very long title that has to wrap on a narrow screen',
            date: null,
            group_name: null,
            claimed_count: 0,
            item_count: 0,
        },
    },
    {
        label: 'no context (own group page)',
        list: base,
        pageGroup: 'Brass band',
    },
];
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="list-row" class="text-xl">ListRow</h2>
        <p class="text-fg-muted">
            In order: {{ cases.map((item) => item.label).join('; ') }}.
        </p>
        <SectionBox id="sg-lists" title="Lists">
            <ul class="divide-border flex min-w-0 flex-col divide-y">
                <li v-for="item in cases" :key="item.label">
                    <ListRow :list="item.list" :page-group="item.pageGroup" />
                </li>
            </ul>
        </SectionBox>
    </section>
</template>
