<script setup lang="ts">
import { Link2, ListChecks } from '@lucide/vue';
import { computed } from 'vue';
import { show as showList } from '@/actions/App/Http/Controllers/RosterController';
import DataRow from '@/components/app/data-row.vue';
import { formatShortDate } from '@/components/app/poll/dates';
import ProgressBar from '@/components/app/progress-bar.vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/use-i18n';

const props = defineProps<{
    list: App.Data.DashboardListData;
    // The group and event a page is about, which its rows do not repeat
    pageGroup?: string;
    pageEvent?: string;
}>();

const { t, locale } = useI18n();

// The event wins over the group, so a list of another event keeps naming it on a group page
const context = computed(() => {
    if (props.list.event_title) {
        return props.list.event_title === props.pageEvent
            ? null
            : props.list.event_title;
    }

    if (props.list.group_name) {
        return props.list.group_name === props.pageGroup
            ? null
            : props.list.group_name;
    }

    return t('newList.standalone');
});
</script>

<template>
    <DataRow
        :href="showList(list.slug).url"
        :icon="ListChecks"
        :past="list.is_past"
        :no-context="!context"
        count-class="w-[3.5rem]"
        data-feature="F-13"
    >
        <template #title>{{ list.title }}</template>
        <template #context>{{ context }}</template>
        <template v-if="list.date" #date>{{
            formatShortDate(list.date, locale)
        }}</template>
        <template #count>
            <!-- Narrow rows keep only the numbers, so the context stays readable -->
            <span class="hidden w-16 @[72rem]:flex">
                <ProgressBar
                    :done="list.claimed_count"
                    :total="list.item_count"
                    :label="
                        t('dash.lists.claimed', {
                            done: list.claimed_count,
                            total: list.item_count,
                        })
                    "
                />
            </span>
            {{ list.claimed_count }}/{{ list.item_count }}
        </template>
        <template #badges>
            <Badge v-if="list.is_past" variant="outline">{{
                t('list.past')
            }}</Badge>
            <Badge v-if="list.is_shared" variant="outline" data-feature="F-19">
                <Link2 aria-hidden="true" />
                {{ t('dash.lists.shared') }}
            </Badge>
        </template>
    </DataRow>
</template>
