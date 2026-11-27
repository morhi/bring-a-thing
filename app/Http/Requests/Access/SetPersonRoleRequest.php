<?php

namespace App\Http\Requests\Access;

use App\Actions\Access\ResolveTopmostAncestor;
use App\Models\Event;
use App\Models\PersonRole;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class SetPersonRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Whoever may open the item sets their own role; other people's roles are up to those who
     * may edit the topmost ancestor. Closed polls and past events take roles too (F-35).
     */
    public function authorize(ResolveTopmostAncestor $resolveTopmostAncestor): Response
    {
        $gate = Gate::forUser($this->user());
        $view = $gate->inspect('view', $this->item());

        if ($view->denied() || $this->user()->is($this->route('member'))) {
            return $view;
        }

        return $gate->inspect('update', $resolveTopmostAncestor->handle($this->item()));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * An empty role removes it.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['present', 'nullable', 'string', 'max:'.PersonRole::MAX_LENGTH],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * Only people on the lists of this item take a role through it, so no account gets one from outside.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User $member */
                $member = $this->route('member');

                if (! $this->item()->rowPeople()->contains('id', $member->getKey())) {
                    $validator->errors()->add('role', __('ui.role.unlisted'));
                }
            },
        ];
    }

    /**
     * The event or poll whose page the role is saved on.
     */
    private function item(): Event|Poll
    {
        /** @var Event|Poll $item */
        $item = $this->route('poll') ?? $this->route('event');

        return $item;
    }
}
