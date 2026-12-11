<?php

namespace App\Http\Requests\Polls;

use App\Enums\PollResponseStatus;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollOptionNote;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class StorePollResponseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * People outside the poll's audience get "Not found" (section 8, F-12).
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('respond', $this->route('poll'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(PollResponseStatus::class)],
            'note' => ['exclude_unless:status,maybe', 'nullable', 'string', 'max:'.PollOptionNote::MAX_LENGTH],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Poll $poll */
            $poll = $this->route('poll');

            if ($poll->isClosed()) {
                $validator->errors()->add('status', 'This poll is closed.');

                return;
            }

            if ($this->option()->isFixed()) {
                $validator->errors()->add('status', __('ui.poll.answer.optionFixed'));
            }
        });
    }

    /**
     * The option being answered.
     */
    private function option(): PollOption
    {
        /** @var PollOption $option */
        $option = $this->route('option');

        return $option;
    }
}
