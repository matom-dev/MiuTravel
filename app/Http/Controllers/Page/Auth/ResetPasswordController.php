<?php

namespace App\Http\Controllers\Page\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PortalContext;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected function redirectTo()
    {
        return route(match (PortalContext::guard()) {
            'admins' => 'admin.home',
            'agencies' => 'agency.dashboard',
            default => 'page.home',
        });
    }

    public function showResetForm(Request $request)
    {
        $token = $request->route()->parameter('token');

        return view(PortalContext::guard() === 'users' ? 'page.auth.passwords.reset' : 'admin.auth.passwords', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    protected function guard()
    {
        return Auth::guard(PortalContext::guard());
    }

    protected function rules()
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ];
    }

    public function reset(Request $request)
    {
        $request->validate($this->rules(), $this->validationErrorMessages());
        $user = (new User)->getInfoEmail($request->input('email'));
        if (!$user || !PortalContext::allowsUser($user)) {
            return $this->sendResetFailedResponse($request, Password::INVALID_USER);
        }

        $response = $this->broker()->reset($this->credentials($request), function ($user, $password) {
            $this->resetPassword($user, $password);
        });

        return $response === Password::PASSWORD_RESET
            ? $this->sendResetResponse($request, $response)
            : $this->sendResetFailedResponse($request, $response);
    }

    protected function credentials(Request $request)
    {
        // Pending invitations must be accepted through the signed activation link.
        return $request->only('email', 'password', 'password_confirmation', 'token') + ['invitation_token' => null, 'status' => 1];
    }
}
