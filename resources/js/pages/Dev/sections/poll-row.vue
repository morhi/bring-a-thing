<script setup lang="ts">
import PollRow from '@/components/app/poll-row.vue';
import SectionBox from '@/components/app/section-box.vue';

const base: App.Data.DashboardPollData = {
    slug: 'styleguide-sample-poll',
    title: 'Rehearsal weekend',
    type: 'date_finder',
    uses_time_slots: false,
    status: 'unanswered',
    group_name: 'Brass band',
    answered: 0,
    total: 4,
    answered_count: 5,
    audience_count: 12,
    is_closed: false,
    is_fixed: false,
    answer_deadline: '2027-01-15T22:00:00Z',
    deadline_passed: false,
    source_event: null,
};

const cases: {
    label: string;
    poll: App.Data.DashboardPollData;
    pageGroup?: string;
}[] = [
    { label: 'unanswered, with deadline', poll: base },
    {
        label: 'partly answered, deadline passed',
        poll: {
            ...base,
            status: 'partial',
            answered: 2,
            deadline_passed: true,
        },
    },
    {
        label: 'answered attendance poll, follow-up of an event',
        poll: {
            ...base,
            title: 'Who helps to set up?',
            type: 'attendance',
            status: 'answered',
            answered: 4,
            source_event: {
                slug: 'styleguide-sample-event',
                title: 'Summer concert',
            },
        },
    },
    {
        label: 'closed',
        poll: { ...base, status: null, is_closed: true },
    },
    {
        label: 'fixed, standalone',
        poll: {
            ...base,
            group_name: null,
            status: null,
            is_closed: true,
            is_fixed: true,
        },
    },
    {
        label: 'no context (own group page)',
        poll: { ...base, answer_deadline: null },
        pageGroup: 'Brass band',
    },
];
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="poll-row" class="text-xl">PollRow</h2>
        <p class="text-fg-muted">
            In order: {{ cases.map((item) => item.label).join('; ') }}.
        </p>
        <SectionBox id="sg-polls" title="Polls">
            <ul class="divide-border flex min-w-0 flex-col divide-y">
                <li v-for="item in cases" :key="item.label">
                    <PollRow :poll="item.poll" :page-group="item.pageGroup" />
                </li>
            </ul>
        </SectionBox>
    </section>
</template>
