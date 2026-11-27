import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { useI18n } from '@/composables/use-i18n';

/**
 * Saves a role line and shows a toast when that fails.
 */
export function useRoleSaving(): (
    url: string,
    role: string,
    done: () => void,
) => void {
    const { t } = useI18n();

    function showRequestFailure(): false {
        toast.error(t('group.requestFailed'));

        return false;
    }

    return (url, role, done) => {
        router.put(
            url,
            { role },
            {
                // Leaving one line often starts the next request, which must not cancel this one
                async: true,
                only: ['page'],
                preserveScroll: true,
                preserveState: true,
                onError: (errors) =>
                    toast.error(
                        Object.values(errors)[0] ?? t('group.requestFailed'),
                    ),
                onHttpException: showRequestFailure,
                onNetworkError: showRequestFailure,
                onFinish: done,
            },
        );
    };
}
