<?php

namespace App\Http\Controllers\Page\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
    protected $redirectTo = '/';

    public function showResetForm(Request $request)
    {
        $token = $request->route()->parameter('token');

        return view('page.auth.passwords.reset', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    protected function guard()
    {
        return Auth::guard('users');
    }

    protected function credentials(Request $request)
    {
        // Pending invitations must be accepted through the signed activation link.
        return $request->only('email', 'password', 'password_confirmation', 'token') + ['invitation_token' => null];
    }
}
