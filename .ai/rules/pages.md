---
paths:
  - 'resources/js/pages/**'
---

# Pages

## Consistent UX: page width, back-navigation, and destructive confirmations
Content width lives in one place: the `--content-max-width` token (1536px) in `resources/css/app.css`, applied via the `content-width` utility on the layouts' `<main>` and the app header/footer. Pages must NOT add their own page-level `max-w-*`/`mx-auto` wrapper around their whole root div — that duplicates layout concerns and produces inconsistent widths across pages. A page's root template div should just be `flex flex-col gap-*`, no width class.

Any page nested below another one (detail, create and edit pages) must show an explicit back-link to its parent at the top of the content (`<ArrowLeft />` from `@lucide/vue` + label), not rely solely on an in-form "Cancel" button — that was reported as unintuitive. Group, event, poll and list pages get it from the `back` prop of `components/app/entity-header.vue`, create/edit forms from `back-href`/`back-label` on `components/app/form-page.vue` (`Groups/Edit.vue` builds its own); back, "Cancel" and the redirect after deleting all lead to the parent.

Every destructive action (delete, remove-member, etc.) must confirm via the `AlertDialog` components (`resources/js/components/ui/alert-dialog`) before firing the request — never wire a destructive button straight to the request. Deleting a group, event, poll or list goes through `components/app/danger-section.vue`; for other actions see `Groups/Edit.vue` (`confirmRemove`) and `components/app/link-panel.vue`.

## Section boxes span full width; only form controls get an inner max-w
A page's section "boxes" (`components/app/section-box.vue`) must NOT get their own `max-w-*`; they should fill the width of their container (the layout's `content-width`, 1536px, or a column of it), like Dashboard's "Waiting" section or Groups/Show's Members card. Events, polls and lists show in them with one row per entity (`event-row.vue`, `poll-row.vue`, `list-row.vue`, all built on `data-row.vue`); sections with nothing to show are not rendered, and the create actions sit in `action-bar.vue`. The poll answers area is the exception: a plain toolbar plus a single card, because wide grids need the width. Fix mode adds the event preview card below it.

Where a box wraps a narrow single-column form (Settings' password form, Groups/Edit's name form) or short danger-zone text, put the `max-w-*` on the inner `<form>`, control or paragraph (`max-w-field`, `max-w-(--field-max-width)`, `max-w-md`), not on the box itself — this keeps the box full-width while keeping actual input controls (inputs stretch to fill their container) at a readable width.
