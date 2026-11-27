import { formatDate } from '@/components/app/poll/dates';
import type { Locale } from '@/lib/i18n';

/**
 * Format a short weekday without the German period, as in the poll headers.
 */
export function shortWeekday(value: string, language: Locale): string {
    return formatDate(value, language, { weekday: 'short' }).replace('.', '');
}
