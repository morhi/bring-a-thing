<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\CompletePendingJoin;
use App\Actions\Auth\StartLoginWindow;
use App\Actions\Sharing\CompletePendingSharedClaim;
use App\Actions\Sharing\StorePendingSharedClaim;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginWithPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Log in a user with their password.
     *
     * A pending claim from a shared list link, started before login, is
     * resumed and takes priority over the default dashboard redirect. A
     * login started on an invite link's join page joins next (F-04, F-26,
     * F-27); a revoked token falls through to the dashboard.
     */
    public function store(
        LoginWithPasswordRequest $request,
        CompletePendingSharedClaim $completePendingSharedClaim,
        StorePendingSharedClaim $storePendingSharedClaim,
        StartLoginWindow $startLoginWindow,
        CompletePendingJoin $completePendingJoin,
    ): RedirectResponse {
        if (! Auth::attempt($request->only('email', 'password'), remember: true)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();
        $startLoginWindow->handle();

        $storePendingSharedClaim->handle(
            $request,
            $request->string('pending_claim_roster_token')->value() ?: null,
            $request->integer('pending_claim_item_id') ?: null,
            $request->input('pending_claim_quantity') !== null ? (float) $request->input('pending_claim_quantity') : null,
        );

        if ($redirect = $completePendingSharedClaim->handle($request, $request->user())) {
            return $redirect;
        }

        if ($redirect = $completePendingJoin->handle($request, $request->user())) {
            return $redirect;
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Log the user out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }
}
