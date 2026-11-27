<?php

namespace App\Http\Requests\Polls;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     * person lands before or after target; rows holds every user id that can move on the editor's page.
     * Whether these rows are still on the poll is checked under the poll lock.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'person' => ['required', 'integer', 'in_array:rows.*'],
            'target' => ['required', 'integer', 'different:person', 'in_array:rows.*'],
            'place' => ['required', 'in:before,after'],
            'rows' => ['required', 'array'],
            'rows.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * Get custom messages; the toast shows them, so they say what to do instead of naming fields.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $stale = __('ui.poll.rows.stale');

        return [
            'person.*' => $stale,
            'target.*' => $stale,
            'place.*' => $stale,
            'rows.*' => $stale,
            'rows.*.*' => $stale,
        ];
    }

    /**
     * The user ids of the rows that can move on the editor's page.
     *
     * @return array<int, int>
     */
    public function shownIds(): array
    {
        return array_values(array_map(intval(...), $this->array('rows')));
    }
}
