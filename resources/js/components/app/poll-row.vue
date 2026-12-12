<script setup lang="ts">
import { computed } from 'vue';
import { show as showPoll } from '@/actions/App/Http/Controllers/PollController';
import DataRow from '@/components/app/data-row.vue';
import { formatShortDate, localDay } from '@/components/app/poll/dates';
import PollStatusBadge from '@/components/app/poll-status-badge.vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/use-i18n';
import { ownProgressLabel, pollTypeIcon } from '@/lib/poll-row';

const props = defineProps<{
    poll: App.Data.DashboardPollData;
    // The group and event a page is about, which its rows do not repeat
    pageGroup?: string;
    pageEvent?: string;
}>();

const { t, tc, locale } = useI18n();

// Anything short of a complete answer still needs the person, so it shares the warning tone
const statusClass: Record<App.Enums.DashboardPollStatus, string> = {
    unanswered: 'border-transparent bg-warning-soft text-warning',
    partial: 'border-transparent bg-warning-soft text-warning',
    answered: 'border-transparent bg-success-soft text-success',
};

const context = computed(() => {
    if (!props.poll.group_name) {
        return t('newList.standalone');
    }

    return props.poll.group_name === props.pageGroup
        ? null
        : props.poll.group_name;
});

const feature = computed(() => {
    if (props.poll.source_event) {
        return 'F-12';
    }

    return props.poll.type === 'attendance' ? 'F-07' : 'F-06';
});
</script>

<template>
    <DataRow
        :href="showPoll(poll.slug).url"
        :icon="pollTypeIcon(poll.type)"
        :icon-label="
            poll.type === 'attendance'
                ? t('group.polls.attendance')
                : t('group.polls.dateFinder')
        "
        count-class="w-[9rem]"
        :no-context="!context"
        :data-feature="feature"
    >
        <template #title>
            {{ poll.title }}
        </template>
        <template
            v-if="poll.source_event && poll.source_event.title !== pageEvent"
            #sub
            >{{
                t('group.polls.followUp', { event: poll.source_event.title })
            }}</template
        >
        <template #context>{{ context }}</template>
        <template v-if="!poll.is_closed && poll.answer_deadline" #date>
            <span v-if="poll.deadline_passed" class="text-warning">{{
                t('poll.deadlinePassed')
            }}</span>
            <template v-else>{{
                t('dash.polls.until', {
                    date: formatShortDate(
                        localDay(poll.answer_deadline),
                        locale,
                    ),
                })
            }}</template>
        </template>
        <template #count>
            <span class="flex flex-col text-[13px] leading-4">
                <span v-if="poll.total">{{
                    ownProgressLabel(
                        poll.answered,
                        poll.total,
                        poll.uses_time_slots,
                    )
                }}</span>
                <span class="text-fg-soft">{{
                    tc('polls.row.people', poll.audience_count, {
                        answered: poll.answered_count,
                        total: poll.audience_count,
                    })
                }}</span>
            </span>
        </template>
        <template #badges>
            <PollStatusBadge :closed="poll.is_closed" :fixed="poll.is_fixed" />
            <Badge
                v-if="!poll.is_closed && poll.status"
                variant="outline"
                :class="statusClass[poll.status]"
                >{{ t(`dash.polls.status.${poll.status}`) }}</Badge
            >
        </template>
    </DataRow>
</template>
