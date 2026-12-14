<?php

namespace App\Http\Responses;

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse as FailedTwoFactorLoginResponseContract;

class FailedTwoFactorLoginResponse implements FailedTwoFactorLoginResponseContract
{
    /**
     * Handle failed 2FA attempts, forcing re-authentication once the challenge session locks out.
     */
    public function toResponse($request)
    {
        if ($request->hasSession() && $request->session()->pull('two_factor_locked', false)) {
            $lockedMessage = __('Too many invalid verification attempts. Please sign in again.');

            if ($request->wantsJson()) {
                throw ValidationException::withMessages([
                    'code' => [$lockedMessage],
                ])->status(429);
            }

            return redirect()->route('login')->withErrors(['email' => $lockedMessage]);
        }

        [$key, $message] = $request->filled('recovery_code')
            ? ['recovery_code', __('The provided two factor recovery code was invalid.')]
            : ['code', __('The provided two factor authentication code was invalid.')];

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                $key => [$message],
            ]);
        }

        return redirect()->route('two-factor.login')->withErrors([$key => $message]);
    }
}
