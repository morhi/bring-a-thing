<script setup lang="ts">
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/**
 * Show one poll toolbar button that may switch a table mode on and off (F-06, F-09).
 */
withDefaults(
    defineProps<{
        icon: Component;
        label: string;
        active?: boolean;
        disabled?: boolean;
        // Plain actions such as "Mark as done" leave aria-pressed out, as they are no mode
        toggle?: boolean;
    }>(),
    { active: false, disabled: false, toggle: true },
);
</script>

<template>
    <!-- Disabled buttons keep pointer events so the not-allowed cursor shows, and keep their resting colours on hover -->
    <Button
        type="button"
        :variant="active ? 'default' : 'outline'"
        size="sm"
        :class="
            cn(
                'h-[38px] self-center px-3.5 text-[13px] font-semibold disabled:pointer-events-auto disabled:cursor-not-allowed max-sm:w-full',
                !active &&
                    'disabled:hover:border-border-strong disabled:hover:bg-surface-raised',
            )
        "
        :aria-pressed="toggle ? active : undefined"
        :disabled="disabled"
    >
        <component :is="icon" class="size-4" aria-hidden="true" />
        {{ label }}
    </Button>
</template>
