<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarPlus,
    KeyRoundIcon,
    LogOutIcon,
    MailIcon,
    Trash2Icon,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy as disableCalendarFeed,
    store as enableCalendarFeed,
    update as regenerateCalendarFeed,
} from '@/actions/App/Http/Controllers/CalendarFeedSettingsController';
import {
    addEmail,
    updatePassword,
    updateProfile,
    updateTimezone,
} from '@/actions/App/Http/Controllers/SettingsController';
import ChoiceGroup from '@/components/app/choice-group.vue';
import type { ChoiceOption } from '@/components/app/choice-group.vue';
import FormField from '@/components/app/form-field.vue';
import LinkPanel from '@/components/app/link-panel.vue';
import SectionBox from '@/components/app/section-box.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { useI18n } from '@/composables/use-i18n';
import {
    isPasskeyCancelled,
    isPasskeyDuplicate,
    registerPasskey,
    supportsPasskeys,
} from '@/composables/use-passkeys';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Locale } from '@/lib/i18n';
import { dashboard, logout } from '@/routes';
import { destroy as destroyPasskey } from '@/routes/passkey';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    settings: App.Data.SettingsData;
}>();

const { t, locale, setLocale } = useI18n();

const profileForm = useForm({ name: props.settings.name ?? '' });
const timezoneForm = useForm({ timezone: props.settings.timezone ?? '' });
const timezoneSearch = ref('');
const emailForm = useForm({ email: props.settings.pending_email ?? '' });
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const passkeyForm = useForm({ name: '' });
const passkeySupported = supportsPasskeys();
const savingPasskey = ref(false);
const removingPasskey = ref<App.Data.PasskeyData | null>(null);
const removeOpen = ref(false);

// A name-only joiner has no email yet and adds one through a confirmation link (F-01)
const hasEmail = computed(() => props.settings.email !== null);

// Calendar apps subscribe through the webcal scheme, so swap it in for the https link
const calendarSubscribeUrl = computed(
    () =>
        props.settings.calendar_feed_url?.replace(
            /^https?:\/\//,
            'webcal://',
        ) ?? null,
);

const languageOptions = computed<ChoiceOption[]>(() =>
    props.settings.languages.map((language) => ({
        value: language,
        title: t(`settings.language.${language}`),
        hint: t(`settings.language.${language}Hint`),
    })),
);

// The chosen zone stays listed while filtering, so the select never loses its value
const filteredTimezones = computed(() => {
    const needle = timezoneSearch.value
        .trim()
        .toLowerCase()
        .replaceAll(' ', '_');

    return props.settings.timezones.filter(
        (zone) =>
            zone === timezoneForm.timezone ||
            zone.toLowerCase().includes(needle),
    );
});

const inputClass =
    'bg-control border-control-border hover:border-fg-soft focus-visible:border-primary-ring placeholder:text-fg-soft h-(--control-height) max-w-(--field-max-width) rounded-(--control-radius) px-3.5 text-[15px]';
const bodyClass = 'flex min-w-0 flex-col gap-(--space-stack)';
const buttonClass = 'h-(--control-height) px-4';

function saveProfile(): void {
    profileForm.patch(updateProfile.url(), { preserveScroll: true });
}

function saveTimezone(): void {
    timezoneForm.patch(updateTimezone.url(), { preserveScroll: true });
}

function sendEmailConfirmation(): void {
    emailForm.patch(addEmail.url(), { preserveScroll: true });
}

function savePassword(): void {
    passwordForm.patch(updatePassword.url(), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('password', 'password_confirmation'),
    });
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat(locale.value, {
        dateStyle: 'medium',
    }).format(new Date(value));
}

async function addPasskey(): Promise<void> {
    passkeyForm.clearErrors();

    if (passkeyForm.name.trim() === '') {
        passkeyForm.setError('name', t('settings.passkeys.nameRequired'));

        return;
    }

    savingPasskey.value = true;

    try {
        await registerPasskey(passkeyForm.name.trim());
        passkeyForm.reset();
        toast.success(t('settings.passkeys.added'), { duration: 4000 });
        router.reload({ only: ['settings'] });
    } catch (error) {
        if (isPasskeyCancelled(error)) {
            toast.info(t('settings.passkeys.cancelled'), { duration: 6000 });

            return;
        }

        toast.error(
            isPasskeyDuplicate(error)
                ? t('settings.passkeys.alreadyRegistered')
                : error instanceof Error && error.message
                  ? error.message
                  : t('settings.passkeys.failed'),
            { duration: 6000 },
        );
    } finally {
        savingPasskey.value = false;
    }
}

function confirmRemovePasskey(passkey: App.Data.PasskeyData): void {
    removingPasskey.value = passkey;
    removeOpen.value = true;
}

function removePasskey(): void {
    if (!removingPasskey.value) {
        return;
    }

    router.delete(destroyPasskey(removingPasskey.value.id).url, {
        preserveScroll: true,
    });
}

function chooseLanguage(value: unknown): void {
    if (
        typeof value !== 'string' ||
        !props.settings.languages.includes(value as Locale)
    ) {
        return;
    }

    setLocale(value as Locale);
}

function logOut(): void {
    router.post(logout().url);
}
</script>

<template>
    <Head :title="t('settings.title')" />

    <div class="flex flex-col gap-10">
        <header class="flex flex-col gap-2.5">
            <Link
                :href="dashboard().url"
                class="text-fg-muted hover:text-fg -mt-0.5 mb-1 inline-flex min-h-6 w-fit items-center gap-1.5 rounded-sm text-sm font-semibold no-underline"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                {{ t('nav.backToDashboard') }}
            </Link>
            <h1 class="text-h1">{{ t('settings.title') }}</h1>
            <p class="text-fg-muted max-w-[60ch]">{{ t('settings.lede') }}</p>
        </header>

        <SectionBox
            id="settings-account-title"
            :title="t('settings.account')"
            data-feature="F-02"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{ t('settings.account.text') }}
            </p>

            <div :class="bodyClass">
                <div class="flex items-center gap-3.5 pb-1">
                    <UserAvatar
                        :name="settings.name"
                        :email="settings.email"
                        size="lg"
                    />
                    <span class="flex min-w-0 flex-col gap-px">
                        <span class="font-semibold">{{
                            settings.name || t('common.noName')
                        }}</span>
                        <span
                            class="text-fg-soft text-sm [overflow-wrap:anywhere]"
                            >{{
                                settings.email ?? t('settings.email.none')
                            }}</span
                        >
                    </span>
                </div>

                <form
                    class="flex flex-col gap-(--space-stack)"
                    novalidate
                    @submit.prevent="saveProfile"
                >
                    <FormField
                        :label="t('settings.name')"
                        control="settings-name"
                        required
                        :error="profileForm.errors.name"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="profileForm.name"
                                autocomplete="name"
                                required
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                                :class="inputClass"
                            />
                        </template>
                    </FormField>
                    <div>
                        <Button
                            type="submit"
                            size="lg"
                            :class="buttonClass"
                            :disabled="profileForm.processing"
                        >
                            {{ t('settings.save') }}
                        </Button>
                    </div>
                </form>

                <FormField
                    v-if="hasEmail"
                    :label="t('settings.email')"
                    control="settings-email"
                    :hint="t('settings.emailHint')"
                >
                    <template #default="{ id, describedBy }">
                        <Input
                            :id="id"
                            :model-value="settings.email ?? ''"
                            type="email"
                            readonly
                            :aria-describedby="describedBy"
                            :class="[
                                inputClass,
                                'bg-surface-muted text-fg-muted',
                            ]"
                        />
                    </template>
                </FormField>

                <form
                    v-else
                    class="border-border flex flex-col gap-(--space-stack) border-t pt-5"
                    novalidate
                    data-feature="F-01"
                    @submit.prevent="sendEmailConfirmation"
                >
                    <div
                        class="bg-surface-muted flex gap-3 rounded-xl p-4 text-sm"
                        role="note"
                    >
                        <MailIcon
                            class="text-primary mt-0.5 size-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span>
                            <b>{{ t('settings.email.addHint') }}</b>
                            <br />
                            {{ t('settings.email.addText') }}
                        </span>
                    </div>

                    <div
                        v-if="settings.pending_email"
                        class="bg-primary-soft text-primary-soft-fg flex flex-col gap-1 rounded-xl p-4 text-sm"
                        role="status"
                    >
                        <strong>{{ t('settings.email.pending') }}</strong>
                        <span class="[overflow-wrap:anywhere]">{{
                            t('settings.email.pendingText', {
                                email: settings.pending_email,
                            })
                        }}</span>
                    </div>

                    <FormField
                        :label="t('settings.email')"
                        control="settings-add-email"
                        required
                        :hint="t('settings.email.fieldHint')"
                        :error="emailForm.errors.email"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model.trim="emailForm.email"
                                type="email"
                                autocomplete="email"
                                placeholder="name@example.com"
                                required
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                                :class="[inputClass, 'scroll-mt-32']"
                            />
                        </template>
                    </FormField>
                    <div>
                        <Button
                            type="submit"
                            size="lg"
                            :class="buttonClass"
                            :disabled="emailForm.processing"
                        >
                            <MailIcon aria-hidden="true" />
                            {{ t('settings.email.send') }}
                        </Button>
                    </div>
                </form>
            </div>
        </SectionBox>

        <SectionBox
            id="settings-password-title"
            :title="t('settings.password')"
            data-feature="F-02"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{
                    settings.has_password
                        ? t('settings.password.textSet')
                        : t('settings.password.textNone')
                }}
            </p>

            <form :class="bodyClass" novalidate @submit.prevent="savePassword">
                <FormField
                    v-if="settings.has_password"
                    :label="t('settings.password.current')"
                    control="settings-password-current"
                    required
                    :error="passwordForm.errors.current_password"
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Input
                            :id="id"
                            v-model="passwordForm.current_password"
                            type="password"
                            autocomplete="current-password"
                            required
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                            :class="inputClass"
                        />
                    </template>
                </FormField>
                <FormField
                    :label="t('settings.password.new')"
                    control="settings-password-new"
                    required
                    :hint="
                        t('settings.password.hint', {
                            n: settings.password_min_length,
                        })
                    "
                    :error="passwordForm.errors.password"
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Input
                            :id="id"
                            v-model="passwordForm.password"
                            type="password"
                            autocomplete="new-password"
                            required
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                            :class="inputClass"
                        />
                    </template>
                </FormField>
                <FormField
                    :label="t('settings.password.repeat')"
                    control="settings-password-repeat"
                    required
                >
                    <template #default="{ id, describedBy }">
                        <Input
                            :id="id"
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            :aria-describedby="describedBy"
                            :class="inputClass"
                        />
                    </template>
                </FormField>
                <div>
                    <Button
                        type="submit"
                        variant="secondary"
                        size="lg"
                        :class="buttonClass"
                        :disabled="passwordForm.processing"
                    >
                        {{
                            settings.has_password
                                ? t('settings.password.change')
                                : t('settings.password.set')
                        }}
                    </Button>
                </div>
            </form>
        </SectionBox>

        <SectionBox
            id="settings-passkeys-title"
            :title="t('settings.passkeys')"
            data-feature="F-02"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{ t('settings.passkeys.text') }}
            </p>

            <div :class="bodyClass">
                <p
                    v-if="settings.passkeys.length === 0"
                    class="text-fg-muted text-[15px]"
                >
                    {{ t('settings.passkeys.empty') }}
                </p>

                <ul v-else class="flex flex-col gap-3">
                    <li
                        v-for="passkey in settings.passkeys"
                        :key="passkey.id"
                        class="border-border flex items-center gap-3.5 rounded-xl border p-3.5"
                    >
                        <KeyRoundIcon
                            class="text-primary size-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="flex min-w-0 flex-1 flex-col gap-px">
                            <span
                                class="font-semibold [overflow-wrap:anywhere]"
                                >{{ passkey.name }}</span
                            >
                            <span class="text-fg-soft text-sm">
                                {{
                                    t('settings.passkeys.created', {
                                        date: formatDate(passkey.created_at),
                                    })
                                }}
                                ·
                                {{
                                    passkey.last_used_at
                                        ? t('settings.passkeys.lastUsed', {
                                              date: formatDate(
                                                  passkey.last_used_at,
                                              ),
                                          })
                                        : t('settings.passkeys.neverUsed')
                                }}
                            </span>
                        </span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            :aria-label="t('settings.passkeys.remove')"
                            @click="confirmRemovePasskey(passkey)"
                        >
                            <Trash2Icon aria-hidden="true" />
                        </Button>
                    </li>
                </ul>

                <p
                    v-if="!passkeySupported"
                    class="text-fg-muted text-sm"
                    role="note"
                >
                    {{ t('settings.passkeys.unsupported') }}
                </p>

                <form
                    v-else
                    class="border-border flex flex-col gap-(--space-stack) border-t pt-5"
                    novalidate
                    @submit.prevent="addPasskey"
                >
                    <FormField
                        :label="t('settings.passkeys.name')"
                        control="settings-passkey-name"
                        required
                        :hint="t('settings.passkeys.nameHint')"
                        :error="passkeyForm.errors.name"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="passkeyForm.name"
                                autocomplete="off"
                                required
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid || undefined"
                                :class="inputClass"
                            />
                        </template>
                    </FormField>
                    <div>
                        <Button
                            type="submit"
                            variant="secondary"
                            size="lg"
                            :class="buttonClass"
                            :disabled="savingPasskey"
                        >
                            <KeyRoundIcon aria-hidden="true" />
                            {{ t('settings.passkeys.add') }}
                        </Button>
                    </div>
                </form>
            </div>
        </SectionBox>

        <SectionBox
            id="settings-calendar-title"
            :title="t('settings.calendar')"
            data-feature="F-34"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{ t('settings.calendar.text') }}
            </p>

            <LinkPanel
                id="settings-calendar"
                :url="settings.calendar_feed_url"
                :create-url="enableCalendarFeed.url()"
                :regenerate-url="regenerateCalendarFeed.url()"
                regenerate-method="put"
                :revoke-url="disableCalendarFeed.url()"
                :texts="{
                    none: t('settings.calendar.none'),
                    create: t('settings.calendar.create'),
                    revoke: t('settings.calendar.revoke'),
                    revokeTitle: t('settings.calendar.revokeTitle'),
                    revokeText: t('settings.calendar.revokeText'),
                    regenerateTitle: t('settings.calendar.regenerateTitle'),
                    regenerateText: t('settings.calendar.regenerateText'),
                }"
            >
                <template #actions>
                    <Button
                        v-if="calendarSubscribeUrl"
                        as-child
                        variant="ghost"
                        size="lg"
                    >
                        <a :href="calendarSubscribeUrl">
                            <CalendarPlus aria-hidden="true" />
                            {{ t('settings.calendar.subscribe') }}
                        </a>
                    </Button>
                </template>
            </LinkPanel>
        </SectionBox>

        <SectionBox
            id="settings-language-title"
            :title="t('settings.language')"
            data-feature="F-24"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{ t('settings.language.text') }}
            </p>

            <div :class="bodyClass">
                <FormField
                    :label="t('settings.language.label')"
                    control="settings-language"
                    group
                    :hint="t('settings.language.note')"
                >
                    <ChoiceGroup
                        :model-value="locale"
                        name="settings-language"
                        :options="languageOptions"
                        @update:model-value="chooseLanguage"
                    />
                </FormField>
            </div>
        </SectionBox>

        <SectionBox
            id="settings-timezone-title"
            :title="t('settings.timezone')"
            data-feature="F-02"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{ t('settings.timezone.text') }}
            </p>

            <form :class="bodyClass" novalidate @submit.prevent="saveTimezone">
                <FormField
                    :label="t('settings.timezone.search')"
                    control="settings-timezone-search"
                    :hint="t('settings.timezone.searchHint')"
                >
                    <template #default="{ id, describedBy }">
                        <Input
                            :id="id"
                            v-model="timezoneSearch"
                            type="search"
                            autocomplete="off"
                            :aria-describedby="describedBy"
                            :class="inputClass"
                        />
                    </template>
                </FormField>
                <FormField
                    :label="t('settings.timezone.label')"
                    control="settings-timezone"
                    :hint="
                        filteredTimezones.length === 0
                            ? t('settings.timezone.none')
                            : t('settings.timezone.hint')
                    "
                    :error="timezoneForm.errors.timezone"
                >
                    <template #default="{ id, describedBy, invalid }">
                        <NativeSelect
                            :id="id"
                            v-model="timezoneForm.timezone"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid || undefined"
                            class="[&_select]:bg-control dark:[&_select]:bg-input/30 [&_select]:border-control-border [&_select]:hover:border-fg-soft [&_select]:focus-visible:border-primary-ring w-full max-w-(--field-max-width) [&_select]:h-(--control-height) [&_select]:rounded-(--control-radius) [&_select]:px-3.5 [&_select]:text-[15px] md:[&_select]:text-sm"
                        >
                            <NativeSelectOption
                                v-for="zone in filteredTimezones"
                                :key="zone"
                                :value="zone"
                            >
                                {{ zone }}
                            </NativeSelectOption>
                        </NativeSelect>
                    </template>
                </FormField>
                <div>
                    <Button
                        type="submit"
                        size="lg"
                        :class="buttonClass"
                        :disabled="
                            timezoneForm.processing ||
                            timezoneForm.timezone === ''
                        "
                    >
                        {{ t('settings.save') }}
                    </Button>
                </div>
            </form>
        </SectionBox>

        <SectionBox
            id="settings-logout-title"
            :title="t('settings.logout')"
            data-feature="F-02"
        >
            <p class="text-fg-muted max-w-[60ch] text-[15px]">
                {{ t('settings.logout.text') }}
            </p>

            <div :class="bodyClass">
                <div>
                    <Button
                        type="button"
                        variant="secondary"
                        size="lg"
                        :class="buttonClass"
                        @click="logOut"
                    >
                        <LogOutIcon aria-hidden="true" />
                        {{ t('nav.logout') }}
                    </Button>
                </div>
            </div>
        </SectionBox>

        <AlertDialog v-model:open="removeOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{{
                        t('settings.passkeys.removeTitle', {
                            name: removingPasskey?.name ?? '',
                        })
                    }}</AlertDialogTitle>
                    <AlertDialogDescription>{{
                        t('settings.passkeys.removeText')
                    }}</AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>{{
                        t('dialog.cancel')
                    }}</AlertDialogCancel>
                    <AlertDialogAction
                        variant="destructive"
                        @click="removePasskey"
                        >{{ t('settings.passkeys.remove') }}</AlertDialogAction
                    >
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </div>
</template>
