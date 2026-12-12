import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import type { InviteSelection } from '@/components/app/invite-field.vue';
import { useI18n } from '@/composables/use-i18n';

/**
 * Send the people picked in an invite field to the given route (F-04, F-26, F-27).
 */
export function useInviteForm(url: () => string) {
    const { t } = useI18n();

    const invites = ref<InviteSelection[]>([]);
    const form = useForm({
        invites: [] as { email: string; name: string | null }[],
    });
    const error = computed(() => {
        const key = Object.keys(form.errors).find((name) =>
            name.startsWith('invites'),
        );

        return key ? (form.errors as Record<string, string>)[key] : null;
    });

    function send(): void {
        if (!invites.value.length) {
            return;
        }

        form.invites = invites.value.map((selection) => ({
            email: selection.email,
            name: selection.name ?? null,
        }));
        form.post(url(), {
            preserveScroll: true,
            onSuccess: () => {
                invites.value = [];
                form.reset();
            },
            // A rate limited request carries no validation errors and would open Inertia's error modal
            onHttpException: (response) => {
                if (response.status !== 429) {
                    return;
                }

                toast.error(t('invite.tooMany'), { duration: 6000 });

                return false;
            },
        });
    }

    return { invites, form, error, send };
}
