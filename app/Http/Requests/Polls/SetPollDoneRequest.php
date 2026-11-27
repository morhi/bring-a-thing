<?php

namespace App\Http\Requests\Polls;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class SetPollDoneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Only people who can answer have a row of their own to mark (F-06).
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
        return [];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Poll $poll */
                $poll = $this->route('poll');

                if ($poll->isClosed()) {
                    $validator->errors()->add('done', __('ui.poll.closedNote'));
                }
            },
        ];
    }
}
