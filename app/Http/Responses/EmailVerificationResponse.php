<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse;

class EmailVerificationResponse implements VerifyEmailResponse
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse([
                'message' => __('Your email address has been verified successfully.'),
            ])
            : redirect()
                ->route($request->user()->onboarding_in_progress ? 'onboarding.show' : 'membership.join')
                ->with('email_verified_successfully', true);
    }
}
