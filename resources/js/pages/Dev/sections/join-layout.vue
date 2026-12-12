<script setup lang="ts">
import JoinLayout from '@/components/app/join-layout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="join-layout" class="text-xl">JoinLayout</h2>
        <p class="text-fg-muted">
            The join pages behind group, event and poll invite links: title,
            lede and details beside the box to join with.
        </p>
        <JoinLayout
            title="Join Brass band"
            lede="Anna Keller invited you to plan dates and bring lists together."
        >
            <p class="text-fg-muted">12 members</p>
            <template #form>
                <div class="flex flex-col gap-2">
                    <Label for="sg-join-email">Email</Label>
                    <Input id="sg-join-email" type="email" />
                </div>
                <Button type="button">Join group</Button>
            </template>
        </JoinLayout>
    </section>
</template>
