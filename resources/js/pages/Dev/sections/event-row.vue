<script setup lang="ts">
import EventRow from '@/components/app/event-row.vue';
import SectionBox from '@/components/app/section-box.vue';

const base: App.Data.DashboardEventData = {
    slug: 'styleguide-sample-event',
    title: 'Summer concert',
    group_slug: 'styleguide-sample-group',
    group_name: 'Brass band',
    date: '2027-06-19',
    starts_at: '2027-06-19T17:00:00Z',
    location: 'Town hall',
    is_past: false,
    is_from_poll: false,
    parent_event: null,
    accepted_count: 14,
    pending_count: 3,
    own_status: 'accepted',
};

const cases: {
    label: string;
    event: App.Data.DashboardEventData;
    pageGroup?: string;
    relative?: boolean;
}[] = [
    { label: 'accepted', event: base },
    {
        label: 'open, fixed from a poll',
        event: { ...base, own_status: 'pending', is_from_poll: true },
    },
    {
        label: 'declined, part of another event (parent line)',
        event: {
            ...base,
            title: 'Dress rehearsal with a very long title that has to wrap on a narrow screen',
            own_status: 'declined',
            parent_event: {
                slug: 'styleguide-sample-parent',
                title: 'Concert weekend',
                date: '2027-06-19',
                starts_at: null,
                is_past: false,
            },
        },
    },
    {
        label: 'past',
        event: {
            ...base,
            title: 'Winter concert',
            date: '2026-01-17',
            starts_at: null,
            is_past: true,
            pending_count: 0,
        },
    },
    {
        label: 'no context (own group page, no location)',
        event: { ...base, location: null },
        pageGroup: 'Brass band',
    },
    { label: 'relative day (dashboard)', event: base, relative: true },
];
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="event-row" class="text-xl">EventRow</h2>
        <p class="text-fg-muted">
            One event per row, built on DataRow. In order:
            {{ cases.map((item) => item.label).join('; ') }}.
        </p>
        <SectionBox id="sg-events" title="Events">
            <ul class="divide-border flex min-w-0 flex-col divide-y">
                <li v-for="item in cases" :key="item.label">
                    <EventRow
                        :event="item.event"
                        :page-group="item.pageGroup"
                        :relative="item.relative"
                    />
                </li>
            </ul>
        </SectionBox>
    </section>
</template>
