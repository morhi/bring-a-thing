<script setup lang="ts">
import Mark from '@/components/app/mark.vue';
import type { PollAnswer } from '@/components/app/poll/types';
import { useI18n } from '@/composables/use-i18n';

/**
 * Explain what the three answers of a poll mean (F-06).
 */
const { t } = useI18n();

const answers: PollAnswer[] = ['yes', 'maybe', 'no'];
</script>

<template>
    <ul
        :aria-label="t('poll.legend')"
        class="text-fg-muted flex flex-wrap gap-x-6 gap-y-1 text-sm"
        data-feature="F-06"
    >
        <li
            v-for="answer in answers"
            :key="answer"
            class="flex min-w-0 items-center gap-2"
        >
            <Mark
                :answer="answer"
                aria-hidden="true"
                class="size-5! flex-none [&_svg]:size-3"
            />
            <span class="min-w-0">
                <!-- The mark is the only visible name of the answer, so screen readers get its word -->
                <span class="sr-only">{{ t(`poll.answer.${answer}`) }}: </span>
                <span class="text-fg font-semibold">{{
                    t(`poll.legend.${answer}`)
                }}</span>
            </span>
        </li>
    </ul>
</template>
