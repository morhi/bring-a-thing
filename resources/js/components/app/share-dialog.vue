<script setup lang="ts">
import { ExternalLink, Share2 } from '@lucide/vue';
import InviteField from '@/components/app/invite-field.vue';
import type { InviteFriend } from '@/components/app/invite-field.vue';
import LinkPanel from '@/components/app/link-panel.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useI18n } from '@/composables/use-i18n';
import { useInviteForm } from '@/composables/use-invite-form';

/**
 * Share button with its dialog for groups, events, polls and lists (F-04, F-19, F-26, F-27).
 *
 * Shows the link with "Copy" and lets whoever may manage it create,
 * regenerate and revoke it. The page decides who sees the button by
 * mounting this component only for those people. Events and polls also
 * mail the link to friends or email addresses from here.
 */
const props = withDefaults(
    defineProps<{
        // Unique per page, ties the field label and input together
        id: string;
        // Null when no link exists yet
        url: string | null;
        createUrl: string;
        regenerateUrl: string;
        revokeUrl: string;
        hint: string;
        // Overrides the invite link wording, for example for list share links
        texts?: Record<string, string>;
        // Wording of the action that opens the shared page, defaults to the join page
        openLabel?: string;
        // Shows the invite field, which posts to this url
        invite?: { url: string; friends: InviteFriend[] } | null;
    }>(),
    { texts: undefined, openLabel: undefined, invite: null },
);

const { t } = useI18n();
const {
    invites,
    form: inviteForm,
    error: inviteError,
    send: sendInvites,
} = useInviteForm(() => props.invite?.url ?? '');
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <Button
                type="button"
                variant="outline"
                size="lg"
                class="h-(--control-height) px-4"
            >
                <Share2 aria-hidden="true" />
                {{ t('share.button') }}
            </Button>
        </DialogTrigger>
        <DialogContent
            class="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg"
        >
            <DialogHeader>
                <DialogTitle>{{ t('share.dialogTitle') }}</DialogTitle>
                <DialogDescription v-if="!invite">{{ hint }}</DialogDescription>
            </DialogHeader>
            <InviteField
                v-if="invite"
                :id="`${id}-invite`"
                v-model="invites"
                :label="t('share.invite.label')"
                :hint="t('share.invite.hint')"
                :error="inviteError"
                :submit-label="t('group.invite.button')"
                :friends="invite.friends"
                :disabled="inviteForm.processing"
                @submit="sendInvites"
            />
            <div
                class="flex min-w-0 flex-col gap-3"
                :class="invite && 'border-border border-t pt-4'"
            >
                <!-- The hint is about the link, so it moves down to it when the invite field comes first -->
                <DialogDescription v-if="invite">{{ hint }}</DialogDescription>
                <LinkPanel
                    :id="id"
                    :url="url"
                    :create-url="createUrl"
                    :regenerate-url="regenerateUrl"
                    :revoke-url="revokeUrl"
                    :texts="texts"
                >
                    <template #actions>
                        <Button as-child variant="ghost" size="lg">
                            <a
                                :href="url ?? undefined"
                                target="_blank"
                                rel="noopener"
                            >
                                <ExternalLink aria-hidden="true" />
                                {{
                                    openLabel ??
                                    t('groupSettings.link.openJoinPage')
                                }}
                            </a>
                        </Button>
                    </template>
                </LinkPanel>
            </div>
        </DialogContent>
    </Dialog>
</template>
