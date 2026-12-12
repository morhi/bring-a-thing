<script setup lang="ts">
import { toast } from 'vue-sonner';
import MemberRow from '@/components/app/member-row.vue';
import RemovePersonButton from '@/components/app/remove-person-button.vue';

const members: {
    member: App.Data.GroupMemberData;
    isOwn: boolean;
    roleLabel: string | null;
}[] = [
    {
        member: {
            id: -1,
            name: 'Maurice Hildebrandt',
            email: 'maurice@example.com',
            role: 'owner',
            is_pending: false,
            joined_via_link: false,
        },
        isOwn: true,
        roleLabel: 'Owner',
    },
    {
        member: {
            id: -2,
            name: 'Anna Keller',
            email: 'anna@example.com',
            role: 'member',
            is_pending: false,
            joined_via_link: true,
        },
        isOwn: false,
        roleLabel: null,
    },
    {
        member: {
            id: -3,
            name: null,
            email: 'dominik.alexander.schwarzenbach-oberholzer@example.com',
            role: 'member',
            is_pending: true,
            joined_via_link: false,
        },
        isOwn: false,
        roleLabel: null,
    },
    {
        // Members without the right to see addresses get none
        member: {
            id: -4,
            name: 'Ben Carter',
            email: null,
            role: 'admin',
            is_pending: false,
            joined_via_link: false,
        },
        isOwn: false,
        roleLabel: 'Admin',
    },
];

// Pages confirm before removing (F-04); the row and the button only report the click
function remove(name: string): void {
    toast.info(`Styleguide: remove ${name} clicked`);
}
</script>

<template>
    <section class="flex flex-col gap-4">
        <h2 id="member-row" class="text-xl">
            MemberRow and RemovePersonButton
        </h2>
        <p class="text-fg-muted">
            One group member with role, pending and joined-via-link badges. The
            remove button is the one way to remove a member, participant or
            friend; its label names the person.
        </p>
        <div class="bg-surface-raised text-fg rounded-2xl p-5">
            <ul class="flex flex-col">
                <MemberRow
                    v-for="entry in members"
                    :key="entry.member.id"
                    v-bind="entry"
                >
                    <RemovePersonButton
                        v-if="!entry.isOwn"
                        :label="`Remove ${entry.member.name ?? entry.member.email}`"
                        @click="
                            remove(
                                entry.member.name ?? entry.member.email ?? '',
                            )
                        "
                    />
                </MemberRow>
            </ul>
        </div>
    </section>
</template>
