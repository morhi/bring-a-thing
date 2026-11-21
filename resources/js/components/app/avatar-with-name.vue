<script setup lang="ts">
import { computed } from 'vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show a person as initials only; hover or keyboard focus reveals the full name.
 */
const props = withDefaults(
    defineProps<{
        name?: string | null;
        email?: string | null;
        size?: 'sm' | 'default' | 'lg';
    }>(),
    { name: null, email: null, size: 'default' },
);

const { t } = useI18n();

const label = computed(() => props.name || props.email || t('common.noName'));
</script>

<template>
    <TooltipProvider :delay-duration="150">
        <Tooltip>
            <TooltipTrigger as-child>
                <!-- Focusable so keyboard users reach the name; the avatar already labels it for screen readers -->
                <span
                    tabindex="0"
                    class="focus-visible:outline-focus-ring inline-flex cursor-default rounded-full focus-visible:outline-2 focus-visible:outline-offset-2"
                >
                    <UserAvatar :name="name" :email="email" :size="size" />
                </span>
            </TooltipTrigger>
            <TooltipContent>{{ label }}</TooltipContent>
        </Tooltip>
    </TooltipProvider>
</template>
