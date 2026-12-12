<script setup lang="ts">
import InvalidLink from '@/components/app/invalid-link.vue';
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="invalid-link" class="text-xl">InvalidLink</h2>
        <p class="text-fg-muted">
            An unknown, revoked or replaced invite or share link. The button
            leads to the dashboard, or to the start page for guests.
        </p>
        <div class="box p-5">
            <InvalidLink
                text="Ask the person who invited you for a new link."
            />
        </div>
    </section>
</template>
