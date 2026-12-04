<?php

namespace App\Http\Controllers\Page\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PortalResetPassword;
use App\Support\PortalContext;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    public function showLinkRequestForm()
    {
        return view(PortalContext::guard() === 'users' ? 'page.auth.passwords.email' : 'admin.auth.passwords');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => ['required', 'string', 'email', 'max:191']]);
        $user = (new User)->getInfoEmail($request->input('email'));
        $guard = PortalContext::guard();
        // Return the same response for an unknown, locked or wrong-portal account.
        if (!$user || !PortalContext::allowsUser($user, $guard)) {
            return $this->sendResetLinkResponse($request, Password::RESET_LINK_SENT);
        }

        $response = $this->broker()->sendResetLink(
            ['email' => $user->email, 'status' => 1, 'invitation_token' => null],
            fn ($user, $token) => $user->notify(new PortalResetPassword($token, $guard))
        );

        return $response === Password::RESET_LINK_SENT
            ? $this->sendResetLinkResponse($request, $response)
            : $this->sendResetLinkFailedResponse($request, $response);
    }
}
