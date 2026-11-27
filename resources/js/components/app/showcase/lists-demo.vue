<script setup lang="ts">
import { computed } from 'vue';
import ProgressBar from '@/components/app/progress-bar.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import DemoFrame from '@/components/app/showcase/demo-frame.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show list items with a split quantity, a taken task and an open task (F-14, F-15).
 */
const { t } = useI18n();

const items = computed(() => [
    {
        amount: t('welcome.showcase.lists.amount1'),
        name: t('welcome.showcase.lists.item1'),
        status: t('list.item.missing', { n: 1 }),
        done: false,
        claims: [
            { name: 'Mia Rossi', share: '2' },
            { name: 'Tobi Keller', share: '1' },
        ],
        progress: 3,
    },
    {
        amount: '',
        name: t('welcome.showcase.lists.item2'),
        status: t('list.item.taken'),
        done: true,
        claims: [{ name: 'Jonas Brand', share: '' }],
        progress: null,
    },
    {
        amount: '',
        name: t('welcome.showcase.lists.item3'),
        status: t('list.item.open'),
        done: false,
        claims: [],
        progress: null,
    },
]);
</script>

<template>
    <DemoFrame>
        <div
            v-for="item in items"
            :key="item.name"
            class="bg-surface-muted flex flex-col gap-1.5 rounded-[7px] px-2.5 py-2"
        >
            <!-- The status wraps under a long name instead of cutting it -->
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                <span
                    v-if="item.amount"
                    class="text-primary flex-none font-bold whitespace-nowrap tabular-nums"
                    >{{ item.amount }}</span
                >
                <span
                    v-else
                    class="text-fg-soft flex-none text-[10px] font-semibold tracking-wider uppercase"
                    >{{ t('list.item.task') }}</span
                >
                <span class="text-fg min-w-0 flex-1 font-medium break-words">{{
                    item.name
                }}</span>
                <span
                    :class="[
                        'ml-auto flex-none font-semibold whitespace-nowrap',
                        item.done ? 'text-success' : 'text-warning',
                    ]"
                    >{{ item.status }}</span
                >
            </div>
            <div v-if="item.claims.length" class="flex items-center gap-2">
                <span
                    v-for="claim in item.claims"
                    :key="claim.name"
                    class="text-fg-muted flex flex-none items-center gap-1 tabular-nums"
                >
                    <UserAvatar :name="claim.name" size="sm" />
                    {{ claim.share }}
                </span>
                <ProgressBar
                    v-if="item.progress !== null"
                    :done="item.progress"
                    :total="4"
                    :label="t('list.item.taken')"
                />
            </div>
        </div>
    </DemoFrame>
</template>
