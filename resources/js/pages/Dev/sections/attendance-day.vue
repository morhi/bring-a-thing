<script setup lang="ts">
import AttendanceDay from '@/components/app/attendance-day.vue';

const variants = ['chip', 'line'] as const;
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="attendance-day" class="text-xl">AttendanceDay</h2>
        <p class="text-fg-muted">
            A linked attendance day, as a chip in the list head or as a line on
            an item. Without a link it is plain text.
        </p>
        <div
            class="bg-surface-raised text-fg flex flex-col gap-3 rounded-2xl p-5"
        >
            <div
                v-for="variant in variants"
                :key="variant"
                class="flex flex-wrap items-center gap-4"
            >
                <span class="text-fg-muted w-12 text-sm">{{ variant }}</span>
                <AttendanceDay
                    label="14 Nov 2026"
                    href="#attendance-day"
                    :variant="variant"
                />
                <AttendanceDay label="14 Nov 2026" :variant="variant" />
            </div>
        </div>
    </section>
</template>
