<?php

namespace App\Http\Requests\Polls;

use App\Models\Poll;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReorderPollRowsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Whoever may edit the poll may reorder it, also once it is closed (F-06).
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poll'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * people holds the user ids of the moved rows in their new order.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'people' => ['required', 'array', 'min:1'],
            'people.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * Get custom messages; the toast shows them, so they say what to do instead of naming fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'people.*' => __('ui.poll.rows.stale'),
            'people.*.*' => __('ui.poll.rows.stale'),
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * Someone may have withdrawn while the editor was still dragging.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Poll $poll */
                $poll = $this->route('poll');

                if (array_diff($this->personIds(), $poll->rowPeople()->modelKeys()) !== []) {
                    $validator->errors()->add('people', __('ui.poll.rows.stale'));
                }
            },
        ];
    }

    /**
     * The user ids of the moved rows in their new order.
     *
     * @return array<int, int>
     */
    public function personIds(): array
    {
        return array_values(array_map(intval(...), $this->array('people')));
    }
}
