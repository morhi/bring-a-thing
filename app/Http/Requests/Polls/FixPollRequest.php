<?php

namespace App\Http\Requests\Polls;

use App\Models\Event;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

class FixPollRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('fix', $this->route('poll'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * options holds the slugs of one or more options of this poll; titles optionally
     * names the events by option slug; close (default true) decides whether the poll closes afterwards (F-09).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'options' => ['required', 'array', 'min:1'],
            'options.*' => ['required', 'string', 'distinct'],
            'close' => ['sometimes', 'boolean'],
            'titles' => ['sometimes', 'array'],
            'titles.*' => ['nullable', 'string', 'max:'.Event::TITLE_MAX_LENGTH],
        ];
    }

    /**
     * Get custom messages; the field reserves one line, which the default sentence exceeds on narrow screens.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['titles.*.max' => __('ui.poll.fix.titleTooLong')];
    }

    /**
     * Get custom names for validation errors, so messages never show an option slug.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['titles.*' => __('ui.poll.fix.titleAttribute')];
    }

    /**
     * Configure the validator instance.
     *
     * A closed poll accepts no fixing, except one closed by its deadline (F-08); already fixed options would create a second event.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! $this->poll()->allowsFixing()) {
                $validator->errors()->add('options', 'This poll is closed.');

                return;
            }

            if ($this->selectedOptions()->count() !== count($this->input('options'))) {
                $validator->errors()->add('options', 'Select options of this poll.');

                return;
            }

            if ($this->selectedOptions()->contains(fn (PollOption $option) => $option->isFixed())) {
                $validator->errors()->add('options', 'An option is already fixed.');
            }
        });
    }

    /**
     * The selected options in calendar order.
     *
     * @return Collection<int, PollOption>
     */
    public function selectedOptions(): Collection
    {
        return $this->poll()->options()->with('event')->whereIn('slug', (array) $this->input('options'))->get();
    }

    /**
     * Whether the poll closes after fixing; it does unless the request says otherwise.
     */
    public function shouldClose(): bool
    {
        return $this->boolean('close', true);
    }

    /**
     * The entered event titles keyed by option slug; empty ones arrive as null.
     *
     * @return array<string, string|null>
     */
    public function titles(): array
    {
        return $this->validated('titles', []);
    }

    /**
     * The poll being fixed.
     */
    private function poll(): Poll
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');

        return $poll;
    }
}
