---
paths:
  - 'resources/js/**'
---

# Js

## Use the global toast system for flash feedback, not inline Message banners
Both `AppLayout.vue` and `WebsiteLayout.vue` render `<FlashToasts />` (resources/js/components/FlashToasts.vue), which watches `usePage().props.flash.success` / `.error` and shows a `vue-sonner` toast automatically. Pages must NOT render their own banner for `page.props.flash` for the same data — that duplicates the toast. A page only needs to read `flash` directly for something a toast can't express (rare). Any new controller action that flashes a message gets a toast for free through this mechanism; no per-page wiring needed.

## Prefix custom broadcastAs() event names with a dot in useEcho/Echo listeners
When a backend event overrides `broadcastAs()` with a custom name (e.g. `item.saved`, not the FQCN-derived default), every Echo listener for it (`useEcho`, `useEchoPresence`, `.listen()`, etc.) must prefix that name with a leading dot, e.g. `useEcho(channel, '.item.saved', cb)`. Without the dot, Echo silently prepends its default `App.Events` namespace and the callback never fires — no error, just a WS message that arrives and does nothing. Check every `app/Events/*.php` with a `broadcastAs()` against its frontend listener(s) when adding or reviewing real-time features.

## Every mutating request must surface its validation errors somewhere
Two valid patterns, pick based on whether there's a form:
1. Real forms: use `useForm()` and bind `form.errors.<field>` under each input by wrapping the control in `components/app/form-field.vue` (`:error="form.errors.x"`, and `:aria-invalid="invalid || undefined"` on the control from its slot). Errors populate reactively; no extra wiring needed. See `components/app/login-form.vue`, `components/app/item-form-dialog.vue`.
2. Non-form/inline actions (buttons that call `router.post/patch/delete` directly, e.g. claim/unclaim, quick toggles): there is no errors bag bound to any input, so a validation failure (422) is otherwise silently swallowed — the button just does nothing with no feedback. These MUST pass an `onError` callback that shows a toast, e.g. `onError: (errors) => toast.error(Object.values(errors)[0], { duration: 6000 })` with `toast` from `vue-sonner`. See `components/app/link-panel.vue`'s `showRequestError`.

Never assume "request completed" without checking that failure has a visible UI path — a request that changes nothing and shows nothing is a bug, not "it must have worked."

## Mark required fields with an asterisk, not optional fields with "(optional)"
Every form label follows the same rule: if the field is `required` in its backend FormRequest, pass `required` to `FormField` (`components/app/form-field.vue`), which renders the asterisk after the label text. If it's `nullable`/optional, the label gets no suffix at all — never write "(optional)" on it. If an optional field needs extra explanation (what it overrides, a format hint), pass it as the `hint` prop, which shows a description line under the input, not appended to the label. See the item date and attendance-day fields in `components/app/item-form-dialog.vue` for the description pattern. A field with no label (placeholder-only input) should get a proper one added rather than encoding optionality/required-ness into the placeholder.
