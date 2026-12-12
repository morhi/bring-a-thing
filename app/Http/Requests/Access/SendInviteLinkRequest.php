<?php

namespace App\Http\Requests\Access;

use App\Models\Event;
use App\Models\Poll;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendInviteLinkRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manageInviteLink', $this->entity());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Same shape as the group invite: a friend comes with their name, a new
     * email address without one (F-26, F-27).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invites' => ['required', 'array', 'min:1', 'max:50'],
            'invites.*.email' => ['required', 'email', 'max:255', 'distinct:ignore_case'],
            'invites.*.name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The event or poll named by the route.
     */
    public function entity(): Event|Poll
    {
        $entity = $this->route('event') ?? $this->route('poll');

        abort_unless($entity instanceof Event || $entity instanceof Poll, 404);

        return $entity;
    }
}
