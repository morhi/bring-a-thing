<script setup lang="ts">
import ShareDialog from '@/components/app/share-dialog.vue';

const urls = {
    createUrl: '/dev/components/sample/link',
    regenerateUrl: '/dev/components/sample/link/regenerate',
    revokeUrl: '/dev/components/sample/link/revoke',
};
const url = 'https://example.com/join/styleguide-sample';
const invite = {
    url: '/dev/components/sample/invites',
    friends: [
        { id: -1, name: 'Anna Keller', email: 'anna@example.com' },
        { id: -2, name: null, email: 'carla@example.com' },
    ],
};
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="share-dialog" class="text-xl">ShareDialog</h2>
        <p class="text-fg-muted">
            In order: with a link (groups and lists), without a link yet, and
            with the invite field (events and polls).
        </p>
        <div class="flex flex-wrap gap-3">
            <ShareDialog
                id="sg-share-link"
                :url="url"
                v-bind="urls"
                hint="Anyone with the link can join."
            />
            <ShareDialog
                id="sg-share-none"
                :url="null"
                v-bind="urls"
                hint="Anyone with the link can join."
            />
            <ShareDialog
                id="sg-share-invite"
                :url="url"
                v-bind="urls"
                hint="Anyone with the link can join."
                :invite="invite"
            />
        </div>
    </section>
</template>
