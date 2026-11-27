<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    useElementBounding,
    useMediaQuery,
    useResizeObserver,
    useWindowSize,
} from '@vueuse/core';
import {
    ArrowDown,
    ArrowLeft,
    Ellipsis,
    MessagesSquare,
    SendHorizontal,
    X,
} from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    useId,
    useTemplateRef,
    watch,
} from 'vue';
import { chatButtonId, chatPanelId } from '@/components/app/chat-button.vue';
import LinkifiedText from '@/components/app/linkified-text.vue';
import { viewerZone } from '@/components/app/poll/dates';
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/use-i18n';
import { cn } from '@/lib/utils';

/**
 * Chat panel for the thread of an event, poll or list (F-20).
 *
 * Docks next to the content from 1100 px, floats over the right edge
 * from 720 px and covers the screen below. Mounted only while open, so
 * the unread count captured at mount marks where the "New" divider goes.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        messages: App.Data.CommentData[];
        unreadCount: number;
        // Marks the thread read while the panel is open and visible
        readUrl: string;
        error?: string | null;
        processing?: boolean;
    }>(),
    { error: null, processing: false },
);

const emit = defineEmits<{
    submit: [body: string];
    delete: [id: number];
    close: [];
}>();

// The draft lives with the parent, so it can clear it after a successful post.
const draft = defineModel<string>({ default: '' });

const { t, locale } = useI18n();
const page = usePage();
const currentUserId = computed(() => page.props.auth.user?.id ?? null);

const titleId = useId();
const controlId = useId();
const hintId = useId();

const list = useTemplateRef<HTMLElement>('list');
const composer = useTemplateRef<InstanceType<typeof Textarea>>('composer');

const sorted = computed(() =>
    [...props.messages].sort((a, b) =>
        a.created_at.localeCompare(b.created_at),
    ),
);

function isOwn(message: App.Data.CommentData): boolean {
    return message.user_id === currentUserId.value;
}

// The unread count counts messages by others, so the divider sits before the oldest of the last that many
function firstUnreadId(): number | null {
    let remaining = props.unreadCount;

    for (let index = sorted.value.length - 1; index >= 0; index--) {
        const message = sorted.value[index];

        if (remaining <= 0) {
            break;
        }

        if (isOwn(message)) {
            continue;
        }

        remaining--;

        if (remaining === 0) {
            return message.id;
        }
    }

    return null;
}

// Captured once, so the divider stays put while the thread gets marked read
const dividerId = firstUnreadId();

type Entry = {
    message: App.Data.CommentData;
    own: boolean;
    // First message of a run by the same person, shows avatar, name and time
    startsRun: boolean;
    divider: boolean;
};

const entries = computed<Entry[]>(() =>
    sorted.value.map((message, index) => {
        const previous = sorted.value[index - 1];
        const divider = message.id === dividerId;

        return {
            message,
            own: isOwn(message),
            startsRun:
                divider || !previous || previous.user_id !== message.user_id,
            divider,
        };
    }),
);

function formatWhen(iso: string): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return iso;
    }

    const isGerman = locale.value === 'de';
    const language = isGerman ? 'de-CH' : 'en-GB';
    const time = date.toLocaleTimeString(language, {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: viewerZone.value,
    });
    const sameDay =
        date.toLocaleDateString(language, { timeZone: viewerZone.value }) ===
        new Date().toLocaleDateString(language, { timeZone: viewerZone.value });

    if (sameDay) {
        return time;
    }

    const day = date.toLocaleDateString(language, {
        day: isGerman ? '2-digit' : 'numeric',
        month: isGerman ? '2-digit' : 'short',
        timeZone: viewerZone.value,
    });

    return `${day}, ${time}`;
}

// Scrolling: start at the newest message, follow new ones only from the bottom

const atBottom = ref(true);
const newMessage = ref(false);

function isScrolledToBottom(): boolean {
    if (!list.value) {
        return true;
    }

    const { scrollTop, scrollHeight, clientHeight } = list.value;

    return scrollHeight - scrollTop - clientHeight < 24;
}

function onScroll(): void {
    atBottom.value = isScrolledToBottom();

    if (!atBottom.value) {
        return;
    }

    newMessage.value = false;
}

function scrollToBottom(): void {
    if (!list.value) {
        return;
    }

    list.value.scrollTop = list.value.scrollHeight;
    atBottom.value = true;
    newMessage.value = false;
}

watch(
    () => sorted.value.at(-1)?.id,
    (lastId, previousId) => {
        if (lastId === undefined || lastId === previousId) {
            return;
        }

        const last = sorted.value.at(-1)!;
        const follow = isScrolledToBottom() || isOwn(last);

        void nextTick(() => {
            if (follow) {
                scrollToBottom();

                return;
            }

            newMessage.value = true;
        });
    },
);

// Reading: mark the thread read whenever unread messages show in the open, visible panel

let marking = false;

function markRead(): void {
    if (props.unreadCount <= 0 || marking) {
        return;
    }

    if (document.visibilityState !== 'visible') {
        return;
    }

    marking = true;
    // Async, so it never cancels an answer or a post running at the same time; silent by design, no toast.
    // The whole page prop still comes back and gets merged, `only` just names the value this request is about.
    router.post(
        props.readUrl,
        {},
        {
            async: true,
            preserveScroll: true,
            preserveState: true,
            only: ['page.unread_count'],
            onFinish: () => (marking = false),
        },
    );
}

watch(() => props.unreadCount, markRead);

function onVisibilityChange(): void {
    markRead();
}

onMounted(() => {
    scrollToBottom();
    markRead();
    document.addEventListener('visibilitychange', onVisibilityChange);
    composer.value?.$el.focus();
});

onBeforeUnmount(() => {
    document.removeEventListener('visibilitychange', onVisibilityChange);
});

function close(): void {
    emit('close');
    document.getElementById(chatButtonId)?.focus();
}

// Below 720 px the panel covers the page, so it acts as a modal sheet and keeps Tab inside
const sheet = useMediaQuery('(max-width: 719px)');
const panel = useTemplateRef<HTMLElement>('panel');

function trapFocus(event: KeyboardEvent): void {
    if (!sheet.value || !panel.value) {
        return;
    }

    const focusable = Array.from(
        panel.value.querySelectorAll<HTMLElement>(
            'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
    ).filter((element) => element.offsetParent !== null);

    if (!focusable.length) {
        event.preventDefault();

        return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const active = document.activeElement;

    if (event.shiftKey && (active === first || !panel.value.contains(active))) {
        event.preventDefault();
        last.focus();

        return;
    }

    if (!event.shiftKey && (active === last || !panel.value.contains(active))) {
        event.preventDefault();
        first.focus();
    }
}

// Docked from 1100 px: fixed over its column, between the header and the viewport bottom or the end of the page content.
// Sticky would let the end of the row push it under the header, and its height could not follow the banners above.

const column = useTemplateRef<HTMLElement>('column');
const columnBox = useElementBounding(column);
const contentBox = useElementBounding(() => document.getElementById('main'));
const { height: viewportHeight } = useWindowSize();

// A banner that comes or goes moves both boxes without resizing them, but it resizes the body or the content
useResizeObserver(
    [document.body, () => document.getElementById('main')],
    () => {
        columnBox.update();
        contentBox.update();
    },
);

const dockedStyle = computed(() => {
    const top = Math.max(96, columnBox.top.value);
    const bottom = Math.min(viewportHeight.value, contentBox.bottom.value) - 24;

    return {
        '--chat-top': `${top}px`,
        '--chat-left': `${columnBox.left.value}px`,
        '--chat-height': `${Math.max(0, bottom - top)}px`,
    };
});

// Composer: Enter sends, Shift+Enter adds a line

const canSend = computed(() => draft.value.trim() !== '' && !props.processing);

function send(): void {
    if (!canSend.value) {
        return;
    }

    emit('submit', draft.value.trim());
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing) {
        return;
    }

    event.preventDefault();
    send();
}

// Delete behind the message menu, confirmed first

const deleteTarget = ref<number | null>(null);
const confirmOpen = ref(false);
let deleted = false;

function askDelete(message: App.Data.CommentData): void {
    deleteTarget.value = message.id;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (deleteTarget.value === null) {
        return;
    }

    emit('delete', deleteTarget.value);
    deleted = true;
    confirmOpen.value = false;
}

// The menu button leaves with the deleted message, so focus goes to the composer instead
function onConfirmClosed(event: Event): void {
    if (!deleted) {
        return;
    }

    deleted = false;
    event.preventDefault();
    composer.value?.$el.focus();
}
</script>

<template>
    <!-- Reserves the docked panel's column; below 1100 px it takes no room in the row -->
    <div
        ref="column"
        class="contents min-[1100px]:block min-[1100px]:w-[420px] min-[1100px]:flex-none"
    >
        <aside
            :id="chatPanelId"
            ref="panel"
            :role="sheet ? 'dialog' : undefined"
            :aria-modal="sheet ? 'true' : undefined"
            :aria-labelledby="titleId"
            class="box-float fixed inset-0 z-50 flex flex-col rounded-none border-0 shadow-(--box-shadow) min-[720px]:top-16 min-[720px]:left-auto min-[720px]:z-30 min-[720px]:w-[380px] min-[720px]:border-l min-[1100px]:top-(--chat-top) min-[1100px]:right-auto min-[1100px]:bottom-auto min-[1100px]:left-(--chat-left) min-[1100px]:z-auto min-[1100px]:h-(--chat-height) min-[1100px]:w-[420px] min-[1100px]:rounded-(--card-radius) min-[1100px]:border"
            :style="dockedStyle"
            data-feature="F-20"
            @keydown.esc="close"
            @keydown.tab="trapFocus"
        >
            <header
                class="border-border flex items-center gap-2 border-b px-3 py-2.5 min-[720px]:px-4"
            >
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="min-[720px]:hidden"
                    :aria-label="t('chat.close')"
                    @click="close"
                >
                    <ArrowLeft />
                </Button>
                <MessagesSquare
                    class="text-fg-soft size-5 flex-none max-[719px]:hidden"
                    aria-hidden="true"
                />
                <h2
                    :id="titleId"
                    class="min-w-0 flex-1 truncate text-[17px] font-semibold"
                >
                    {{ t('chat.title', { title }) }}
                </h2>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="max-[719px]:hidden"
                    :aria-label="t('chat.close')"
                    @click="close"
                >
                    <X />
                </Button>
            </header>

            <div class="relative min-h-0 flex-1">
                <div
                    ref="list"
                    class="h-full overflow-y-auto px-3 py-4 min-[720px]:px-4"
                    role="log"
                    @scroll="onScroll"
                >
                    <ul v-if="entries.length" class="flex flex-col">
                        <li
                            v-for="entry in entries"
                            :key="entry.message.id"
                            :class="
                                cn(
                                    'flex flex-col',
                                    entry.startsRun
                                        ? 'mt-4 first:mt-0'
                                        : 'mt-1',
                                    entry.own ? 'items-end' : 'items-start',
                                )
                            "
                        >
                            <div
                                v-if="entry.divider"
                                class="text-primary mb-3 flex w-full items-center gap-2 text-xs font-bold tracking-wide uppercase"
                            >
                                <span class="bg-primary h-px flex-1" />
                                {{ t('chat.new') }}
                                <span class="bg-primary h-px flex-1" />
                            </div>
                            <div
                                v-if="entry.startsRun"
                                :class="
                                    cn(
                                        'text-fg-soft mb-1 flex items-center gap-2 text-[13px]',
                                        entry.own && 'flex-row-reverse',
                                    )
                                "
                            >
                                <UserAvatar
                                    v-if="!entry.own"
                                    :name="entry.message.user_name"
                                    size="sm"
                                    aria-hidden="true"
                                />
                                <span
                                    v-if="!entry.own"
                                    class="text-fg min-w-0 text-sm font-semibold [overflow-wrap:anywhere]"
                                    >{{
                                        entry.message.user_name ||
                                        t('common.noName')
                                    }}</span
                                >
                                <time :datetime="entry.message.created_at">{{
                                    formatWhen(entry.message.created_at)
                                }}</time>
                            </div>
                            <div
                                :class="
                                    cn(
                                        'group flex max-w-[85%] items-center gap-1',
                                        entry.own ? 'flex-row-reverse' : 'pl-8',
                                    )
                                "
                            >
                                <p
                                    :class="
                                        cn(
                                            'rounded-2xl px-3.5 py-2 text-[15px] [overflow-wrap:anywhere] whitespace-pre-wrap',
                                            entry.own
                                                ? 'bg-primary-soft text-primary-soft-fg'
                                                : 'bg-surface-muted',
                                        )
                                    "
                                    :title="
                                        formatWhen(entry.message.created_at)
                                    "
                                >
                                    <LinkifiedText :text="entry.message.body" />
                                </p>
                                <DropdownMenu v-if="entry.message.can_delete">
                                    <DropdownMenuTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            class="flex-none opacity-0 group-focus-within:opacity-100 group-hover:opacity-100 focus-visible:opacity-100 data-[state=open]:opacity-100 [@media(hover:none)]:opacity-100"
                                            :disabled="processing"
                                            :aria-label="t('chat.more')"
                                        >
                                            <Ellipsis />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        :align="entry.own ? 'end' : 'start'"
                                        :collision-padding="8"
                                        class="w-auto min-w-max"
                                    >
                                        <DropdownMenuItem
                                            variant="destructive"
                                            class="whitespace-nowrap"
                                            @select="askDelete(entry.message)"
                                            >{{
                                                t('chat.delete')
                                            }}</DropdownMenuItem
                                        >
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        </li>
                    </ul>
                    <div
                        v-else
                        class="text-fg-muted flex h-full flex-col items-center justify-center gap-3 px-6 text-center"
                    >
                        <MessagesSquare
                            class="text-primary size-7"
                            aria-hidden="true"
                        />
                        <p>{{ t('chat.empty') }}</p>
                    </div>
                </div>
                <Button
                    v-if="newMessage"
                    type="button"
                    size="sm"
                    class="absolute bottom-3 left-1/2 -translate-x-1/2 rounded-full shadow-md"
                    @click="scrollToBottom"
                >
                    <ArrowDown aria-hidden="true" />
                    {{ t('chat.newMessage') }}
                </Button>
            </div>

            <form
                class="border-border flex flex-col gap-1.5 border-t px-3 pt-3 pb-2 min-[720px]:px-4"
                @submit.prevent="send"
            >
                <Label :for="controlId">{{ t('chat.write') }}</Label>
                <div class="flex items-end gap-2">
                    <Textarea
                        :id="controlId"
                        ref="composer"
                        v-model="draft"
                        rows="1"
                        class="max-h-[calc(4lh+1rem)] min-h-10 flex-1 resize-none overflow-y-auto"
                        :placeholder="t('chat.placeholder')"
                        :aria-invalid="error ? 'true' : undefined"
                        :aria-describedby="hintId"
                        @keydown="onKeydown"
                    />
                    <Button
                        type="submit"
                        size="icon-lg"
                        :disabled="!canSend"
                        :aria-label="t('chat.send')"
                    >
                        <SendHorizontal />
                    </Button>
                </div>
                <!-- One reserved line: the hint gives way to an error, so nothing shifts -->
                <p
                    v-if="error"
                    :id="hintId"
                    role="alert"
                    class="text-danger min-h-5 text-sm"
                >
                    {{ error }}
                </p>
                <p v-else :id="hintId" class="text-fg-muted min-h-5 text-sm">
                    {{ t('chat.hint') }}
                </p>
            </form>

            <AlertDialog v-model:open="confirmOpen">
                <AlertDialogContent @close-auto-focus="onConfirmClosed">
                    <AlertDialogHeader>
                        <AlertDialogTitle>{{
                            t('chat.deleteTitle')
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('list.comments.deleteText')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            @click="confirmDelete"
                            >{{ t('chat.delete') }}</AlertDialogAction
                        >
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </aside>
    </div>
</template>
