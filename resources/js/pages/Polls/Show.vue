<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useEcho, usePresenceChannel } from '@laravel/echo-vue';
import {
    ArrowLeft,
    CalendarDays,
    Check,
    CheckCheck,
    ChevronDown,
    ChevronRight,
    Clock,
    LogOut,
    Pencil,
    Settings,
    Sparkles,
    Table2,
    Users,
} from '@lucide/vue';
import { createReusableTemplate } from '@vueuse/core';
import { computed, ref, useTemplateRef, watch } from 'vue';
import { toast } from 'vue-sonner';
import { show as showEvent } from '@/actions/App/Http/Controllers/EventController';
import { update as updateOwnParticipation } from '@/actions/App/Http/Controllers/EventParticipationController';
import { show as showGroup } from '@/actions/App/Http/Controllers/GroupController';
import { poll as readPollThread } from '@/actions/App/Http/Controllers/ThreadReadController';
import {
    destroy as revokeInviteLink,
    regenerate as regenerateInviteLink,
    store as storeInviteLink,
} from '@/actions/App/Http/Controllers/PollInviteLinkController';
import {
    destroy as destroyComment,
    store as storeComment,
} from '@/actions/App/Http/Controllers/PollCommentController';
import {
    close as closePoll,
    edit as editPoll,
    fix as fixPoll,
    reopen as reopenPoll,
    withdraw as withdrawFromPoll,
} from '@/actions/App/Http/Controllers/PollController';
import {
    fillOpen,
    store as storeResponse,
    storeFor as storeResponseFor,
} from '@/actions/App/Http/Controllers/PollResponseController';
import {
    markDone,
    reopenDone,
    reorder,
} from '@/actions/App/Http/Controllers/PollRowController';
import { updateForPoll as updateRole } from '@/actions/App/Http/Controllers/PersonRoleController';
import { dashboard } from '@/routes';
import ChatButton from '@/components/app/chat-button.vue';
import ChatDock from '@/components/app/chat-dock.vue';
import ChatPanel from '@/components/app/chat-panel.vue';
import AvatarStack from '@/components/app/avatar-stack.vue';
import DateBlock from '@/components/app/date-block.vue';
import EmptyState from '@/components/app/empty-state.vue';
import ShareDialog from '@/components/app/share-dialog.vue';
import PollCalendar from '@/components/app/poll-calendar.vue';
import PollGrid from '@/components/app/poll-grid.vue';
import NoteDialog from '@/components/app/poll/note-dialog.vue';
import MaybeNoteDialog from '@/components/app/poll/maybe-note-dialog.vue';
import AnswerLegend from '@/components/app/poll/answer-legend.vue';
import FixPreview from '@/components/app/poll/fix-preview.vue';
import {
    dayOf,
    formatDate,
    formatInstant,
    timeOf,
} from '@/components/app/poll/dates';
import type {
    MaybeNoteRequest,
    PollAnswer,
    PollAnswers,
    PollGridOption,
    PollGridParticipant,
    PollKey,
    PollNotes,
    PollOptionNote,
    PollOptionTotals,
    PollRowMove,
} from '@/components/app/poll/types';
import SectionBox from '@/components/app/section-box.vue';
import SectionBoxItem from '@/components/app/section-box-item.vue';
import UserAvatar from '@/components/app/user-avatar.vue';
import AvatarWithName from '@/components/app/avatar-with-name.vue';
import LinkifiedText from '@/components/app/linkified-text.vue';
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
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useChatPanel } from '@/composables/use-chat-panel';
import { useHeldReload } from '@/composables/use-held-reload';
import { useI18n } from '@/composables/use-i18n';
import { useRoleSaving } from '@/composables/use-role-saving';
import AppLayout from '@/layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{ page: App.Data.PollShowData }>();

const { t, tc, locale } = useI18n();
const currentUserId = computed(() => usePage().props.auth.user?.id ?? null);

const poll = computed(() => props.page.poll);
const permissions = computed(() => props.page.permissions);
const isDateFinder = computed(() => poll.value.type === 'date_finder');
const isOpen = computed(() => !poll.value.is_closed);

// The deadline shows in the viewer's zone; "passed" comes from the server clock, the same one auto-close uses (F-08)
const deadlineLabel = computed(() => {
    if (!poll.value.answer_deadline) {
        return null;
    }

    if (poll.value.has_passed_deadline) {
        return t('poll.deadlinePassed');
    }

    return t('poll.deadline', {
        date: formatInstant(
            poll.value.answer_deadline,
            locale.value,
            { weekday: 'long', day: 'numeric', month: 'long' },
            true,
        ),
    });
});

const backLink = computed(() => {
    if (poll.value.source_event) {
        return {
            href: showEvent(poll.value.source_event.slug).url,
            name: poll.value.source_event.title,
        };
    }

    if (!poll.value.group_slug) {
        return { href: dashboard().url, name: null };
    }

    if (!permissions.value.can_view_group) {
        return null;
    }

    return {
        href: showGroup(poll.value.group_slug).url,
        name: poll.value.group_name ?? '',
    };
});

const status = computed(() => {
    if (isOpen.value) {
        return { label: t('group.polls.open'), variant: 'default' as const };
    }

    if (poll.value.options.some((option) => option.is_fixed)) {
        return { label: t('group.polls.fixed'), variant: 'secondary' as const };
    }

    return { label: t('group.polls.closed'), variant: 'outline' as const };
});

const featureId = computed(() => {
    if (poll.value.source_event) {
        return 'F-12';
    }

    return isDateFinder.value ? 'F-06' : 'F-07';
});

// Option slugs are the grid's column keys; slots group by their start day in the viewer's zone
const gridOptions = computed<PollGridOption[]>(() =>
    poll.value.options.map((option) => ({
        id: option.slug,
        date: dayOf(option),
        start: timeOf(option.starts_at),
        end: timeOf(option.ends_at),
        label: option.label,
        fixed: option.is_fixed,
    })),
);

const totals = computed<Record<string, PollOptionTotals>>(() =>
    Object.fromEntries(
        poll.value.options.map((option) => [
            option.slug,
            {
                yes: option.yes_count,
                maybe: option.maybe_count,
                no: option.no_count,
            },
        ]),
    ),
);

const answers = computed<PollAnswers>(() =>
    Object.fromEntries(
        props.page.respondents.map((respondent) => [
            String(respondent.user_id),
            respondent.answers as Record<string, PollAnswer>,
        ]),
    ),
);

const notes = computed<PollNotes>(() =>
    Object.fromEntries(
        props.page.respondents.map((respondent) => [
            String(respondent.user_id),
            respondent.notes,
        ]),
    ),
);

// The calendar only shows the own answers, so other people's notes gather per option there
const otherNotes = computed<Record<string, PollOptionNote[]>>(() => {
    const byOption: Record<string, PollOptionNote[]> = {};

    props.page.respondents
        .filter((respondent) => respondent.user_id !== currentUserId.value)
        .forEach((respondent) => {
            Object.entries(respondent.notes).forEach(([slug, note]) => {
                (byOption[slug] ??= []).push({
                    name: respondent.name ?? t('common.noName'),
                    note,
                });
            });
        });

    return byOption;
});

// The note dialog edits the own note on one option (F-06)
const noteDialogOpen = ref(false);
const noteOptionId = ref<PollKey | null>(null);
const noteOption = computed(
    () =>
        gridOptions.value.find(
            (option) => String(option.id) === String(noteOptionId.value),
        ) ?? null,
);

function editNote(optionId: PollKey): void {
    if (refusesFixed(optionId)) {
        return;
    }

    noteOptionId.value = optionId;
    noteDialogOpen.value = true;
}

const hasAnswered = (respondent: App.Data.PollRespondentData): boolean =>
    Object.keys(respondent.answers).length > 0;

const answered = computed(() => props.page.respondents.filter(hasAnswered));
const missing = computed(() =>
    props.page.respondents.filter((respondent) => !hasAnswered(respondent)),
);

// "Edit answers" (F-06): editors set answers for every audience member, including those without any answer
const editingAnswers = ref(false);

const editableRespondentIds = computed(() =>
    editingAnswers.value && permissions.value.can_edit_answers
        ? props.page.respondents
              .filter((respondent) => respondent.in_audience)
              .map((respondent) => respondent.user_id)
        : [],
);

// Fixing dates (F-09): a table mode that excludes "Edit answers"
const fixMode = ref(false);

// Forces the table without storing it, so the remembered view stays the viewer's own choice
function startEditingAnswers(): void {
    fixMode.value = false;
    editingAnswers.value = true;
    view.value = 'table';
}

function chooseView(next: GridView): void {
    view.value = next;
    rememberView(next);

    if (next !== 'table') {
        editingAnswers.value = false;
        fixMode.value = false;
    }
}

// A dropped order shows right away; the server's order takes over once the request is over
const pendingOrder = ref<number[] | null>(null);

// The moved rows trade the slots they already hold, as the server saves it
const sharedRespondents = computed(() => {
    const respondents = props.page.respondents;
    const byId = new Map(respondents.map((person) => [person.user_id, person]));
    const moved = (pendingOrder.value ?? []).filter((id) => byId.has(id));
    const movedIds = new Set(moved);
    let next = 0;

    return respondents.map((person) =>
        movedIds.has(person.user_id) ? byId.get(moved[next++])! : person,
    );
});

// The own row comes first while there is something to answer; done or closed, it takes its shared place (F-06)
const pinnedRowId = computed(() =>
    isOpen.value && !props.page.own_done ? currentUserId.value : null,
);

// The own row always shows; others only appear once they answered, or all of them while editing
const rows = computed<PollGridParticipant[]>(() => {
    const isEditing = editableRespondentIds.value.length > 0;
    const shown = sharedRespondents.value.filter(
        (respondent) =>
            respondent.user_id === currentUserId.value ||
            hasAnswered(respondent) ||
            (isEditing && respondent.in_audience),
    );
    const isPinned = (respondent: App.Data.PollRespondentData) =>
        respondent.user_id === pinnedRowId.value;

    return [
        ...shown.filter(isPinned),
        ...shown.filter((respondent) => !isPinned(respondent)),
    ].map((respondent) => ({
        id: respondent.user_id,
        name: respondent.name,
        role: respondent.role,
    }));
});

// Everyone sets their own role, managers of the topmost event or poll anyone's (F-35)
const editableRoleIds = computed(() =>
    props.page.respondents
        .map((respondent) => respondent.user_id)
        .filter(
            (id) =>
                permissions.value.can_manage_roles ||
                id === currentUserId.value,
        ),
);

const saveRole = useRoleSaving();

function setRole(participantId: PollKey, role: string, done: () => void): void {
    saveRole(
        updateRole([poll.value.slug, Number(participantId)]).url,
        role,
        done,
    );
}

const ownRespondent = computed(() =>
    props.page.respondents.find(
        (respondent) => respondent.user_id === currentUserId.value,
    ),
);
const isRespondent = computed(() => ownRespondent.value !== undefined);
// Fixed options keep their answers (F-09), so "Fill open" leaves them out
const hasOpenOptions = computed(() =>
    poll.value.options.some(
        (option) =>
            !option.is_fixed &&
            !(option.slug in (ownRespondent.value?.answers ?? {})),
    ),
);

const saving = ref(false);

// A disabled button would drop the focus returned to it, so it stays focusable and only refuses to open
const fillMenuOpen = ref(false);
const isFillBlocked = computed(() => saving.value || !hasOpenOptions.value);

function toggleFillMenu(open: boolean): void {
    fillMenuOpen.value = open && !isFillBlocked.value;
}

// The table shows "fill open" in the own name cell, the calendar in the toolbar; one template serves both
const [DefineFillOpen, ReuseFillOpen] = createReusableTemplate<{
    compact: boolean;
}>();

const fillChoices: { value: PollAnswer; swatch: string }[] = [
    { value: 'yes', swatch: 'bg-primary' },
    { value: 'maybe', swatch: 'bg-warning' },
    { value: 'no', swatch: 'bg-danger' },
];

// The calendar sits next to the table so people can hold the options against their own calendar
type GridView = 'table' | 'calendar';
const views: { value: GridView; icon: typeof Table2 }[] = [
    { value: 'table', icon: Table2 },
    { value: 'calendar', icon: CalendarDays },
];
// A full page reload (e.g. after a deploy) would reset the view, so the viewer's choice is remembered
const VIEW_STORAGE_KEY = 'bat.pollView';

function storedView(): GridView {
    try {
        const stored = window.localStorage.getItem(VIEW_STORAGE_KEY);

        return stored === 'calendar' ? 'calendar' : 'table';
    } catch {
        return 'table';
    }
}

function rememberView(next: GridView): void {
    try {
        window.localStorage.setItem(VIEW_STORAGE_KEY, next);
    } catch {
        // Without storage the choice just lasts until the next reload
    }
}

const view = ref<GridView>(storedView());

function showRequestError(errors: Record<string, string>): void {
    toast.error(Object.values(errors)[0] ?? t('group.requestFailed'));
}

// The cells already lock fixed options; this catches a click that raced a fixing by another manager
function refusesFixed(optionId: PollKey): boolean {
    const isLocked =
        isOpen.value &&
        poll.value.options.some(
            (option) => option.slug === String(optionId) && option.is_fixed,
        );

    if (!isLocked) {
        return false;
    }

    toast.error(t('poll.option.fixedLocked'));

    return true;
}

// The join prompt has no trigger of its own, so the radio or button that started the answer is remembered
let answerOrigin: HTMLElement | null = null;

// An arrow key answers while the focus is still on the radio before, so the picked one is looked up
function rememberAnswerOrigin(value?: PollAnswer): void {
    const focused = document.activeElement as HTMLElement | null;

    answerOrigin =
        focused
            ?.closest('[role="radiogroup"]')
            ?.querySelector<HTMLElement>(`[data-answer="${value}"]`) ?? focused;
}

function returnToAnswerOrigin(event: Event): void {
    event.preventDefault();

    if (answerOrigin?.isConnected) {
        answerOrigin.focus();
    }
}

// The first answer in a follow-up poll asks once per visit whether to accept the source event too (F-12)
const joinPromptOpen = ref(false);
const joinPromptAnswered = ref(false);
const pendingAnswer = ref<(() => void) | null>(null);
const joining = ref(false);

function withJoinPrompt(submit: () => void): void {
    const isFirstAnswer = Object.keys(props.page.own_answers).length === 0;

    if (
        !props.page.can_join_source_event ||
        joinPromptAnswered.value ||
        !isFirstAnswer
    ) {
        submit();

        return;
    }

    pendingAnswer.value = submit;
    joinPromptOpen.value = true;
}

function answerOnly(): void {
    const submit = pendingAnswer.value;

    joinPromptAnswered.value = true;
    joinPromptOpen.value = false;
    pendingAnswer.value = null;
    submit?.();
}

function joinAndAnswer(): void {
    const sourceEvent = poll.value.source_event;
    const submit = pendingAnswer.value;

    if (!sourceEvent || !submit) {
        return;
    }

    router.put(
        updateOwnParticipation(sourceEvent.slug).url,
        { status: 'accepted' },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                joining.value = true;
            },
            onFinish: () => {
                joining.value = false;
            },
            onSuccess: () => {
                joinPromptAnswered.value = true;
                joinPromptOpen.value = false;
                pendingAnswer.value = null;
                submit();
            },
            onError: showRequestError,
        },
    );
}

// Closing the prompt without a choice saves nothing and asks again on the next answer
function onJoinPromptToggle(open: boolean): void {
    joinPromptOpen.value = open;

    if (!open) {
        pendingAnswer.value = null;
    }
}

// A maybe without a note asks for it first, ahead of the join prompt, so accepting never loses the answer (F-06)
const maybeNoteOpen = ref(false);
const maybeNoteRequest = ref<MaybeNoteRequest | null>(null);

function askMaybeNote(request: MaybeNoteRequest): void {
    maybeNoteRequest.value = request;
    maybeNoteOpen.value = true;
}

function optionDate(optionId: PollKey): string {
    const option = poll.value.options.find(
        (candidate) => candidate.slug === String(optionId),
    );

    return option ? optionWhen(option) : '';
}

function askNoteFor(optionId: PollKey, participantId?: PollKey): void {
    rememberAnswerOrigin('maybe');

    const date = optionDate(optionId);

    if (participantId === undefined) {
        askMaybeNote({
            title: t('poll.maybeNote.title', { date }),
            text: t('poll.maybeNote.text'),
            submit: (note) => answer(optionId, 'maybe', note),
        });

        return;
    }

    const name =
        props.page.respondents.find(
            (respondent) => respondent.user_id === Number(participantId),
        )?.name ?? t('common.noName');

    askMaybeNote({
        title: t('poll.maybeNote.titleFor', { name, date }),
        text: t('poll.maybeNote.textFor', { name }),
        submit: (note) => answerFor(participantId, optionId, 'maybe', note),
    });
}

function answer(optionId: PollKey, value: PollAnswer, note?: string): void {
    if (!permissions.value.can_respond) {
        toast.error(t('poll.closedNote'));

        return;
    }

    if (refusesFixed(optionId)) {
        return;
    }

    // With a note the answer comes from its dialog, and the origin is already known
    if (note === undefined) {
        rememberAnswerOrigin(value);
    }

    withJoinPrompt(() => submitAnswer(optionId, value, note));
}

function submitAnswer(
    optionId: PollKey,
    value: PollAnswer,
    note?: string,
): void {
    // Only the page prop reloads, so answering clicks through the grid without a toast per cell
    router.post(
        storeResponse({ poll: poll.value.slug, option: String(optionId) }).url,
        { status: value, note },
        {
            only: ['page'],
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                saving.value = true;
            },
            onFinish: () => {
                saving.value = false;
            },
            onError: showRequestError,
        },
    );
}

// One note covers all filled options, and none is needed when each open option has its own already
const fillNeedsNote = (value: PollAnswer): boolean =>
    value === 'maybe' &&
    poll.value.options.some(
        (option) =>
            !option.is_fixed &&
            !(option.slug in (ownRespondent.value?.answers ?? {})) &&
            !(option.slug in (ownRespondent.value?.notes ?? {})),
    );

// Dialogs wait for the closed menu, so closing them puts the focus back on the menu button
let afterFillMenuCloses: (() => void) | null = null;

function onFillMenuClosed(): void {
    const next = afterFillMenuCloses;
    afterFillMenuCloses = null;

    if (next) {
        // The menu focuses its button in a timeout of its own, which has to run first
        setTimeout(() => setTimeout(next));
    }
}

function fillOpenOptions(value: PollAnswer): void {
    if (!permissions.value.can_respond) {
        toast.error(t('poll.closedNote'));

        return;
    }

    afterFillMenuCloses = () => {
        rememberAnswerOrigin();

        if (fillNeedsNote(value)) {
            askMaybeNote({
                title: t('poll.maybeNote.titleFill'),
                text: t('poll.maybeNote.textFill'),
                submit: (note) =>
                    withJoinPrompt(() => submitFillOpen(value, note)),
            });

            return;
        }

        withJoinPrompt(() => submitFillOpen(value));
    };
}

function submitFillOpen(value: PollAnswer, note?: string): void {
    router.post(
        fillOpen({ poll: poll.value.slug }).url,
        { status: value, note },
        {
            only: ['page'],
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                saving.value = true;
            },
            onFinish: () => {
                saving.value = false;
            },
            onError: showRequestError,
        },
    );
}

function answerFor(
    participantId: PollKey,
    optionId: PollKey,
    value: PollAnswer,
    note?: string,
): void {
    if (refusesFixed(optionId)) {
        return;
    }

    router.post(
        storeResponseFor({
            poll: poll.value.slug,
            option: String(optionId),
            member: Number(participantId),
        }).url,
        { status: value, note },
        {
            only: ['page'],
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                saving.value = true;
            },
            onFinish: () => {
                saving.value = false;
            },
            onError: showRequestError,
        },
    );
}

// Beside validation errors, a refused or lost request needs a toast too, so the rows never fail silently
function showRequestFailure(): false {
    toast.error(t('group.requestFailed'));

    return false;
}

const rowVisit = {
    only: ['page'],
    preserveScroll: true,
    preserveState: true,
    onError: showRequestError,
    onHttpException: showRequestFailure,
    onNetworkError: showRequestFailure,
};

// Moves go out one at a time, so the server applies them in the order they were made
const queuedMoves: (PollRowMove & { rows: PollKey[] })[] = [];
let isSendingMove = false;

function sendNextMove(): void {
    if (isSendingMove) {
        return;
    }

    const move = queuedMoves.shift();

    if (!move) {
        pendingOrder.value = null;

        return;
    }

    isSendingMove = true;
    router.put(reorder(poll.value.slug).url, move, {
        ...rowVisit,
        // Another visit, like saving an answer, must not cancel a move
        async: true,
        onFinish: () => {
            isSendingMove = false;
            sendNextMove();
        },
    });
}

function reorderRows(participantIds: PollKey[], move: PollRowMove): void {
    pendingOrder.value = participantIds.map(Number);
    queuedMoves.push({ ...move, rows: participantIds });
    sendNextMove();
}

const togglingDone = ref(false);

function toggleDone(): void {
    if (togglingDone.value) {
        return;
    }

    const options = {
        ...rowVisit,
        onStart: () => {
            togglingDone.value = true;
        },
        onFinish: () => {
            togglingDone.value = false;
        },
    };

    if (props.page.own_done) {
        router.delete(reopenDone(poll.value.slug).url, options);

        return;
    }

    router.post(markDone(poll.value.slug).url, {}, options);
}

function close(): void {
    router.post(
        closePoll(poll.value.slug).url,
        {},
        { preserveScroll: true, onError: showRequestError },
    );
}

function reopen(): void {
    router.delete(reopenPoll(poll.value.slug).url, {
        preserveScroll: true,
        onError: showRequestError,
    });
}

// Withdrawing (F-08): the poll is gone for this person afterwards, so live reloads stop
const withdrawOpen = ref(false);
const withdrawing = ref(false);

function withdraw(): void {
    withdrawing.value = true;
    router.delete(withdrawFromPoll(poll.value.slug).url, {
        onError: (errors) => {
            withdrawing.value = false;
            showRequestError(errors);
        },
    });
}

const selected = ref<string[]>([]);
// Only typed titles are kept, so untouched ones follow the poll title
const typedTitles = ref<Record<string, string>>({});
const titleErrors = ref<Record<string, string>>({});
const fixing = ref(false);

function startFixing(): void {
    selected.value = [];
    typedTitles.value = {};
    titleErrors.value = {};
    editingAnswers.value = false;
    view.value = 'table';
    fixMode.value = true;
}

const fixButton = useTemplateRef<InstanceType<typeof Button>>('fixButton');

// Cancel disappears with the preview, so focus goes back to the button that opened it
function cancelFixing(): void {
    fixMode.value = false;
    (fixButton.value?.$el as HTMLElement | undefined)?.focus();
}

function selectOption(optionId: PollKey, isSelected: boolean): void {
    const others = selected.value.filter((slug) => slug !== String(optionId));

    selected.value = isSelected ? [...others, String(optionId)] : others;
}

function titleOf(slug: string): string {
    return typedTitles.value[slug] ?? poll.value.title;
}

function setTitle(slug: string, title: string): void {
    typedTitles.value = { ...typedTitles.value, [slug]: title };
    delete titleErrors.value[slug];
}

// Another manager may fix or remove options, or close the poll, while this one selects
watch(
    () => poll.value.options,
    (options) => {
        selected.value = selected.value.filter((slug) =>
            options.some((option) => option.slug === slug && !option.is_fixed),
        );
    },
);

watch(
    () => permissions.value.can_fix,
    (canFix) => {
        if (!canFix) {
            fixMode.value = false;
        }
    },
);

const fixPreview = computed(() =>
    poll.value.options
        .filter((option) => selected.value.includes(option.slug))
        .map((option) => ({
            slug: option.slug,
            date: dayOf(option),
            when: optionWhen(option),
            title: titleOf(option.slug),
            error: titleErrors.value[option.slug] ?? null,
            accepted: props.page.respondents
                .filter(
                    (respondent) => respondent.answers[option.slug] === 'yes',
                )
                .map((respondent) => ({
                    id: respondent.user_id,
                    name: respondent.name,
                })),
            pending: props.page.respondents
                .filter(
                    (respondent) => respondent.answers[option.slug] === 'maybe',
                )
                .map((respondent) => ({
                    id: respondent.user_id,
                    name: respondent.name,
                })),
        })),
);

// Title errors show at their field; everything else has no field and needs the toast
function showFixErrors(errors: Record<string, string>): void {
    const rest = { ...errors };

    selected.value.forEach((slug) => {
        const key = `titles.${slug}`;

        if (!(key in rest)) {
            return;
        }

        titleErrors.value[slug] = rest[key];
        delete rest[key];
    });

    if (Object.keys(rest).length) {
        showRequestError(rest);
    }
}

function confirmFix(close: boolean): void {
    if (selected.value.length === 0 || fixing.value) {
        return;
    }

    titleErrors.value = {};

    router.post(
        fixPoll(poll.value.slug).url,
        {
            options: selected.value,
            close,
            titles: Object.fromEntries(
                selected.value.map((slug) => [slug, titleOf(slug)]),
            ),
        },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                fixing.value = true;
            },
            onFinish: () => {
                fixing.value = false;
            },
            onSuccess: () => {
                fixMode.value = false;
                selected.value = [];
            },
            onError: showFixErrors,
        },
    );
}

function optionWhen(option: {
    date: string | null;
    starts_at: string | null;
    ends_at: string | null;
}): string {
    const day = formatDate(dayOf(option), locale.value, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });

    if (!option.starts_at) {
        return day;
    }

    return option.ends_at
        ? `${day}, ${timeOf(option.starts_at)}–${timeOf(option.ends_at)}`
        : `${day}, ${timeOf(option.starts_at)}`;
}

// Chat (F-20): the open state survives a remount after answering or saving
const chatOpen = useChatPanel(`poll.${props.page.poll.id}`);
const commentForm = useForm({ body: '' });

function postComment(body: string): void {
    commentForm.body = body;
    commentForm.post(storeComment(props.page.poll.slug).url, {
        preserveScroll: true,
        onSuccess: () => commentForm.reset(),
    });
}

function deleteComment(id: number): void {
    router.delete(destroyComment([props.page.poll.slug, id]).url, {
        preserveScroll: true,
        onError: (errors) =>
            toast.error(Object.values(errors)[0], { duration: 6000 }),
    });
}

// A reload under a dragged row would pull the list apart, and under a typed role could move the field away
const heldReload = useHeldReload();

// Live updates (F-21): every change reloads the page prop; a deleted poll sends people back
useEcho<{ deleted?: boolean }>(
    `poll.${props.page.poll.id}`,
    [
        '.poll.changed',
        '.poll.response.updated',
        '.poll.option.fixed',
        '.comment.added',
        '.comment.deleted',
    ],
    (payload) => {
        if (withdrawing.value) {
            return;
        }

        if (payload.deleted) {
            router.visit(backLink.value?.href ?? dashboard().url);

            return;
        }

        heldReload.reload();
    },
);

type Viewer = { id: number; name: string };
const viewers = ref<Viewer[]>([]);
const { channel: presenceChannel } = usePresenceChannel(
    `presence.poll.${props.page.poll.id}`,
);

presenceChannel()
    .here((users: Viewer[]) => {
        viewers.value = users;
    })
    .joining((user: Viewer) => {
        if (!viewers.value.some((viewer) => viewer.id === user.id)) {
            viewers.value = [...viewers.value, user];
        }
    })
    .leaving((user: Viewer) => {
        viewers.value = viewers.value.filter((viewer) => viewer.id !== user.id);
    });

const otherViewers = computed(() =>
    viewers.value.filter((viewer) => viewer.id !== currentUserId.value),
);

const buttonClass = 'h-(--control-height) px-4';
const outlineClass =
    'bg-control text-fg hover:bg-surface-muted dark:bg-control dark:hover:bg-surface-muted';
</script>

<template>
    <Head :title="poll.title" />

    <DefineFillOpen v-slot="{ compact }">
        <DropdownMenu
            v-if="permissions.can_respond && isRespondent"
            :open="fillMenuOpen"
            @update:open="toggleFillMenu"
        >
            <DropdownMenuTrigger as-child>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :class="[
                        'aria-disabled:cursor-not-allowed aria-disabled:opacity-50',
                        compact
                            ? 'h-7 max-w-full gap-1 px-2 text-xs font-semibold'
                            : 'h-[38px] self-center px-3.5 text-[13px] font-semibold max-sm:w-full',
                    ]"
                    :aria-disabled="isFillBlocked || undefined"
                >
                    <span class="truncate">{{
                        t('poll.answer.fillOpen')
                    }}</span>
                    <ChevronDown class="size-4" aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                :align="compact ? 'start' : 'end'"
                class="min-w-48"
                @close-auto-focus="onFillMenuClosed"
            >
                <DropdownMenuLabel>{{
                    t('poll.answer.fillOpenWith')
                }}</DropdownMenuLabel>
                <DropdownMenuItem
                    v-for="choice in fillChoices"
                    :key="choice.value"
                    @select="fillOpenOptions(choice.value)"
                >
                    <span
                        :class="[
                            'size-2.5 shrink-0 rounded-full',
                            choice.swatch,
                        ]"
                        aria-hidden="true"
                    />
                    {{ t(`poll.answer.${choice.value}`) }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </DefineFillOpen>

    <ChatDock>
        <div class="flex flex-col gap-10">
            <header class="flex flex-col gap-[18px]" :data-feature="featureId">
                <Link
                    v-if="backLink"
                    :href="backLink.href"
                    class="text-fg-muted hover:text-fg -my-0.5 inline-flex min-h-6 w-fit items-center gap-1.5 rounded-sm text-sm font-semibold"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    {{
                        backLink.name === null
                            ? t('nav.backToDashboard')
                            : t('poll.back', { name: backLink.name })
                    }}
                </Link>
                <div class="flex flex-wrap items-start gap-x-5 gap-y-4">
                    <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-2.5">
                        <h1 class="text-h1 break-words">{{ poll.title }}</h1>
                        <div
                            class="text-fg-muted flex flex-wrap items-center gap-x-3 gap-y-2 text-sm"
                        >
                            <Badge :variant="status.variant">{{
                                status.label
                            }}</Badge>
                            <Badge variant="outline">{{
                                isDateFinder
                                    ? t('group.polls.dateFinder')
                                    : t('group.polls.attendance')
                            }}</Badge>
                            <Badge variant="outline">{{
                                poll.uses_time_slots
                                    ? t('newPoll.mode.slots')
                                    : t('newPoll.mode.day')
                            }}</Badge>
                            <Link
                                v-if="
                                    permissions.can_view_group &&
                                    poll.group_slug
                                "
                                :href="showGroup(poll.group_slug).url"
                                class="text-primary hover:text-primary-hover inline-flex items-center gap-1.5 rounded-sm font-semibold underline-offset-[3px] hover:underline"
                            >
                                <Users class="size-4" aria-hidden="true" />
                                {{ poll.group_name }}
                            </Link>
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 font-semibold"
                            >
                                <Users class="size-4" aria-hidden="true" />
                                {{ poll.group_name ?? t('newList.standalone') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <UserAvatar
                                    :name="poll.organizer_name"
                                    size="sm"
                                />
                                {{
                                    t('poll.by', {
                                        name:
                                            poll.organizer_name ??
                                            t('common.noName'),
                                    })
                                }}
                            </span>
                            <span
                                v-if="deadlineLabel"
                                class="inline-flex items-center gap-1.5"
                                :class="
                                    poll.has_passed_deadline && 'text-warning'
                                "
                                data-feature="F-08"
                            >
                                <Clock class="size-4" aria-hidden="true" />
                                {{ deadlineLabel }}
                            </span>
                        </div>
                        <p
                            v-if="poll.description"
                            class="max-w-[65ch] text-[17px] break-words whitespace-pre-line"
                        >
                            <LinkifiedText :text="poll.description" />
                        </p>
                    </div>
                    <div
                        class="flex w-full flex-wrap gap-2 min-[720px]:ml-auto min-[720px]:w-auto"
                        data-feature="F-08"
                    >
                        <Button
                            type="button"
                            v-if="permissions.can_close"
                            variant="outline"
                            :class="outlineClass"
                            @click="close"
                        >
                            {{ t('poll.actions.close') }}
                        </Button>
                        <Button
                            type="button"
                            v-if="permissions.can_reopen"
                            variant="outline"
                            :class="outlineClass"
                            @click="reopen"
                        >
                            {{ t('poll.actions.reopen') }}
                        </Button>
                        <Button
                            v-if="permissions.can_edit"
                            as-child
                            variant="outline"
                            :class="outlineClass"
                        >
                            <Link :href="editPoll(poll.slug).url">
                                <Settings aria-hidden="true" />
                                {{ t('poll.edit.title') }}
                            </Link>
                        </Button>
                        <ChatButton
                            :unread="page.unread_count"
                            :open="chatOpen"
                            :class="outlineClass"
                            @toggle="chatOpen = !chatOpen"
                        />
                        <ShareDialog
                            v-if="page.invite_link"
                            id="poll-link"
                            size="default"
                            :trigger-class="outlineClass"
                            :url="page.invite_link.url"
                            :create-url="storeInviteLink(poll.slug).url"
                            :regenerate-url="
                                regenerateInviteLink(poll.slug).url
                            "
                            :revoke-url="revokeInviteLink(poll.slug).url"
                            :hint="t('entityLink.pollHint')"
                            data-feature="F-27"
                        />
                        <Button
                            v-if="permissions.can_withdraw"
                            type="button"
                            variant="outline"
                            :class="outlineClass"
                            @click="withdrawOpen = true"
                        >
                            <LogOut aria-hidden="true" />
                            {{ t('poll.withdraw') }}
                        </Button>
                    </div>
                </div>

                <div
                    v-if="!isOpen"
                    class="box flex gap-3 px-5 py-3.5 text-[15px]"
                    role="status"
                    data-feature="F-08"
                >
                    <Check
                        class="text-success mt-px size-5 flex-none"
                        aria-hidden="true"
                    />
                    <span>{{
                        page.fixed_events.length
                            ? t('poll.closedFixedNote')
                            : t('poll.closedNote')
                    }}</span>
                </div>
                <p
                    v-else-if="!isDateFinder"
                    class="text-fg-soft text-sm"
                    data-feature="F-07"
                >
                    {{ t('poll.attendanceHint') }}
                </p>

                <div
                    v-if="otherViewers.length"
                    class="text-fg-muted flex flex-wrap items-center gap-2.5 text-sm"
                    data-feature="F-21"
                >
                    <AvatarStack :people="otherViewers" :max="5" />
                    <span>{{ t('poll.presence') }}</span>
                </div>
            </header>

            <section
                aria-labelledby="grid-title"
                :data-feature="isDateFinder ? 'F-06' : 'F-07'"
                class="@container flex min-w-0 flex-col gap-[18px]"
            >
                <h2 id="grid-title" class="sr-only">
                    {{ t('poll.grid')
                    }}<template v-if="answered.length">
                        {{ answered.length }}</template
                    >
                </h2>
                <div
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3"
                >
                    <div
                        class="bg-surface-sunken border-border-strong inline-flex h-[38px] items-stretch gap-0.5 rounded-full border p-[3px] max-sm:w-full"
                        role="group"
                        :aria-label="t('poll.view')"
                    >
                        <button
                            v-for="option in views"
                            :key="option.value"
                            type="button"
                            :aria-pressed="view === option.value"
                            class="text-fg-muted hover:bg-surface-raised hover:text-fg aria-pressed:bg-primary aria-pressed:text-primary-foreground aria-pressed:hover:bg-primary focus-visible:outline-focus-ring inline-flex items-center gap-1.5 rounded-full px-3 text-[13px] font-semibold aria-pressed:shadow-sm max-sm:flex-1 max-sm:justify-center"
                            @click="chooseView(option.value)"
                        >
                            <component
                                :is="option.icon"
                                class="size-4"
                                aria-hidden="true"
                            />
                            {{ t(`poll.view.${option.value}`) }}
                        </button>
                    </div>
                    <div
                        class="flex flex-wrap gap-2.5 max-sm:w-full max-sm:flex-col"
                    >
                        <ReuseFillOpen
                            v-if="view === 'calendar'"
                            :compact="false"
                        />
                        <Button
                            v-if="
                                view === 'table' &&
                                permissions.can_respond &&
                                isRespondent
                            "
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-[38px] self-center px-3.5 text-[13px] font-semibold max-sm:w-full"
                            :disabled="togglingDone"
                            data-feature="F-06"
                            @click="toggleDone"
                        >
                            <Pencil
                                v-if="page.own_done"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <CheckCheck
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                            {{
                                page.own_done
                                    ? t('poll.done.reopen')
                                    : t('poll.done.mark')
                            }}
                        </Button>
                        <Button
                            v-if="permissions.can_edit_answers"
                            type="button"
                            :variant="editingAnswers ? 'default' : 'outline'"
                            size="sm"
                            class="h-[38px] self-center px-3.5 text-[13px] font-semibold max-sm:w-full"
                            :aria-pressed="editingAnswers"
                            data-feature="F-06"
                            @click="
                                editingAnswers
                                    ? (editingAnswers = false)
                                    : startEditingAnswers()
                            "
                        >
                            <Check
                                v-if="editingAnswers"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <Pencil v-else class="size-4" aria-hidden="true" />
                            {{
                                editingAnswers
                                    ? t('poll.editAnswers.done')
                                    : t('poll.editAnswers')
                            }}
                        </Button>
                        <Button
                            v-if="isDateFinder && permissions.can_fix"
                            ref="fixButton"
                            type="button"
                            :variant="fixMode ? 'default' : 'outline'"
                            size="sm"
                            class="h-[38px] self-center px-3.5 text-[13px] font-semibold max-sm:w-full"
                            :aria-pressed="fixMode"
                            :disabled="fixing"
                            data-feature="F-09"
                            @click="fixMode ? (fixMode = false) : startFixing()"
                        >
                            <Sparkles class="size-4" aria-hidden="true" />
                            {{ t('poll.actions.fix') }}
                        </Button>
                    </div>
                </div>

                <AnswerLegend />

                <!-- Cells count as busy under the join prompt, so a dismissed one drops the picked answer again -->
                <!-- The calendar draws its own card -->
                <PollCalendar
                    v-if="view === 'calendar'"
                    :id-prefix="`poll-${poll.slug}`"
                    :mode="poll.uses_time_slots ? 'slots' : 'day'"
                    :options="gridOptions"
                    :answers="page.own_answers"
                    :totals="totals"
                    :best-option-ids="
                        isDateFinder && isOpen ? page.best_option_slugs : []
                    "
                    :show-answers="isRespondent"
                    :closed="!permissions.can_respond"
                    :busy="saving || joinPromptOpen"
                    :notes="ownRespondent?.notes ?? {}"
                    :other-notes="otherNotes"
                    @answer="answer"
                    @needs-note="askNoteFor"
                    @edit-note="editNote"
                />
                <PollGrid
                    v-if="view === 'table'"
                    :id-prefix="`poll-${poll.slug}`"
                    :options="gridOptions"
                    :participants="rows"
                    :answers="answers"
                    :totals="totals"
                    :best-option-ids="
                        isDateFinder && isOpen ? page.best_option_slugs : []
                    "
                    :show-no-totals="
                        isDateFinder && isOpen && page.show_no_counts
                    "
                    :current-participant-id="currentUserId"
                    :closed="!permissions.can_respond"
                    :busy="saving || joinPromptOpen"
                    :editable-participant-ids="editableRespondentIds"
                    :notes="notes"
                    :selectable="fixMode"
                    :selected-option-ids="selected"
                    :reorderable="permissions.can_reorder"
                    :pinned-participant-id="pinnedRowId"
                    :own-done="page.own_done"
                    :editable-role-ids="editableRoleIds"
                    :role-max-length="page.role_max_length"
                    @set-role="setRole"
                    @editing-role="heldReload.hold('role', $event)"
                    @reorder="reorderRows"
                    @dragging="heldReload.hold('drag', $event)"
                    @answer="answer"
                    @answer-for="answerFor"
                    @needs-note="askNoteFor"
                    @edit-note="editNote"
                    @select-option="selectOption"
                >
                    <template
                        v-if="permissions.can_respond && isRespondent"
                        #own-actions
                    >
                        <ReuseFillOpen :compact="true" />
                    </template>
                </PollGrid>
                <FixPreview
                    v-if="fixMode"
                    :id-prefix="`poll-${poll.slug}`"
                    :entries="fixPreview"
                    :title-max-length="page.event_title_max_length"
                    :processing="fixing"
                    :closed="!isOpen"
                    @update:title="setTitle"
                    @cancel="cancelFixing"
                    @confirm="confirmFix"
                />
                <NoteDialog
                    v-model:open="noteDialogOpen"
                    :poll-slug="poll.slug"
                    :option="noteOption"
                    :note="
                        noteOptionId === null
                            ? null
                            : (ownRespondent?.notes[String(noteOptionId)] ??
                              null)
                    "
                    :max-length="page.note_max_length"
                    :required="
                        noteOptionId !== null &&
                        ownRespondent?.answers[String(noteOptionId)] === 'maybe'
                    "
                />
                <MaybeNoteDialog
                    v-model:open="maybeNoteOpen"
                    :request="maybeNoteRequest"
                    :max-length="page.note_max_length"
                />

                <EmptyState
                    v-if="!answered.length"
                    :title="t('poll.empty.title')"
                    :text="
                        page.own_done
                            ? t('poll.empty.textDone')
                            : t('poll.empty.text')
                    "
                />
                <div
                    v-else-if="missing.length"
                    class="text-fg-muted flex flex-wrap items-center gap-x-3 gap-y-2.5 text-sm"
                >
                    <span class="text-fg-soft font-semibold">{{
                        t('poll.missing')
                    }}</span>
                    <span class="flex flex-wrap items-center gap-1.5">
                        <AvatarWithName
                            v-for="person in missing"
                            :key="person.user_id"
                            :name="person.name"
                            size="sm"
                        />
                    </span>
                </div>
            </section>

            <SectionBox
                v-if="page.fixed_events.length"
                id="fixed-title"
                :title="t('poll.events')"
                :count="page.fixed_events.length"
                data-feature="F-09"
            >
                <ul class="flex flex-col gap-3">
                    <li v-for="event in page.fixed_events" :key="event.slug">
                        <SectionBoxItem
                            :as="Link"
                            :href="showEvent(event.slug).url"
                            class="flex items-center gap-4 px-4 py-3.5 sm:px-[22px]"
                        >
                            <DateBlock :date="dayOf(event)" fixed />
                            <span class="flex min-w-0 flex-1 flex-col gap-1">
                                <span
                                    class="font-display text-[17px] leading-tight font-[640] break-words"
                                    >{{ event.title }}</span
                                >
                                <span class="text-fg-muted text-sm">{{
                                    optionWhen({
                                        date: event.date,
                                        starts_at: event.starts_at,
                                        ends_at: null,
                                    })
                                }}</span>
                            </span>
                            <ChevronRight
                                class="text-fg-soft size-5 flex-none"
                                aria-hidden="true"
                            />
                        </SectionBoxItem>
                    </li>
                </ul>
            </SectionBox>

            <Dialog
                v-if="poll.source_event"
                :open="joinPromptOpen"
                @update:open="onJoinPromptToggle"
            >
                <DialogContent
                    class="sm:max-w-md"
                    data-feature="F-12"
                    @close-auto-focus="returnToAnswerOrigin"
                >
                    <DialogHeader>
                        <DialogTitle>{{
                            t('poll.joinPrompt.title', {
                                event: poll.source_event.title,
                            })
                        }}</DialogTitle>
                        <DialogDescription>{{
                            t('poll.joinPrompt.text')
                        }}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            size="lg"
                            :class="buttonClass"
                            :disabled="joining"
                            @click="answerOnly"
                            >{{ t('poll.joinPrompt.answerOnly') }}</Button
                        >
                        <Button
                            type="button"
                            size="lg"
                            :class="buttonClass"
                            :disabled="joining"
                            @click="joinAndAnswer"
                            >{{ t('poll.joinPrompt.join') }}</Button
                        >
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <AlertDialog v-model:open="withdrawOpen">
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{{
                            t('poll.withdraw.title', { poll: poll.title })
                        }}</AlertDialogTitle>
                        <AlertDialogDescription>{{
                            t('poll.withdraw.text')
                        }}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{{
                            t('dialog.cancel')
                        }}</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            @click="withdraw()"
                            >{{ t('poll.withdraw') }}</AlertDialogAction
                        >
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>

        <template #panel>
            <ChatPanel
                v-if="chatOpen"
                v-model="commentForm.body"
                :title="poll.title"
                :messages="page.comments"
                :unread-count="page.unread_count"
                :read-url="readPollThread(poll.slug).url"
                :error="commentForm.errors.body ?? null"
                :processing="commentForm.processing"
                @submit="postComment"
                @delete="deleteComment"
                @close="chatOpen = false"
            />
        </template>
    </ChatDock>
</template>
