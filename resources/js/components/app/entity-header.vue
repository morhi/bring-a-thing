<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Users } from '@lucide/vue';
import type { Component } from 'vue';
import ChatButton from '@/components/app/chat-button.vue';
import DateBlock from '@/components/app/date-block.vue';
import type { InviteFriend } from '@/components/app/invite-field.vue';
import ShareDialog from '@/components/app/share-dialog.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/use-i18n';

/**
 * Header of the group, event, poll and list pages (F-03, F-08, F-10, F-13).
 *
 * The actions always come in the same order: chat, share, edit, the page's
 * main action (slot "main"), then leave or withdraw (slot "leave").
 */
withDefaults(
    defineProps<{
        title: string;
        back?: { href: string; label: string } | null;
        date?: { date: string; fixed: boolean } | null;
        // Only set when the viewer may open the parent
        parent?: { href: string; label: string; icon: Component } | null;
        // Without an href the name is plain text
        group?: { name: string; href: string | null } | null;
        organizer?: { name: string | null; label: string } | null;
        chat?: { unread: number; open: boolean } | null;
        share?: {
            id: string;
            url: string | null;
            createUrl: string;
            regenerateUrl: string;
            revokeUrl: string;
            hint: string;
            texts?: Record<string, string>;
            openLabel?: string;
            invite?: { url: string; friends: InviteFriend[] };
            feature: string;
        } | null;
        edit?: {
            href: string;
            label: string;
            icon: Component;
            // Number of things waiting behind the button, with its spoken form
            count?: number;
            countLabel?: string;
        } | null;
    }>(),
    {
        back: null,
        date: null,
        parent: null,
        group: null,
        organizer: null,
        chat: null,
        share: null,
        edit: null,
    },
);

defineEmits<{ toggleChat: [] }>();

const { t } = useI18n();

// Every header button shares one size and variant, also the ones the pages pass in
const action = {
    variant: 'outline',
    size: 'lg',
    class: 'h-(--control-height) px-4',
} as const;
</script>

<template>
    <header class="flex flex-col gap-[18px]">
        <Link
            v-if="back"
            :href="back.href"
            class="text-fg-muted hover:text-fg -my-0.5 inline-flex min-h-6 w-fit items-center gap-1.5 rounded-sm text-sm font-semibold no-underline"
        >
            <ArrowLeft class="size-4" aria-hidden="true" />
            {{ back.label }}
        </Link>
        <div class="flex flex-wrap items-start gap-x-5 gap-y-4">
            <DateBlock
                v-if="date"
                :date="date.date"
                :fixed="date.fixed"
                size="lg"
            />
            <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-2.5">
                <div
                    class="flex flex-wrap items-center gap-2 [&:not(:has(*))]:hidden"
                >
                    <slot name="badges" />
                </div>
                <h1 class="text-h1 break-words">{{ title }}</h1>
                <Link
                    v-if="parent"
                    :href="parent.href"
                    class="border-border text-fg-muted hover:border-primary hover:text-primary focus-visible:outline-focus-ring inline-flex w-fit max-w-full items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[13px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                    data-feature="F-12"
                >
                    <component
                        :is="parent.icon"
                        class="size-3.5 flex-none"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 break-words">{{ parent.label }}</span>
                </Link>
                <div
                    class="text-fg-muted flex flex-wrap items-center gap-x-[18px] gap-y-2 text-[15px] [&:not(:has(*))]:hidden"
                >
                    <slot name="meta" />
                    <template v-if="group">
                        <Link
                            v-if="group.href"
                            :href="group.href"
                            class="text-primary hover:text-primary-hover inline-flex min-h-6 min-w-0 items-center gap-1.5 rounded-sm font-semibold break-words underline decoration-1 underline-offset-[3px]"
                        >
                            <Users
                                class="size-4 flex-none"
                                aria-hidden="true"
                            />
                            {{ group.name }}
                        </Link>
                        <span
                            v-else
                            class="inline-flex min-h-6 min-w-0 items-center gap-1.5 font-semibold break-words"
                        >
                            <Users
                                class="size-4 flex-none"
                                aria-hidden="true"
                            />
                            {{ group.name }}
                        </span>
                    </template>
                    <span
                        v-if="organizer"
                        class="inline-flex min-h-6 min-w-0 items-center gap-1.5 break-words"
                    >
                        <UserAvatar :name="organizer.name" size="sm" />
                        {{ organizer.label }}
                    </span>
                </div>
                <slot name="description" />
            </div>
            <div
                class="flex w-full flex-col gap-2 min-[720px]:ml-auto min-[720px]:w-auto min-[720px]:items-end [&:not(:has(*))]:hidden"
            >
                <div
                    class="flex flex-wrap gap-2 min-[720px]:justify-end [&:not(:has(*))]:hidden"
                >
                    <ChatButton
                        v-if="chat"
                        :unread="chat.unread"
                        :open="chat.open"
                        v-bind="action"
                        @toggle="$emit('toggleChat')"
                    />
                    <ShareDialog
                        v-if="share"
                        :id="share.id"
                        :url="share.url"
                        :create-url="share.createUrl"
                        :regenerate-url="share.regenerateUrl"
                        :revoke-url="share.revokeUrl"
                        :hint="share.hint"
                        :texts="share.texts"
                        :open-label="share.openLabel"
                        :invite="share.invite"
                        :data-feature="share.feature"
                    />
                    <Button v-if="edit" as-child v-bind="action">
                        <Link :href="edit.href">
                            <component :is="edit.icon" aria-hidden="true" />
                            {{ edit.label }}
                            <template v-if="edit.count">
                                <span
                                    class="bg-primary text-primary-fg grid h-[18px] min-w-[18px] place-items-center rounded-full px-[5px] text-[11px] font-bold tabular-nums"
                                    aria-hidden="true"
                                    >{{ edit.count }}</span
                                >
                                <span class="sr-only">{{
                                    edit.countLabel
                                }}</span>
                            </template>
                        </Link>
                    </Button>
                    <slot name="main" :action="action" />
                    <slot name="leave" :action="action" />
                </div>
                <slot name="hint" />
            </div>
        </div>
        <slot />
    </header>
</template>
