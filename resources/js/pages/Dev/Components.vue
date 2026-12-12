<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import type { Component } from 'vue';
import { toast } from 'vue-sonner';
import 'vue-sonner/style.css';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { useI18n } from '@/composables/use-i18n';

const { locale, setLocale } = useI18n();

const modules = import.meta.glob<{ default: Component }>('./sections/*.vue', {
    eager: true,
});

const byName = Object.fromEntries(
    Object.entries(modules).map(([path, module]) => [
        path.replace('./sections/', '').replace('.vue', ''),
        module.default,
    ]),
);

// The most used building blocks come first
const listed = [
    {
        label: 'Page structure',
        names: [
            'entity-header',
            'action-bar',
            'section-box',
            'danger-section',
            'form-page',
            'join-layout',
            'invalid-link',
            'app-shell',
        ],
    },
    {
        label: 'Rows',
        names: [
            'event-row',
            'poll-row',
            'list-row',
            'poll-status-badge',
            'member-row',
            'item-row',
        ],
    },
    {
        label: 'Dialogs',
        names: ['participants-dialog', 'share-dialog', 'item-form-dialog'],
    },
    {
        label: 'Lists, polls and comments',
        names: [
            'claim-controls',
            'attendance-day',
            'poll-grid',
            'option-calendar',
            'comment-thread',
            'notifications-panel',
        ],
    },
    {
        label: 'Forms',
        names: [
            'form-field',
            'choice-group',
            'date-picker',
            'time-picker',
            'invite-field',
            'login-form',
        ],
    },
    {
        label: 'Basics',
        names: [
            'button-and-tokens',
            'empty-state',
            'user-avatar',
            'avatar-stack',
            'date-block',
            'mark',
            'progress-bar',
        ],
    },
];

// A new section file shows up without being listed
const unlisted = Object.keys(byName).filter(
    (name) => !listed.some((group) => group.names.includes(name)),
);

const groups = unlisted.length
    ? [...listed, { label: 'Other', names: unlisted }]
    : listed;

const frames = [
    { label: 'Fluid', width: null },
    { label: '375', width: 375 },
    { label: '1280', width: 1280 },
] as const;

const frame = ref<number | null>(null);
const dark = ref(false);
const toc = ref<{ label: string; items: { id: string; label: string }[] }[]>(
    [],
);
const sectionsRoot = ref<HTMLElement | null>(null);

const frameStyle = computed(() =>
    frame.value === null ? {} : { width: `${frame.value}px`, maxWidth: '100%' },
);

// Only the toolbar's language buttons may write, every demo runs on sample data
let switchingLanguage = false;

const stopBlocking = router.on('before', (event) => {
    const { method, url } = event.detail.visit;

    if (method === 'get' || switchingLanguage) {
        return true;
    }

    toast.info(
        `Styleguide: ${method.toUpperCase()} ${url.pathname} was not sent`,
    );

    return false;
});

onUnmounted(stopBlocking);

function changeLocale(code: 'en' | 'de'): void {
    switchingLanguage = true;
    setLocale(code);
    switchingLanguage = false;
    document.documentElement.lang = code;
}

function toggleTheme(): void {
    dark.value = !dark.value;
    document.documentElement.classList.toggle('dark', dark.value);
}

onMounted(() => {
    document.documentElement.lang = locale.value;
    dark.value = document.documentElement.classList.contains('dark');
    // A section's first h2 is its own heading, later ones belong to the demo
    toc.value = groups.map((group) => ({
        label: group.label,
        items: group.names.flatMap((name) => {
            const heading = sectionsRoot.value?.querySelector<HTMLElement>(
                `[data-section="${name}"] h2[id]`,
            );

            return heading
                ? [{ id: heading.id, label: heading.textContent?.trim() ?? '' }]
                : [];
        }),
    }));
});
</script>

<template>
    <div class="bg-background text-foreground min-h-screen">
        <div class="content-width space-y-6 py-8">
            <h1 class="font-display text-4xl">Styleguide</h1>

            <div
                class="bg-card border-border flex flex-wrap items-center gap-3 rounded-2xl border p-3"
                role="toolbar"
                aria-label="Page tools"
            >
                <Button
                    type="button"
                    variant="outline"
                    :aria-pressed="dark"
                    @click="toggleTheme"
                >
                    {{ dark ? 'Dark' : 'Light' }}
                </Button>

                <div
                    class="flex items-center gap-1"
                    role="group"
                    aria-label="Language"
                >
                    <Button
                        type="button"
                        v-for="code in ['en', 'de'] as const"
                        :key="code"
                        :variant="locale === code ? 'default' : 'outline'"
                        :aria-pressed="locale === code"
                        @click="changeLocale(code)"
                    >
                        {{ code.toUpperCase() }}
                    </Button>
                </div>

                <div
                    class="flex items-center gap-1"
                    role="group"
                    aria-label="Viewport width"
                >
                    <Button
                        type="button"
                        v-for="option in frames"
                        :key="option.label"
                        :variant="
                            frame === option.width ? 'default' : 'outline'
                        "
                        :aria-pressed="frame === option.width"
                        @click="frame = option.width"
                    >
                        {{ option.label }}
                    </Button>
                </div>

                <p class="text-fg-muted text-sm">
                    The page is responsive; 375 and 1280 constrain the sections
                    wrapper only.
                </p>
            </div>

            <nav v-if="toc.length" aria-label="Sections">
                <dl
                    class="grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[max-content_1fr]"
                >
                    <template v-for="group in toc" :key="group.label">
                        <dt class="font-semibold">{{ group.label }}</dt>
                        <dd class="flex flex-wrap gap-x-4 gap-y-1 max-sm:mb-2">
                            <a
                                v-for="item in group.items"
                                :key="item.id"
                                :href="`#${item.id}`"
                                class="text-primary underline-offset-4 hover:underline"
                                >{{ item.label }}</a
                            >
                        </dd>
                    </template>
                </dl>
            </nav>

            <div
                ref="sectionsRoot"
                class="mx-auto space-y-16"
                :style="frameStyle"
            >
                <div
                    v-for="group in groups"
                    :key="group.label"
                    class="space-y-12"
                >
                    <p
                        class="border-border font-display border-b pb-2 text-3xl"
                    >
                        {{ group.label }}
                    </p>
                    <div
                        v-for="name in group.names"
                        :key="name"
                        :data-section="name"
                    >
                        <component :is="byName[name]" />
                    </div>
                </div>
            </div>
        </div>

        <Toaster position="bottom-center" />
        <!-- Last, so a title set by a demo such as InvalidLink does not win -->
        <Head title="Styleguide" />
    </div>
</template>
