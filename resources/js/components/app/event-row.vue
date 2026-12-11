<script setup lang="ts">
import { CalendarDays } from '@lucide/vue';
import { show as showEvent } from '@/actions/App/Http/Controllers/EventController';
import DataRow from '@/components/app/data-row.vue';
import { dayOf, formatEventDate } from '@/components/app/poll/dates';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/use-i18n';
import { relativeDay } from '@/lib/roster-items';

defineProps<{
    event: App.Data.DashboardEventData;
    // Shows how far away the event is, for lists that only hold upcoming events
    relative?: boolean;
}>();

const { t, locale } = useI18n();
</script>

<template>
    <DataRow
        :href="showEvent(event.slug).url"
        :icon="CalendarDays"
        count-class="w-[5.5rem]"
        data-feature="F-10"
    >
        <template #title>{{ event.title }}</template>
        <template #context>{{
            event.group_name ?? t('newList.standalone')
        }}</template>
        <!-- The weekday stays out, so the date with year and time fits the narrow meta line -->
        <template #date>{{
            formatEventDate(event, locale, { weekday: false })
        }}</template>
        <template #count>{{
            t('dash.upcoming.going', { n: event.accepted_count })
        }}</template>
        <template v-if="relative && dayOf(event)" #badges>
            <Badge class="bg-primary-soft text-primary-soft-fg">{{
                relativeDay(dayOf(event))
            }}</Badge>
        </template>
    </DataRow>
</template>
