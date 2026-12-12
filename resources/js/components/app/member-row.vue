<script setup lang="ts">
import UserAvatar from '@/components/app/user-avatar.vue';
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/use-i18n';

/**
 * Show one group member on the group page and in the group settings (F-03, F-04).
 */
defineProps<{
    member: App.Data.GroupMemberData;
    isOwn: boolean;
    // The settings show the role in their own control instead of a badge
    roleLabel?: string | null;
}>();

const { t } = useI18n();
</script>

<template>
    <li class="flex flex-wrap items-center gap-3 py-2">
        <UserAvatar :name="member.name" :email="member.email" />
        <span class="flex min-w-0 flex-[1_1_160px] flex-col">
            <span
                class="flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold"
            >
                <span v-if="member.name" class="break-words">{{
                    member.name
                }}</span>
                <span v-else class="text-fg-soft font-normal">{{
                    t('common.noName')
                }}</span>
                <span v-if="isOwn" class="text-fg-soft text-sm font-normal"
                    >({{ t('group.member.you') }})</span
                >
                <Badge v-if="roleLabel" class="bg-primary-soft text-primary">{{
                    roleLabel
                }}</Badge>
                <Badge
                    v-if="member.is_pending"
                    class="bg-warning-soft text-warning"
                    >{{ t('group.member.pending') }}</Badge
                >
                <Badge
                    v-if="member.joined_via_link"
                    class="bg-info-soft text-info"
                    data-feature="F-04"
                    >{{ t('group.member.viaLink') }}</Badge
                >
            </span>
            <span
                v-if="member.email"
                class="text-fg-soft text-[13px] [overflow-wrap:anywhere]"
                >{{ member.email }}</span
            >
        </span>
        <span
            v-if="$slots.default"
            class="ml-auto flex flex-wrap items-center gap-2"
        >
            <slot />
        </span>
    </li>
</template>
