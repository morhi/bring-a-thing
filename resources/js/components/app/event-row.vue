<script setup lang="ts">
import { CalendarDays, CornerDownRight, Vote } from '@lucide/vue';
import { computed } from 'vue';
import { show as showEvent } from '@/actions/App/Http/Controllers/EventController';
import DataRow from '@/components/app/data-row.vue';
import { dayOf, formatEventDate } from '@/components/app/poll/dates';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/use-i18n';
import { relativeDay } from '@/lib/roster-items';

const props = defineProps<{
    event: App.Data.DashboardEventData;
    // The group and event a page is about, which its rows do not repeat
    pageGroup?: string;
    pageEvent?: string;
    // The dashboard lists accepted upcoming events only, so it shows how far away they are instead of the own status
    relative?: boolean;
}>();

const { t, locale } = useI18n();

const ownStatus: Record<
    App.Enums.ParticipationStatus,
    { label: string; class: string }
> = {
    accepted: {
        label: 'event.ownStatus.accepted',
        class: 'bg-success-soft text-success',
    },
    pending: {
        label: 'event.ownStatus.pending',
        class: 'bg-warning-soft text-warning',
    },
    declined: {
        label: 'event.ownStatus.declined',
        class: 'bg-danger-soft text-danger',
    },
};

const context = computed(() => {
    const group = props.event.group_name ?? t('newList.standalone');

    return [group === props.pageGroup ? null : group, props.event.location]
        .filter(Boolean)
        .join(' · ');
});

// Parents can share a title, so the reference carries the parent's date and time too
function parentReference(parent: App.Data.EventSummaryData): string {
    return t('event.partOf', {
        event: `${parent.title}, ${formatEventDate(parent, locale.value)}`,
    });
}
</script>

<template>
    <DataRow
        :href="showEvent(event.slug).url"
        :icon="CalendarDays"
        :past="event.is_past"
        :no-context="!context"
        count-class="w-[6rem]"
        data-feature="F-10"
    >
        <template #title>
            {{ event.title }}
        </template>
        <template
            v-if="event.parent_event && event.parent_event.title !== pageEvent"
            #sub
        >
            <span class="flex items-start gap-1.5">
                <CornerDownRight
                    class="mt-0.5 size-3.5 flex-none"
                    aria-hidden="true"
                />
                <span class="min-w-0 break-words">{{
                    parentReference(event.parent_event)
                }}</span>
            </span>
        </template>
        <template #context>{{ context }}</template>
        <template #date>{{ formatEventDate(event, locale) }}</template>
        <template #count>
            <span class="flex flex-col text-[13px] leading-4">
                <span>{{
                    t('group.events.accepted', { n: event.accepted_count })
                }}</span>
                <span
                    v-if="event.pending_count && !event.is_past"
                    class="text-fg-soft"
                    >{{
                        t('group.events.pending', { n: event.pending_count })
                    }}</span
                >
            </span>
        </template>
        <template #badges>
            <Badge
                v-if="event.is_from_poll"
                variant="outline"
                data-feature="F-09"
            >
                <Vote aria-hidden="true" />
                {{ t('group.events.fromPoll') }}
            </Badge>
            <Badge v-if="event.is_past" variant="outline">{{
                t('event.past')
            }}</Badge>
            <Badge
                v-else-if="relative && dayOf(event)"
                class="bg-primary-soft text-primary-soft-fg"
                >{{ relativeDay(dayOf(event)) }}</Badge
            >
            <Badge
                v-else-if="event.own_status"
                :class="ownStatus[event.own_status].class"
                data-feature="F-11"
                >{{ t(ownStatus[event.own_status].label) }}</Badge
            >
        </template>
    </DataRow>
</template>
