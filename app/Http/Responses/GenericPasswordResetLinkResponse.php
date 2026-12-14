<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

class GenericPasswordResetLinkResponse implements
    FailedPasswordResetLinkRequestResponse,
    SuccessfulPasswordResetLinkRequestResponse
{
    protected string $status;

    public function __construct(string $status)
    {
        $this->status = $status;
    }

    /**
     * Return identical non-enumerating output regardless of whether the email exists.
     */
    public function toResponse($request)
    {
        if ($this->status === Password::RESET_THROTTLED) {
            $message = trans($this->status);
            if ($request->wantsJson()) {
                throw ValidationException::withMessages(['email' => [$message]]);
            }

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        $genericMessage = __('If an account with that email address exists, we have emailed your password reset link.');

        return $request->wantsJson()
            ? new JsonResponse(['message' => $genericMessage], 200)
            : back()->with('status', $genericMessage);
    }
}
