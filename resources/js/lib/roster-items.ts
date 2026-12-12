import {
    dateLocale,
    dayOf,
    formatDate,
    localDay,
    timeOf,
} from '@/components/app/poll/dates';
import type { Locale } from '@/lib/i18n';
import { t } from '@/lib/i18n';

export type ItemDateGroup = {
    key: string;
    label: string;
    items: App.Data.RosterItemData[];
};

/**
 * Group the items by their effective date (F-14).
 *
 * Only splits when at least one item carries its own date; undated items go last.
 */
export function groupItemsByDate(
    items: App.Data.RosterItemData[],
    language: Locale,
): ItemDateGroup[] {
    if (!items.some((item) => item.date !== null)) {
        return [{ key: 'all', label: '', items }];
    }

    const byDate = new Map<string, App.Data.RosterItemData[]>();

    for (const item of items) {
        const key = item.effective_date ?? '';

        byDate.set(key, [...(byDate.get(key) ?? []), item]);
    }

    return [...byDate.entries()]
        .sort(([a], [b]) => (a === '' ? 1 : b === '' ? -1 : a.localeCompare(b)))
        .map(([key, entries]) => ({
            key: key || 'none',
            label: key
                ? formatDate(key, language, {
                      weekday: 'long',
                      day: 'numeric',
                      month: 'long',
                      year: 'numeric',
                  })
                : t('list.items.noDate'),
            items: entries,
        }));
}

export function formatAmount(
    value: number,
    unit: string | null,
    language: Locale,
): string {
    const number = value.toLocaleString(dateLocale(language));

    return unit ? `${number} ${unit}` : number;
}

/**
 * Name the distance to a future date: today, tomorrow or in n days.
 */
export function relativeDay(date: string): string {
    const [year, month, day] = date.split('-').map(Number);
    // Today counts in the viewer's zone, the same zone the date itself was derived in
    const [todayYear, todayMonth, todayDay] = localDay(new Date().toISOString())
        .split('-')
        .map(Number);
    const days = Math.round(
        (Date.UTC(year, month - 1, day) -
            Date.UTC(todayYear, todayMonth - 1, todayDay)) /
            86_400_000,
    );

    if (days <= 0) {
        return t('common.today');
    }

    if (days === 1) {
        return t('common.tomorrow');
    }

    return t('common.inDays', { n: days });
}

export function itemFields(
    item: App.Data.RosterItemData,
    fields: App.Data.CustomFieldData[],
): { name: string; value: string }[] {
    return fields.flatMap((field) => {
        const value = item.custom_field_values.find(
            (entry) => entry.custom_field_id === field.id,
        )?.value;

        return value ? [{ name: field.name, value }] : [];
    });
}

/**
 * Label one attendance day: weekday and date, then time and label of a slot (F-18).
 */
export function attendanceDayLabel(
    day: {
        date: string | null;
        starts_at: string | null;
        label: string | null;
    },
    language: Locale,
): string {
    const shownDay = dayOf(day);
    const date = shownDay
        ? formatDate(shownDay, language, {
              weekday: 'short',
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : null;
    const parts = [date, timeOf(day.starts_at), day.label].filter(
        (part): part is string => !!part,
    );

    return parts.join(', ');
}

/**
 * Name the item's own attendance day, unless it is the list's day, which the list head shows (F-18).
 */
export function ownAttendanceDay(
    item: App.Data.RosterItemData,
    listDay: App.Data.AttendanceDayData | null,
    language: Locale,
): { label: string; day: App.Data.AttendanceDayData } | null {
    const day = item.attendance_day;

    if (!day || day.option_id === listDay?.option_id) {
        return null;
    }

    return { label: attendanceDayLabel(day, language), day };
}

/**
 * Say why a claim for the person needs "Claim anyway" (F-18); a null name addresses the viewer.
 */
export function attendanceWarning(
    day: App.Data.AttendanceDayData | null,
    personId: number | null,
    name: string | null,
    language: Locale,
): string | null {
    if (
        !day ||
        personId === null ||
        day.available_user_ids.includes(personId)
    ) {
        return null;
    }

    const date = attendanceDayLabel(
        { date: dayOf(day), starts_at: null, label: null },
        language,
    );
    const said = day.unavailable_user_ids.includes(personId);

    if (name === null) {
        return said
            ? t('list.attendance.youNo', { date })
            : t('list.attendance.youNone', { date });
    }

    return said
        ? t('list.attendance.otherNo', { name, date })
        : t('list.attendance.otherNone', { name, date });
}
