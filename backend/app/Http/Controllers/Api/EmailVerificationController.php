<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    /**
     * Handle the signed link from the verification email, then redirect to the React app.
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $frontend = config('jobconnect.frontend_url');
        $invalid = redirect()->away($frontend.'/verify-email?status=invalid');

        if (! $request->hasValidSignature()) {
            return $invalid;
        }

        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $invalid;
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect()->away($frontend.'/login?verified=1');
    }

    /**
     * Send a new verification email to the logged-in user.
     */
    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->success('Your email address is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return $this->success('Verification link sent. Please check your email.');
    }
}