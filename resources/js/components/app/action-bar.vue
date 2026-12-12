<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';

/**
 * The create actions below the header of the group, event and "Without groups" pages (F-03, F-10, F-29).
 *
 * Pages pass only the actions the person may use; the first one is primary.
 */
defineProps<{
    actions: {
        href: string;
        label: string;
        icon: Component;
        feature: string;
    }[];
}>();
</script>

<template>
    <div v-if="actions.length" class="flex flex-wrap gap-2.5">
        <Button
            v-for="(action, index) in actions"
            :key="action.href"
            as-child
            size="lg"
            :variant="index === 0 ? 'default' : 'outline'"
            class="h-(--control-height) px-4"
            :data-feature="action.feature"
        >
            <Link :href="action.href">
                <component :is="action.icon" aria-hidden="true" />
                {{ action.label }}
            </Link>
        </Button>
    </div>
</template>
