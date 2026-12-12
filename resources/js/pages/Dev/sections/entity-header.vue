<script setup lang="ts">
import { CalendarDays, LogOut, Pencil, Settings } from '@lucide/vue';
import { toast } from 'vue-sonner';
import EntityHeader from '@/components/app/entity-header.vue';
import PollStatusBadge from '@/components/app/poll-status-badge.vue';
import { Button } from '@/components/ui/button';

const share = {
    url: 'https://example.com/join/styleguide-sample',
    createUrl: '/dev/components/sample/link',
    regenerateUrl: '/dev/components/sample/link/regenerate',
    revokeUrl: '/dev/components/sample/link/revoke',
    hint: 'Anyone with the link can join.',
    feature: 'F-26',
};

function notify(action: string): void {
    toast.info(`Styleguide: ${action} clicked`);
}
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="entity-header" class="text-xl">EntityHeader</h2>
        <p class="text-fg-muted">
            Header of the group, event, poll and list pages. The actions always
            come in the same order: chat, share, edit, main action, leave. In
            order: everything an event organizer sees, a fixed poll, and the
            bare minimum.
        </p>
        <div class="bg-ground text-fg flex flex-col gap-8 rounded-2xl p-5">
            <EntityHeader
                title="Summer concert"
                :back="{ href: '#entity-header', label: 'Back to Brass band' }"
                :date="{ date: '2027-06-19', fixed: true }"
                :parent="{
                    href: '#entity-header',
                    label: 'Part of Concert weekend',
                    icon: CalendarDays,
                }"
                :group="{ name: 'Brass band', href: '#entity-header' }"
                :organizer="{
                    name: 'Anna Keller',
                    label: 'Organized by Anna Keller',
                }"
                :chat="{ unread: 3, open: false }"
                :share="{ ...share, id: 'sg-header-share' }"
                :edit="{
                    href: '#entity-header',
                    label: 'Edit',
                    icon: Pencil,
                    count: 2,
                    countLabel: '2 requests waiting',
                }"
                @toggle-chat="notify('chat')"
            >
                <template #meta><span>19:00, Town hall</span></template>
                <template #description>
                    <p class="max-w-[60ch]">
                        Doors open at 18:30. Bring a folding chair.
                    </p>
                </template>
                <template #main="{ action }">
                    <Button
                        type="button"
                        v-bind="action"
                        @click="notify('main action')"
                    >
                        <CalendarDays aria-hidden="true" />
                        Add to calendar
                    </Button>
                </template>
                <template #leave="{ action }">
                    <Button
                        type="button"
                        v-bind="action"
                        @click="notify('leave')"
                    >
                        <LogOut aria-hidden="true" />
                        Withdraw
                    </Button>
                </template>
                <template #hint>
                    <p class="text-fg-muted text-sm">You accepted.</p>
                </template>
            </EntityHeader>

            <EntityHeader
                title="Rehearsal weekend with the whole extended choir including guests and a very long name"
                :group="{ name: 'Choir', href: null }"
                :edit="{
                    href: '#entity-header',
                    label: 'Settings',
                    icon: Settings,
                }"
            >
                <template #badges>
                    <PollStatusBadge closed fixed />
                </template>
            </EntityHeader>

            <EntityHeader title="Buffet" />
        </div>
    </section>
</template>
